<?php
require __DIR__ . '/includes/auth.php';
// TEST LOCAL : sur votre ordinateur (localhost), pas de connexion demandée.
// Sur Internet, la connexion administrateur reste obligatoire.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    exiger_role(['administrateur']);
}
require __DIR__ . '/includes/stockage.php';
require __DIR__ . '/includes/catalogue.php';
require __DIR__ . '/includes/utilisateurs.php';

// Création d'un compte du personnel (réceptionniste ou administrateur).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nouvel_employe'])) {
    $f = [];
    foreach (['prenom', 'nom', 'email', 'telephone', 'mdp', 'role'] as $c) {
        $f[$c] = is_string($_POST[$c] ?? null) ? $_POST[$c] : '';
    }
    $email = trim($f['email']);
    if (!jeton_valide()) {
        $msg = 'La page a expiré. Réessayez.';
    } elseif (trim($f['prenom']) === '' || trim($f['nom']) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = 'Remplissez le prénom, le nom et un e-mail valide.';
    } elseif (!in_array($f['role'], ['réceptionniste', 'administrateur'], true)) {
        $msg = 'Rôle invalide.';
    } elseif (strlen($f['mdp']) < 10 || strlen($f['mdp']) > 72) {
        $msg = 'Le mot de passe doit avoir entre 10 et 72 caractères.';
    } else {
        try {
            $c = creer_compte($f['role'], $f['prenom'], $f['nom'], $email, $f['telephone'], $f['mdp']);
            if ($c === null) {
                $msg = 'Cet e-mail est déjà utilisé.';
            } else {
                try { journaliser('création compte ' . $f['role'], $c['email']); } catch (Throwable $x) { error_log($x->getMessage()); }
                $msg = 'Compte créé pour ' . $c['email'] . '. Transmettez-lui son mot de passe de façon sécurisée.';
            }
        } catch (Throwable $x) {
            error_log($x->getMessage());
            $msg = 'Création impossible pour le moment.';
        }
    }
    $_SESSION['msg_employe'] = $msg;
    header('Location: espace_admin.php#employes');
    exit;
}
// Confirmation de l'acompte reçu (réception, Mobile Money, virement...) : la réservation devient « Confirmée ».
if ($_SERVER['REQUEST_METHOD'] === 'POST' && jeton_valide() && isset($_POST['confirmer'])) {
    $ref = is_string($_POST['confirmer']) ? $_POST['confirmer'] : '';
    try {
        avec_verrou(function () use ($ref) {
            $res = lire_json('reservations');
            foreach ($res as &$r) {
                if ($r['ref'] === $ref && $r['statut'] === 'En attente de paiement' && reservation_active($r)) {
                    $r['pay'][] = ['type' => 'acompte', 'm' => $r['acompte'], 'date' => time() * 1000, 'methode' => 'Confirmé par ' . ($_SESSION['email'] ?? 'le personnel'), 'ok' => true];
                    $r['statut'] = 'Confirmée';
                }
            }
            ecrire_json('reservations', $res);
        });
    } catch (Throwable $x) { error_log($x->getMessage()); }
    header('Location: espace_admin.php#reservations');
    exit;
}
// Annulation d'une réservation : la chambre redevient disponible.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && jeton_valide() && isset($_POST['annuler'])) {
    $ref = is_string($_POST['annuler']) ? $_POST['annuler'] : '';
    try {
        avec_verrou(function () use ($ref) {
            $res = lire_json('reservations');
            foreach ($res as &$r) {
                if ($r['ref'] === $ref && reservation_active($r)) { $r['statut'] = 'Annulée'; }
            }
            ecrire_json('reservations', $res);
        });
    } catch (Throwable $x) { error_log($x->getMessage()); }
    header('Location: espace_admin.php#reservations');
    exit;
}

$msg_employe = $_SESSION['msg_employe'] ?? '';
unset($_SESSION['msg_employe']);
$erreur_donnees = false;
try {
    $reservations = array_reverse(lire_json('reservations'));
    $journal = array_reverse(lire_json('journal'));
    $utilisateurs = utilisateurs_lire();
} catch (Throwable $x) {
    error_log($x->getMessage());
    $reservations = $journal = $utilisateurs = [];
    $erreur_donnees = true;
}
$cata = catalogue();
$aujourdhui = date('Y-m-d');

function fr_date(string $d): string { return date('d/m/Y', strtotime($d)); }
function fcfa(int $n): string { return number_format($n, 0, ',', ' ') . ' FCFA'; }
function nom_suite(string $cat): string { global $cata; return $cata[$cat]['nom'] ?? $cat; }
function numero_chambre(string $ch): string {
    global $cata;
    // les identifiants contiennent des tirets (ex. superieure-jumeaux-1) : le numéro est après le dernier
    $pos = strrpos($ch, '-');
    $cat = $pos === false ? $ch : substr($ch, 0, $pos);
    $k = $pos === false ? 0 : (int) substr($ch, $pos + 1);
    $i = array_search($cat, array_keys($cata), true);
    return $i === false ? $ch : (string) (($i + 1) * 100 + $k);
}
function paye(array $r): bool { return (bool) array_filter($r['pay'], fn($p) => $p['ok']); }

$confirmees = array_filter($reservations, fn($r) => $r['statut'] === 'Confirmée');
$arrivees = count(array_filter($confirmees, fn($r) => $r['arr'] === $aujourdhui));
$departs = count(array_filter($confirmees, fn($r) => $r['dep'] === $aujourdhui));
$connexions = array_values(array_filter($journal, fn($j) => $j['type'] === 'connexion réussie'));
$clients = array_reverse(array_values(array_filter($utilisateurs, fn($c) => $c['role'] === 'client')));
$personnel = array_values(array_filter($utilisateurs, fn($c) => $c['role'] !== 'client'));
$par_mois = [];
foreach ($confirmees as $r) { $m = substr($r['arr'], 0, 7); $par_mois[$m] = ($par_mois[$m] ?? 0) + 1; }
ksort($par_mois);
$par_mois = array_slice($par_mois, -6, 6, true);
$max_mois = $par_mois ? max($par_mois) : 1;

function ligne_reservation(array $r, bool $annulable): void { global $erreur_donnees; ?>
    <div class="resa">
        <p><b><?= e($r['ref']) ?></b> · <?= e($r['nom']) ?> <span class="mini">(<?= e($r['email']) ?>)</span><br>
        <?= e(nom_suite($r['cat'])) ?>, chambre n° <?= e(numero_chambre($r['ch'])) ?> · du <?= e(fr_date($r['arr'])) ?> au <?= e(fr_date($r['dep'])) ?> · <?= (int) $r['g'] ?> voyageur(s)<br>
        Statut : <b><?= e($r['statut']) ?></b> · acompte <?= e(fcfa((int) $r['acompte'])) ?> <?= paye($r) ? 'reçu' : 'non reçu' ?></p>
        <?php if ($annulable && reservation_active($r)): ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
                <?php if ($r['statut'] === 'En attente de paiement'): ?>
                    <button type="submit" class="btn" name="confirmer" value="<?= e($r['ref']) ?>">Acompte reçu : confirmer</button>
                <?php endif; ?>
                <button type="submit" class="btn" name="annuler" value="<?= e($r['ref']) ?>">Annuler la réservation</button>
            </form>
        <?php endif; ?>
    </div>
<?php }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Administration, Sofitel Hôtel Ivoire</title>
<script>document.documentElement.className='js'</script>
<style>
:root{--c:#DBC5A5;--i:#F4EFE7;--t:#A99482;--n:#000;--g:linear-gradient(135deg,var(--c),var(--t))}
*{box-sizing:border-box}
body{margin:0;padding:24px 12px;color:var(--n);font:15px/1.45 "Outfit",system-ui,sans-serif;min-height:100vh;
background:radial-gradient(circle at 10% 10%,var(--i),transparent 45%),radial-gradient(circle at 90% 85%,var(--t),transparent 55%),var(--c) fixed}
.panel{max-width:1040px;margin:auto;background:var(--i);border-radius:44px;padding:10px;container-type:inline-size}
.hero{position:relative;aspect-ratio:840/265}
.hero>svg{position:absolute;inset:0;width:100%;height:100%}
nav{position:absolute;top:3%;left:1%;right:1%;height:25%;background:var(--i);border-radius:99px;display:flex;align-items:center;justify-content:space-between;padding:0 3%;gap:8px;overflow-x:auto}
nav .logo{width:auto;height:90%;max-height:56px;object-fit:contain;margin-right:auto;flex:none}
nav a{color:var(--n);text-decoration:none;border-bottom:3px solid transparent;padding:8px 6px;white-space:nowrap}
nav a[aria-current]{border-color:var(--t);font-weight:600}
button,input,select{font:inherit;color:var(--n)}
.hi,.kpi{position:absolute}
.hi{left:4%;top:40%}.hi a{color:var(--n);font-size:13px}.kpi{right:6%;top:36%;text-align:right}
.big{font-size:clamp(26px,4.4cqw,46px);font-weight:300;display:block;line-height:1.1}
main{margin-top:-9cqw;position:relative}
.cols{display:grid;grid-template-columns:1fr 1fr 1fr;gap:18px;padding:0 14px 20px}
.cols>div:nth-child(2){padding-top:12cqw}
.cols>div:not(:nth-child(2)){padding-top:10cqw}
.view{padding:12cqw 20px 24px}
.js .vue{display:none}.js .vue.actif{display:block}
.card{border:1px solid var(--c);border-radius:20px;padding:16px;margin-bottom:14px;background:var(--i)}
.card.tone{background:var(--g);border:0}
h2{font-size:17px;margin:0 0 10px}
.row{display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid var(--c)}
.resa{padding:10px 0;border-bottom:1px solid var(--c)}.resa p{margin:0 0 8px}.mini{font-size:13px}
.btn{background:var(--g);border:0;border-radius:99px;padding:10px 18px;cursor:pointer}
.barres{display:flex;align-items:flex-end;gap:10px;height:110px}
.barres div{flex:1;text-align:center;font-size:12px;display:flex;flex-direction:column;justify-content:flex-end;height:100%}
.barres i{display:block;width:100%;max-width:44px;margin:0 auto;background:var(--g);border-radius:8px 8px 0 0;min-height:4px}
:focus-visible{outline:2px solid var(--n);outline-offset:2px}
@media(max-width:720px){
body{padding:8px}.panel{border-radius:28px}
.hero{aspect-ratio:auto;background:var(--g);border-radius:22px 22px 50% 50%/22px 22px 40px 40px;padding:8px 8px 40px}
.hero>svg{display:none}
nav,.hi,.kpi{position:static;width:auto;text-align:center}
nav{height:58px;margin-bottom:14px}.big{font-size:30px}.kpi{margin-top:12px}
main{margin:0}.cols{grid-template-columns:1fr}.cols>div:nth-child(n){padding-top:0}.cols,.view{padding:16px 6px}}
</style>
</head>
<body>
<div class="panel">
<header class="hero">
<svg viewBox="0 0 840 265" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="g" x2="1" y2="1"><stop stop-color="#DBC5A5"/><stop offset="1" stop-color="#A99482"/></linearGradient></defs>
<path fill="url(#g)" d="M0 40Q0 0 40 0H800Q840 0 840 40V155Q840 180 815 180H575C535 180 530 205 505 230C460 275 380 275 335 230C310 205 305 180 265 180H25Q0 180 0 155Z"/></svg>
<nav id="nav" aria-label="Administration">
<img class="logo" src="image/logo-symbole.png" alt="Logo Sofitel Hôtel Ivoire">
<a href="#tableau-de-bord">Tableau de bord</a><a href="#reservations">Réservations</a><a href="#clients">Clients</a><a href="#employes">Employés</a><a href="#parametres">Paramètres</a>
</nav>
<div class="hi"><strong>Sofitel Hôtel Ivoire</strong><br><a href="index.html">Retour au site</a></div>
<div class="kpi">Réservations confirmées<span class="big"><?= count($confirmees) ?></span></div>
</header>
<main>
<?php if ($erreur_donnees): ?><p role="alert" class="view">Impossible de lire les données pour le moment. Rechargez la page.</p><?php endif; ?>

<section id="tableau-de-bord" class="vue actif"><div class="cols">
  <div>
    <section class="card tone"><h2>Aujourd’hui</h2>
      <div class="row">Arrivées<b><?= $arrivees ?></b></div><div class="row">Départs<b><?= $departs ?></b></div></section>
    <section class="card"><h2>Équipe et clients</h2>
      <div class="row">Employés actifs<b><?= count($personnel) ?></b></div><div class="row">Comptes clients<b><?= count($clients) ?></b></div></section>
  </div>
  <div>
    <section class="card"><h2>Réservations par mois</h2>
      <?php if (!$par_mois): ?><p>Aucune réservation confirmée à représenter.</p><?php else: ?>
      <div class="barres"><?php foreach ($par_mois as $m => $n): ?><div><b><?= $n ?></b><i style="height:<?= (int) round($n / $max_mois * 70) ?>%"></i><?= e(substr($m, 5, 2) . '/' . substr($m, 0, 4)) ?></div><?php endforeach; ?></div>
      <?php endif; ?></section>
    <section class="card"><h2>Dernières réservations</h2>
      <?php if (!$reservations): ?><p>Aucune réservation pour le moment.</p><?php endif; ?>
      <?php foreach (array_slice($reservations, 0, 5) as $r): ligne_reservation($r, false); endforeach; ?></section>
  </div>
  <div>
    <section class="card"><h2>Inscriptions et connexions</h2>
      <?php if (!$connexions): ?><p>Aucune activité enregistrée.</p><?php endif; ?>
      <?php foreach (array_slice($connexions, 0, 8) as $j): ?><div class="row"><span><?= e($j['email']) ?></span><span class="mini"><?= e(fr_date($j['date']) . ' ' . substr($j['date'], 11, 5)) ?></span></div><?php endforeach; ?></section>
  </div>
</div></section>

<section id="reservations" class="vue view">
  <div class="card"><h2>Réservations</h2>
    <?php if (!$reservations): ?><p>Aucune réservation pour le moment.</p><?php endif; ?>
    <?php foreach ($reservations as $r): ligne_reservation($r, true); endforeach; ?></div>
</section>

<section id="clients" class="vue view">
  <div class="card"><h2>Comptes clients</h2>
    <?php if (!$clients): ?><p>Aucun compte client.</p><?php endif; ?>
    <?php foreach ($clients as $c):
        $der = '';
        foreach ($connexions as $j) { if (strcasecmp($j['email'], $c['email']) === 0) { $der = $j['date']; break; } }
        $nb = count(array_filter($reservations, fn($r) => $r['uid'] === $c['id_utilisateur'])); ?>
      <div class="resa"><p><b><?= e($c['prenom'] . ' ' . $c['nom']) ?></b> · <?= e($c['email']) ?><?= !empty($c['telephone']) ? ' · ' . e($c['telephone']) : '' ?><br>
      Inscrit le <?= e(fr_date($c['cree'])) ?> · Dernière connexion : <?= $der ? e(fr_date($der) . ' ' . substr($der, 11, 5)) : 'aucune' ?> · Réservations : <?= $nb ?></p></div>
    <?php endforeach; ?></div>
</section>

<section id="employes" class="vue view">
  <div class="card"><h2>Employés</h2>
    <?php if ($msg_employe): ?><p role="status"><b><?= e($msg_employe) ?></b></p><?php endif; ?>
    <?php foreach ($personnel as $c): ?>
      <div class="row"><span><?= e($c['prenom'] . ' ' . $c['nom']) ?> · <?= e($c['email']) ?></span><b><?= e($c['role']) ?></b></div>
    <?php endforeach; ?></div>
  <div class="card"><h2>Ajouter un employé</h2>
    <form method="post" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
      <input type="hidden" name="nouvel_employe" value="1">
      <p><label>Prénom <input type="text" name="prenom" maxlength="80" required></label></p>
      <p><label>Nom <input type="text" name="nom" maxlength="80" required></label></p>
      <p><label>E-mail <input type="email" name="email" maxlength="190" required></label></p>
      <p><label>Téléphone <input type="tel" name="telephone" maxlength="30"></label></p>
      <p><label>Mot de passe (10 caractères minimum) <input type="password" name="mdp" minlength="10" maxlength="72" required></label></p>
      <p><label>Rôle <select name="role"><option value="réceptionniste">Réceptionniste</option><option value="administrateur">Administrateur</option></select></label></p>
      <button type="submit" class="btn">Créer le compte</button>
    </form></div>
</section>

<section id="parametres" class="vue view">
  <div class="card"><h2>Accès à l’administration</h2>
    <?php foreach ($personnel as $c): ?><div class="row"><span><?= e($c['prenom']) ?> · <?= e($c['email']) ?></span><b><?= e($c['role']) ?></b></div><?php endforeach; ?>
    <p class="mini">Les nouveaux inscrits sont toujours des clients. Les comptes du personnel se créent dans l’onglet Employés.</p></div>
  <div class="card"><h2>Session</h2>
    <form method="post" action="deconnexion.php"><input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>"><button type="submit" class="btn">Se déconnecter</button></form></div>
</section>
</main>
</div>
<script>
(function(){
  var vues=[].slice.call(document.querySelectorAll('.vue')),liens=[].slice.call(document.querySelectorAll('#nav a'));
  function montrer(){
    var h=(location.hash||'#tableau-de-bord').slice(1);
    if(!vues.some(function(v){return v.id===h}))h='tableau-de-bord';
    vues.forEach(function(v){v.classList.toggle('actif',v.id===h)});
    liens.forEach(function(a){a.getAttribute('href')==='#'+h?a.setAttribute('aria-current','page'):a.removeAttribute('aria-current')});
  }
  addEventListener('hashchange',montrer);montrer();
})();
</script>
</body>
</html>
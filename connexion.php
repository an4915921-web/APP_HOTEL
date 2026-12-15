<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/stockage.php';
require __DIR__ . '/includes/utilisateurs.php';
$erreur = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $mdp = is_string($_POST['mot_de_passe'] ?? null) ? $_POST['mot_de_passe'] : '';

    if (!jeton_valide()) {
        $erreur = 'La page a expiré. Réessayez.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $mdp === '') {
        $erreur = 'Saisissez un e-mail valide et un mot de passe.';
    } else {
        try {
            if (connexion_bloquee($email)) {
                $erreur = 'Trop de tentatives. Réessayez dans 15 minutes.';
            } else {
                $compte = utilisateur_par_email($email);
                // password_verify est toujours exécuté (même sans compte) pour un temps de réponse constant
                $ok = password_verify($mdp, $compte['mdp'] ?? HASH_FACTICE) && $compte && ($compte['actif'] ?? true);
                if ($ok) {
                    session_regenerate_id(true);
                    connexion_reussie($email);
                    $_SESSION['id'] = $compte['id_utilisateur'];
                    $_SESSION['prenom'] = $compte['prenom'];
                    $_SESSION['nom'] = $compte['nom'];
                    $_SESSION['email'] = $compte['email'];
                    $_SESSION['role'] = $compte['role'];
                    $_SESSION['activite'] = time();
                    try { journaliser('connexion réussie', $compte['email']); } catch (Throwable $x) { error_log($x->getMessage()); }
                    $pages = ['administrateur' => 'espace_admin.php', 'réceptionniste' => 'espace_reception.php'];
                    header('Location: ' . ($pages[$compte['role']] ?? 'accueil.php'));
                    exit;
                }
                connexion_echec($email);
                $erreur = 'E-mail ou mot de passe incorrect.';
            }
        } catch (Throwable $x) {
            error_log('connexion.php : ' . $x->getMessage());
            $erreur = 'Connexion impossible pour le moment. Réessayez.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion</title>
    <link rel="stylesheet" href="css/connexion.css">
    <style>
/* Barre de navigation commune */
@property --i{syntax:"<number>";inherits:true;initial-value:0}
.tabbar,.tabbar *{box-sizing:border-box}
.tabbar{line-height:normal;text-align:left}
.tabbar{position:fixed;left:0;right:0;bottom:0;margin:0 auto;width:100%;z-index:50;padding-bottom:env(safe-area-inset-bottom,0px);
 filter:drop-shadow(0 -6px 18px rgba(169,148,130,0.38));
 transition:--i .55s cubic-bezier(.65,0,.25,1)}
.tb-bg{position:absolute;inset:0;background:#F4EFE7;border-radius:26px 26px 0 0;
 -webkit-mask:radial-gradient(circle at calc((var(--i) + .5) * 100% / 6) 6px,transparent 37px,#A99482 38.5px);
 mask:radial-gradient(circle at calc((var(--i) + .5) * 100% / 6) 6px,transparent 37px,#A99482 38.5px)}
.tb-bubble{position:absolute;top:-23px;left:calc((var(--i) + .5) * 100% / 6);width:58px;height:58px;margin-left:-29px;border-radius:50%;
 background:#DBC5A5;box-shadow:0 6px 14px rgba(169,148,130,0.55)}
.tb-list{position:relative;display:flex;height:64px}
.tb-list a{flex:1;position:relative;display:flex;align-items:center;justify-content:center;color:#111111;text-decoration:none;-webkit-tap-highlight-color:transparent;border-radius:14px}
.tb-ico{display:block;width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round;
 transition:transform .55s cubic-bezier(.65,0,.25,1),color .3s}
.tb-list a:hover .tb-ico{color:#111111}
.tb-list a[aria-current="page"] .tb-ico{transform:translateY(-26px);color:#111111}
.tb-lab{position:absolute;left:-8px;right:-8px;bottom:7px;text-align:center;white-space:nowrap;font:500 10.5px Inter,sans-serif;letter-spacing:.02em;color:#111111;opacity:0;transform:translateY(4px);transition:opacity .35s ease,transform .35s ease}
.tb-list a[aria-current="page"] .tb-lab{opacity:1;transform:none;transition-delay:.2s}
@media(min-width:760px){.tabbar{width:min(560px,calc(100% - 40px))}}

.tb-list a{margin:0}
.tb-list a:focus-visible{outline:2px solid #A99482;outline-offset:-3px}
body.avec-barre{padding-bottom:calc(92px + env(safe-area-inset-bottom,0px))}
/* Page contact : l'espace va dans le pied de page */
body.avec-barre.barre-pied{padding-bottom:0}
body.barre-pied .site-footer{padding-bottom:calc(92px + env(safe-area-inset-bottom,0px))}
@media(prefers-reduced-motion:reduce){.tabbar,.tb-ico,.tb-lab{transition:none}}

/* Les styles des menus « nav » des pages ne doivent pas toucher la barre */
nav.tabbar{display:block;gap:0}
nav.tabbar .tb-list a{margin:0;text-transform:none}
body.barre-pied footer{padding-bottom:calc(92px + env(safe-area-inset-bottom,0px))}
</style>
</head>
<body>
    <main class="panneau">
        <img class="logo" src="image/logo-symbole.png" alt="Logo">
        <h1>Connexion</h1>

        <?php if ($erreur): ?>
            <p role="alert"><?= e($erreur) ?></p>
        <?php endif; ?>
        <?php if (isset($_GET['oubli'])): ?>
            <p>Contactez la réception pour changer votre mot de passe.</p>
        <?php endif; ?>

        <form method="post" action="connexion.php">
            <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" required>
            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required>
            <button type="button" id="voir">Afficher le mot de passe</button>
            <a href="connexion.php?oubli=1">Mot de passe oublié ?</a>
            <button type="submit" class="valider">Se connecter</button>
        </form>
        <?php if (isset($_GET['inscrit'])): ?>
    <p>Compte créé. Connectez-vous.</p>
<?php endif; ?>
<p><a href="inscription.php">Créer un compte</a></p>
    </main>
    <script>
        const champ = document.getElementById('mot_de_passe');
        const bouton = document.getElementById('voir');
        bouton.addEventListener('click', () => {
            const cache = champ.type === 'password';
            champ.type = cache ? 'text' : 'password';
            bouton.textContent = (cache ? 'Masquer' : 'Afficher') + ' le mot de passe';
        });
    </script>
<script>
// Barre de navigation
(function () {
  document.body.insertAdjacentHTML('beforeend', `
<nav class="tabbar" id="tabbar" aria-label="Navigation principale">
  <div class="tb-bg" aria-hidden="true"></div>
  <span class="tb-bubble" aria-hidden="true"></span>
  <div class="tb-list">
    <a href="index.html" aria-label="Accueil">
      <svg class="tb-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v9.5h13V10"/><path d="M10 19.5v-5h4v5"/></svg>
      <span class="tb-lab" aria-hidden="true">Accueil</span>
    </a>
    <a href="suites.html" aria-label="Suites">
      <svg class="tb-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6v12"/><path d="M3 14h18v4"/><path d="M11 14V9h7.5a2.5 2.5 0 0 1 2.5 2.5V14"/><circle cx="7" cy="10.8" r="1.8"/></svg>
      <span class="tb-lab" aria-hidden="true">Suites</span>
    </a>
    <a href="restaurants.html" aria-label="Restaurants">
      <svg class="tb-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5.5 3v5.5a3 3 0 0 0 6 0V3"/><path d="M8.5 3v18"/><path d="M17 21V3c-2.2 1.2-3.5 3.8-3.5 7v4H17"/></svg>
      <span class="tb-lab" aria-hidden="true">Restaurants</span>
    </a>
    <a href="bien-etre.html" aria-label="Bien-être">
      <svg class="tb-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20c-3.5-1.5-5.5-4.5-5.5-8 2.2.6 4.2 2.4 5.5 5 1.3-2.6 3.3-4.4 5.5-5 0 3.5-2 6.5-5.5 8z"/><path d="M12 17c-1.6-2-2.2-4.6-1.5-8 .4-1.6 1-2.8 1.5-3.5.5.7 1.1 1.9 1.5 3.5.7 3.4.1 6-1.5 8z"/></svg>
      <span class="tb-lab" aria-hidden="true">Bien-être</span>
    </a>
    <a href="contact.html" aria-label="Contacts">
      <svg class="tb-ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
      <span class="tb-lab" aria-hidden="true">Contacts</span>
    </a>
    <a href="connexion.php" aria-label="Connexion">
      <svg class="tb-ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.8"/><path d="M4.5 20.5c.8-4 3.8-6 7.5-6s6.7 2 7.5 6"/></svg>
      <span class="tb-lab" aria-hidden="true">Connexion</span>
    </a>
  </div>
</nav>
`);
  var tb = document.getElementById('tabbar');
  var tabs = [].slice.call(tb.querySelectorAll('.tb-list a'));
  var page = location.pathname.split('/').pop();
  var numeros = { 'restaurants.html': 2, 'bien-etre.html': 3, 'contact.html': 4 };
  var actif = page in numeros ? numeros[page] : 5; // 5 = Connexion et espaces des comptes

  function choisir(i) {
    tabs.forEach(function (a, k) {
      if (k === i) a.setAttribute('aria-current', 'page');
      else a.removeAttribute('aria-current');
    });
    tb.style.setProperty('--i', i);
  }

  tb.style.transition = 'none';
  choisir(actif);
  tb.offsetWidth;
  tb.style.transition = '';
  document.body.classList.add('avec-barre');

  var calme = matchMedia('(prefers-reduced-motion:reduce)').matches;
  tabs.forEach(function (a, i) {
    a.addEventListener('click', function (e) {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
      e.preventDefault();
      choisir(i);
      setTimeout(function () { location.href = a.getAttribute('href'); }, calme ? 0 : 480);
    });
  });
  window.addEventListener('pageshow', function () { choisir(actif); });
})();</script>
</body>
</html>
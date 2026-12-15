<?php
// Création du premier administrateur. Désactivée tant que CODE_INSTALLATION est vide,
// et inutilisable dès qu'un administrateur existe.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/config.php';
require __DIR__ . '/includes/utilisateurs.php';

$erreur = '';
$fait = false;
$v = [];
foreach (['code', 'prenom', 'nom', 'email', 'telephone', 'mdp', 'confirmation'] as $c) {
    $v[$c] = is_string($_POST[$c] ?? null) ? $_POST[$c] : '';
}

try {
    $deja = existe_administrateur();
} catch (Throwable $x) {
    error_log('installation.php : ' . $x->getMessage());
    $deja = true;
}
$ouverte = CODE_INSTALLATION !== '' && !$deja;

if ($ouverte && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($v['email']);
    if (!jeton_valide()) {
        $erreur = 'La page a expiré. Réessayez.';
    } elseif (!hash_equals(CODE_INSTALLATION, $v['code'])) {
        $erreur = 'Code d’installation incorrect.';
    } elseif (trim($v['prenom']) === '' || trim($v['nom']) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Remplissez le prénom, le nom et un e-mail valide.';
    } elseif (strlen($v['mdp']) < 10 || strlen($v['mdp']) > 72) {
        $erreur = 'Le mot de passe de l’administrateur doit avoir entre 10 et 72 caractères.';
    } elseif ($v['mdp'] !== $v['confirmation']) {
        $erreur = 'Les deux mots de passe sont différents.';
    } else {
        try {
            $c = creer_compte('administrateur', $v['prenom'], $v['nom'], $email, $v['telephone'], $v['mdp']);
            if ($c === null) {
                $erreur = 'Cet e-mail est déjà utilisé.';
            } else {
                try { journaliser('création administrateur', $c['email']); } catch (Throwable $x) { error_log($x->getMessage()); }
                $fait = true;
            }
        } catch (Throwable $x) {
            error_log('installation.php : ' . $x->getMessage());
            $erreur = 'Création impossible pour le moment.';
        }
    }
}
if (!$ouverte && !$fait) { http_response_code(404); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Installation</title>
    <link rel="stylesheet" href="css/connexion.css">
</head>
<body>
    <main class="panneau">
        <img class="logo" src="image/logo-symbole.png" alt="Logo">
        <?php if ($fait): ?>
            <h1>Administrateur créé</h1>
            <p>Remettez <b>CODE_INSTALLATION = ''</b> dans includes/config.php, puis <a href="connexion.php">connectez-vous</a>.</p>
        <?php elseif (!$ouverte): ?>
            <h1>Page indisponible</h1>
            <p>L’installation est terminée ou désactivée.</p>
        <?php else: ?>
            <h1>Premier administrateur</h1>
            <?php if ($erreur): ?><p role="alert"><?= e($erreur) ?></p><?php endif; ?>
            <form method="post" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
                <label>Code d’installation <input type="password" name="code" required></label>
                <label>Prénom <input type="text" name="prenom" maxlength="80" value="<?= e($v['prenom']) ?>" required></label>
                <label>Nom <input type="text" name="nom" maxlength="80" value="<?= e($v['nom']) ?>" required></label>
                <label>Adresse e-mail <input type="email" name="email" maxlength="190" value="<?= e($v['email']) ?>" required></label>
                <label>Téléphone <input type="tel" name="telephone" maxlength="30" value="<?= e($v['telephone']) ?>"></label>
                <label>Mot de passe (10 caractères minimum) <input type="password" name="mdp" minlength="10" maxlength="72" required></label>
                <label>Confirmer <input type="password" name="confirmation" required></label>
                <button type="submit" class="valider">Créer l’administrateur</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>

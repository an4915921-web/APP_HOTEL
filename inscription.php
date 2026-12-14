<?php
require __DIR__ . '/includes/auth.php';

$erreur = '';
$v = [];
foreach (['prenom', 'nom', 'email', 'telephone', 'mdp', 'confirmation'] as $c) {
    $v[$c] = is_string($_POST[$c] ?? null) ? $_POST[$c] : '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($v['email']);
    if (!jeton_valide()) {
        $erreur = 'La page a expiré. Réessayez.';
    } elseif (trim($v['prenom']) === '' || trim($v['nom']) === ''
        || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Remplissez le prénom, le nom et un e-mail valide.';
    } elseif (strlen($v['mdp']) < 8 || strlen($v['mdp']) > 72) {
        $erreur = 'Le mot de passe doit avoir entre 8 et 72 caractères.';
    } elseif ($v['mdp'] !== $v['confirmation']) {
        $erreur = 'Les deux mots de passe sont différents.';
    } else {
        try {
            require __DIR__ . '/config/database.php';
            $r = $pdo->prepare(
                "INSERT INTO utilisateur (nom, prenom, email, telephone, mot_de_passe_hash, role)
                 VALUES (?, ?, ?, ?, ?, 'client')"
            );
            $r->execute([trim($v['nom']), trim($v['prenom']), $email,
                trim($v['telephone']), password_hash($v['mdp'], PASSWORD_DEFAULT)]);
            header('Location: connexion.php?inscrit=1');
            exit;
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $erreur = $ex->getCode() === '23000'
                ? 'Cet e-mail a déjà un compte.'
                : 'Service indisponible.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription</title>
    <link rel="stylesheet" href="css/connexion.css">
</head>
<body>
    <main class="panneau">
        <img class="logo" src="image/logo-symbole.png" alt="Logo">
        <h1>Créer un compte</h1>
        <?php if ($erreur): ?><p role="alert"><?= e($erreur) ?></p><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
            <label>Prénom <input type="text" name="prenom" maxlength="80" value="<?= e($v['prenom']) ?>" required></label>
            <label>Nom <input type="text" name="nom" maxlength="80" value="<?= e($v['nom']) ?>" required></label>
            <label>Adresse e-mail <input type="email" name="email" maxlength="190" value="<?= e($v['email']) ?>" required></label>
            <label>Téléphone <input type="tel" name="telephone" maxlength="30" value="<?= e($v['telephone']) ?>"></label>
            <label>Mot de passe <input type="password" name="mdp" minlength="8" maxlength="72" required></label>
            <label>Confirmer <input type="password" name="confirmation" required></label>
            <button type="submit" class="valider">S’inscrire</button>
        </form>
        <p><a href="connexion.php">J’ai déjà un compte</a></p>
    </main>
</body>
</html>
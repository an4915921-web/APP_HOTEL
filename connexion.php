<?php
require __DIR__ . '/includes/auth.php';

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
            require __DIR__ . '/config/database.php';
            $requete = $pdo->prepare(
                'SELECT id_utilisateur, prenom, mot_de_passe_hash, role
                 FROM utilisateur WHERE email = ?'
            );
            $requete->execute([$email]);
            $compte = $requete->fetch();

            if ($compte && password_verify($mdp, $compte['mot_de_passe_hash'])) {
                session_regenerate_id(true);
                $_SESSION['id'] = $compte['id_utilisateur'];
                $_SESSION['prenom'] = $compte['prenom'];
                $_SESSION['role'] = $compte['role'];
                $_SESSION['activite'] = time();
                                $pages = ['administrateur' => 'espace_admin.php',
                          'réceptionniste' => 'espace_reception.php'];
                header('Location: ' . ($pages[$compte['role']] ?? 'accueil.php'));
                exit;
            }
            $erreur = 'E-mail ou mot de passe incorrect.';
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $erreur = 'Service indisponible. Réessayez plus tard.';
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
</body>
</html>
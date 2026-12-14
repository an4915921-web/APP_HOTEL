<?php
require __DIR__ . '/includes/auth.php';
exiger_role(['client', 'réceptionniste', 'administrateur']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accueil</title>
    <link rel="stylesheet" href="css/connexion.css">
    <link rel="stylesheet" href="css/barre.css">
</head>
<body class="barre-pied">
    <main class="panneau">
        <img class="logo" src="image/logo-symbole.png" alt="Logo">
        <h1>Bienvenue <?= e($_SESSION['prenom']) ?></h1>
        <p>Votre rôle : <?= e($_SESSION['role']) ?></p>
        <form method="post" action="deconnexion.php">
            <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
            <button type="submit" class="valider">Se déconnecter</button>
        </form>
    </main>
</body>
</html>
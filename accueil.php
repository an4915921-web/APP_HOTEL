<?php
require __DIR__ . '/includes/auth.php';
exiger_role(['client', 'réceptionniste', 'administrateur']);
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><title>Accueil</title></head>
<body>
    <h1>Bienvenue <?= e($_SESSION['prenom']) ?></h1>
    <p>Votre rôle : <?= e($_SESSION['role']) ?></p>
    <form method="post" action="deconnexion.php">
        <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
        <button type="submit">Se déconnecter</button>
    </form>
</body>
</html>
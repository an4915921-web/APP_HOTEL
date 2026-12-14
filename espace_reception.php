<?php
require __DIR__ . '/includes/auth.php';
exiger_role(['réceptionniste']);
require __DIR__ . '/config/database.php';
$clients = $pdo->query("SELECT prenom, nom, email, telephone FROM utilisateur WHERE role = 'client'")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Réception</title><link rel="stylesheet" href="css/connexion.css"></head>
<body>
<main class="panneau large">
    <img class="logo" src="image/logo-symbole.png" alt="Logo">
    <h1>Réception</h1>
    <?php foreach ($clients as $c): ?>
        <p><?= e($c['prenom'] . ' ' . $c['nom']) ?><br>
           <?= e($c['email'] . ' ' . ($c['telephone'] ?? '')) ?></p>
    <?php endforeach; ?>
    <form method="post" action="deconnexion.php">
        <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
        <button type="submit" class="valider">Se déconnecter</button>
    </form>
</main>
</body>
</html>
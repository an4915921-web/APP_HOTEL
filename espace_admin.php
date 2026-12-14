<?php
require __DIR__ . '/includes/auth.php';
exiger_role(['administrateur']);
require __DIR__ . '/includes/comptes_demo.php';
$roles = ['client', 'réceptionniste', 'administrateur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && jeton_valide()) {
    // Pas de base de données pour l'instant : le changement de rôle n'est pas enregistré
    header('Location: espace_admin.php');
    exit;
}
$comptes = $comptes_demo;
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Administration</title><link rel="stylesheet" href="css/connexion.css"><link rel="stylesheet" href="css/barre.css"></head>
<body class="barre-pied">
<main class="panneau large">
    <img class="logo" src="image/logo-symbole.png" alt="Logo">
    <h1>Administration</h1>
    <?php foreach ($comptes as $c): ?>
        <form method="post">
            <p><?= e($c['prenom']) ?> — <?= e($c['email']) ?></p>
            <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
            <input type="hidden" name="id" value="<?= (int) $c['id_utilisateur'] ?>">
            <select name="role">
                <?php foreach ($roles as $role): ?>
                    <option <?= $role === $c['role'] ? 'selected' : '' ?>><?= e($role) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Changer le rôle</button>
        </form>
    <?php endforeach; ?>
    <form method="post" action="deconnexion.php">
        <input type="hidden" name="csrf" value="<?= e(jeton_csrf()) ?>">
        <button type="submit" class="valider">Se déconnecter</button>
    </form>
</main>
</body>
</html>
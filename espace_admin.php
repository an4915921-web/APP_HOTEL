<?php
require __DIR__ . '/includes/auth.php';
exiger_role(['administrateur']);
require __DIR__ . '/config/database.php';
$roles = ['client', 'réceptionniste', 'administrateur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && jeton_valide()) {
    $id = (int) ($_POST['id'] ?? 0);
    $role = $_POST['role'] ?? '';
    // L'administrateur ne peut pas changer son propre rôle
    if (in_array($role, $roles, true) && $id !== (int) $_SESSION['id']) {
        $r = $pdo->prepare('UPDATE utilisateur SET role = ? WHERE id_utilisateur = ?');
        $r->execute([$role, $id]);
    }
    header('Location: espace_admin.php');
    exit;
}
$comptes = $pdo->query('SELECT id_utilisateur, prenom, email, role FROM utilisateur')->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Administration</title><link rel="stylesheet" href="css/connexion.css"></head>
<body>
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
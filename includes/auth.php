<?php
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']),
    'samesite' => 'Lax',
]);
session_start();

// Déconnexion après 30 minutes sans activité
if (isset($_SESSION['id'])) {
    if (time() - $_SESSION['activite'] > 1800) {
        $_SESSION = [];
        session_regenerate_id(true);
    } else {
        $_SESSION['activite'] = time();
    }
}

function jeton_csrf(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function jeton_valide(): bool {
    $recu = $_POST['csrf'] ?? '';
    return is_string($recu) && hash_equals(jeton_csrf(), $recu);
}

function e(string $texte): string {
    return htmlspecialchars($texte, ENT_QUOTES, 'UTF-8');
}

function exiger_role(array $roles): void {
    header('Cache-Control: no-store');
    if (!isset($_SESSION['id'])) {
        header('Location: connexion.php');
        exit;
    }
    if (!in_array($_SESSION['role'], $roles, true)) {
        http_response_code(403);
        exit('Accès refusé.');
    }
}
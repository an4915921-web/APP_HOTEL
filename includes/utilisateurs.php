<?php
// Comptes utilisateurs réels (fichier donnees/utilisateurs.json, mots de passe hachés).
require_once __DIR__ . '/stockage.php';

const ROLES_VALIDES = ['client', 'réceptionniste', 'administrateur'];

// Hachage factice pour garder le même temps de réponse quand l'e-mail n'existe pas.
const HASH_FACTICE = '$2y$10$wOvBnVpgtQk.CsSXzxVkxen6x90Ylevhb/OQNENtX6yL6dpH1h1Pi';

function normaliser_email(string $email): string {
    $email = trim($email);
    return function_exists('mb_strtolower') ? mb_strtolower($email, 'UTF-8') : strtolower($email);
}

function utilisateurs_lire(): array {
    return lire_json('utilisateurs');
}

function existe_administrateur(): bool {
    foreach (utilisateurs_lire() as $u) {
        if ($u['role'] === 'administrateur' && ($u['actif'] ?? true)) return true;
    }
    return false;
}

function utilisateur_par_email(string $email): ?array {
    $email = normaliser_email($email);
    foreach (utilisateurs_lire() as $u) {
        if ($u['email'] === $email) return $u;
    }
    return null;
}

// Crée un compte. Retourne le compte, ou null si l'e-mail existe déjà.
// Les inscriptions publiques passent par creer_client() : le rôle y est toujours « client ».
function creer_compte(string $role, string $prenom, string $nom, string $email, string $tel, string $mdp): ?array {
    if (!in_array($role, ROLES_VALIDES, true)) throw new InvalidArgumentException('Rôle invalide');
    $email = normaliser_email($email);
    return avec_verrou(function () use ($role, $prenom, $nom, $email, $tel, $mdp) {
        $u = lire_json('utilisateurs');
        $max = 0;
        foreach ($u as $x) {
            if ($x['email'] === $email) return null;
            $max = max($max, (int) $x['id_utilisateur']);
        }
        $c = [
            'id_utilisateur' => $max + 1,
            'prenom' => trim($prenom), 'nom' => trim($nom), 'email' => $email,
            'telephone' => trim($tel), 'role' => $role,
            'mdp' => password_hash($mdp, PASSWORD_DEFAULT),
            'cree' => date('Y-m-d H:i:s'), 'actif' => true,
        ];
        $u[] = $c;
        ecrire_json('utilisateurs', $u);
        return $c;
    });
}

function creer_client(string $prenom, string $nom, string $email, string $tel, string $mdp): ?array {
    return creer_compte('client', $prenom, $nom, $email, $tel, $mdp);
}

// Limitation des essais : 5 échecs en 15 minutes par e-mail et par adresse IP.
function connexion_bloquee(string $email): bool {
    $cle = hash('sha256', normaliser_email($email) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    $t = lire_json('tentatives');
    $recent = array_filter($t[$cle] ?? [], fn($x) => $x > time() - 900);
    return count($recent) >= 5;
}

function connexion_echec(string $email): void {
    $cle = hash('sha256', normaliser_email($email) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    avec_verrou(function () use ($cle) {
        $t = lire_json('tentatives');
        foreach ($t as $k => $v) {
            $t[$k] = array_values(array_filter($v, fn($x) => $x > time() - 900));
            if (!$t[$k]) unset($t[$k]);
        }
        $t[$cle][] = time();
        ecrire_json('tentatives', $t);
    });
}

function connexion_reussie(string $email): void {
    $cle = hash('sha256', normaliser_email($email) . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    avec_verrou(function () use ($cle) {
        $t = lire_json('tentatives');
        unset($t[$cle]);
        ecrire_json('tentatives', $t);
    });
}

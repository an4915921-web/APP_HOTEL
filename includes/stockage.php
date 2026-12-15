<?php
// Stockage dans des fichiers JSON (sans base de données).
date_default_timezone_set('Africa/Abidjan');
const DOSSIER_DONNEES = __DIR__ . '/../donnees';

function donnees_init(): void {
    if (!is_dir(DOSSIER_DONNEES)) {
        mkdir(DOSSIER_DONNEES, 0775, true);
    }
    // Interdit l'accès direct aux fichiers depuis le navigateur (Apache 2.4 / WAMP)
    $ht = DOSSIER_DONNEES . '/.htaccess';
    if (!is_file($ht)) {
        file_put_contents($ht, "Require all denied\n");
    }
}

function lire_json(string $nom): array {
    $f = DOSSIER_DONNEES . "/$nom.json";
    if (!is_file($f)) {
        return [];
    }
    $d = json_decode((string) file_get_contents($f), true);
    if (!is_array($d)) {
        throw new RuntimeException("Fichier $nom illisible");
    }
    return $d;
}

function ecrire_json(string $nom, array $donnees): void {
    $f = DOSSIER_DONNEES . "/$nom.json";
    $tmp = $f . '.tmp';
    $json = json_encode($donnees, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false || file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, $f)) {
        throw new RuntimeException("Écriture de $nom impossible");
    }
}

// Une seule opération à la fois : lecture, vérification et écriture dans le même verrou.
function avec_verrou(callable $action) {
    donnees_init();
    $h = fopen(DOSSIER_DONNEES . '/verrou.lock', 'c');
    if (!$h || !flock($h, LOCK_EX)) {
        throw new RuntimeException('Verrou indisponible');
    }
    try {
        return $action();
    } finally {
        flock($h, LOCK_UN);
        fclose($h);
    }
}

function reservation_active(array $r): bool {
    if (in_array($r['statut'], ['Annulée', 'Expirée', 'Terminée'], true)) {
        return false;
    }
    return !($r['statut'] === 'En attente de paiement' && $r['exp'] < time() * 1000);
}

function chambre_libre(array $reservations, array $maintenances, string $ch, string $arr, string $dep): bool {
    foreach ($maintenances as $m) {
        if ($m['ch'] === $ch && $arr <= $m['to'] && $m['from'] < $dep) return false;
    }
    foreach ($reservations as $r) {
        if ($r['ch'] === $ch && reservation_active($r) && $arr < $r['dep'] && $r['arr'] < $dep) return false;
    }
    return true;
}

function journaliser(string $type, string $email): void {
    avec_verrou(function () use ($type, $email) {
        $j = lire_json('journal');
        $j[] = ['type' => $type, 'email' => $email, 'date' => date('Y-m-d H:i:s')];
        ecrire_json('journal', array_slice($j, -500));
    });
}
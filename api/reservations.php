<?php
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/stockage.php';
require __DIR__ . '/../includes/catalogue.php';
require __DIR__ . '/../includes/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const MSG_ERREUR = 'Impossible de vérifier la disponibilité pour le moment. Veuillez réessayer.';
const MSG_COMPLET = 'Cette suite n’est pas disponible pour les dates sélectionnées. Choisissez d’autres dates ou une autre suite.';

function repondre(int $code, array $d): void {
    http_response_code($code);
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}

$estClient = isset($_SESSION['id']) && ($_SESSION['role'] ?? '') === 'client';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $res = lire_json('reservations');
        $public = [];
        $miennes = [];
        foreach ($res as $r) {
            if (reservation_active($r)) {
                $public[] = ['ch' => $r['ch'], 'arr' => $r['arr'], 'dep' => $r['dep'], 'statut' => $r['statut'], 'exp' => $r['exp']];
            }
            if ($estClient && $r['uid'] === $_SESSION['id']) {
                $miennes[] = $r;
            }
        }
        repondre(200, [
            'client' => $estClient ? ($_SESSION['email'] ?? '') : '',
            'csrf' => jeton_csrf(),
            'res' => $public,
            'mine' => $miennes,
            'maint' => lire_json('maintenances'),
        ]);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        repondre(405, ['message' => 'Méthode non autorisée.']);
    }
    $recu = $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!hash_equals(jeton_csrf(), $recu)) {
        repondre(403, ['message' => 'La page a expiré. Rechargez-la.']);
    }
    if (!$estClient) {
        repondre(401, ['message' => 'Connectez-vous avec un compte client pour réserver.']);
    }
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) {
        repondre(400, ['message' => 'Requête invalide.']);
    }

    if (($in['action'] ?? '') === 'creer') {
        $cat = is_string($in['cat'] ?? null) ? $in['cat'] : '';
        $arr = is_string($in['arr'] ?? null) ? $in['arr'] : '';
        $dep = is_string($in['dep'] ?? null) ? $in['dep'] : '';
        $g = (int) ($in['g'] ?? 0);
        $cata = catalogue();
        $d1 = DateTimeImmutable::createFromFormat('!Y-m-d', $arr);
        $d2 = DateTimeImmutable::createFromFormat('!Y-m-d', $dep);
        if (!isset($cata[$cat]) || !$d1 || !$d2 || $d1->format('Y-m-d') !== $arr || $d2->format('Y-m-d') !== $dep) {
            repondre(400, ['message' => 'Choisissez un hébergement et des dates valides.']);
        }
        if ($arr < date('Y-m-d')) repondre(400, ['message' => 'La date d’arrivée ne peut pas être antérieure à aujourd’hui.']);
        if ($dep <= $arr) repondre(400, ['message' => 'La date de départ doit être postérieure à la date d’arrivée.']);
        if ($g < 1 || $g > $cata[$cat]['cap']) repondre(400, ['message' => 'Capacité maximale : ' . $cata[$cat]['cap'] . ' personnes.']);

        $nuits = $d1->diff($d2)->days;
        $heb = $nuits * $cata[$cat]['tarif'];

        $nouvelle = avec_verrou(function () use ($cat, $arr, $dep, $g, $cata, $heb) {
            $res = lire_json('reservations');
            $maint = lire_json('maintenances');
            $libre = null;
            for ($k = 1; $k <= $cata[$cat]['unites']; $k++) {
                if (chambre_libre($res, $maint, "$cat-$k", $arr, $dep)) { $libre = "$cat-$k"; break; }
            }
            if ($libre === null) return null;
            $r = [
                'ref' => 'SIV-' . strtoupper(bin2hex(random_bytes(4))),
                'uid' => $_SESSION['id'],
                'email' => $_SESSION['email'] ?? '',
                'nom' => trim(($_SESSION['prenom'] ?? '') . ' ' . ($_SESSION['nom'] ?? '')),
                'cat' => $cat, 'ch' => $libre, 'arr' => $arr, 'dep' => $dep, 'g' => $g,
                'heb' => $heb,
                'acompte' => (int) round($heb * ACOMPTE_POURCENT / 100),
                'statut' => 'En attente de paiement',
                'exp' => (time() + DELAI_EXPIRATION_H * 3600) * 1000,
                'pay' => [],
                'creee' => date('Y-m-d H:i:s'),
            ];
            $res[] = $r;
            ecrire_json('reservations', $res);
            return $r;
        });
        if ($nouvelle === null) repondre(409, ['message' => MSG_COMPLET]);
        repondre(200, ['reservation' => $nouvelle, 'mode' => MODE_PAIEMENT]);
    }

    if (($in['action'] ?? '') === 'payer') {
        if (MODE_PAIEMENT !== 'simulation') {
            repondre(403, ['message' => 'Le paiement en ligne n’est pas activé. Réglez l’acompte à la réception : l’hôtel confirmera votre réservation.']);
        }
        $ref = is_string($in['ref'] ?? null) ? $in['ref'] : '';
        $ok = ($in['ok'] ?? false) === true;
        $retour = avec_verrou(function () use ($ref, $ok) {
            $res = lire_json('reservations');
            foreach ($res as &$r) {
                if ($r['ref'] !== $ref || $r['uid'] !== $_SESSION['id']) continue;
                if ($r['statut'] !== 'En attente de paiement' || !reservation_active($r)) return 'expiree';
                $r['pay'][] = ['type' => 'acompte', 'm' => $r['acompte'], 'date' => time() * 1000, 'methode' => 'Simulation', 'ok' => $ok];
                if ($ok) $r['statut'] = 'Confirmée';
                ecrire_json('reservations', $res);
                return $r;
            }
            return null;
        });
        if ($retour === null) repondre(404, ['message' => 'Réservation introuvable.']);
        if ($retour === 'expiree') repondre(409, ['message' => 'Cette réservation a expiré : l’acompte n’a pas été réglé dans le délai.']);
        repondre(200, ['reservation' => $retour]);
    }

    repondre(400, ['message' => 'Action inconnue.']);
} catch (Throwable $e) {
    error_log('reservations.php : ' . $e->getMessage());
    repondre(500, ['message' => MSG_ERREUR]);
}
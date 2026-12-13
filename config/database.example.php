<?php
// Copier ce fichier sous le nom database.php puis compléter
$pdo = new PDO(
    'mysql:host=localhost;dbname=NOM_BASE;charset=utf8mb4',
    'UTILISATEUR',
    'MOT_DE_PASSE',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);
<?php
// Comptes de démonstration (remplacent la base de données pour l'instant)
// Mot de passe de tous les comptes : demo1234
$comptes_demo = [
    ['id_utilisateur' => 1, 'prenom' => 'Admin',  'nom' => 'Demo', 'email' => 'admin@demo.ci',     'telephone' => '',            'role' => 'administrateur'],
    ['id_utilisateur' => 2, 'prenom' => 'Rita',   'nom' => 'Demo', 'email' => 'reception@demo.ci', 'telephone' => '',            'role' => 'réceptionniste'],
    ['id_utilisateur' => 3, 'prenom' => 'Client', 'nom' => 'Demo', 'email' => 'client@demo.ci',    'telephone' => '0102030405',  'role' => 'client'],
];
const MOT_DE_PASSE_DEMO = 'demo1234';
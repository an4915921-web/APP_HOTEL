<?php
// Réglages de l'application.
// 'manuel'     : l'acompte est réglé à la réception (ou par Mobile Money hors site) ;
//                l'hôtel le confirme depuis l'espace admin / réception.
// 'simulation' : boutons de paiement factices pour les démonstrations (NE PAS utiliser en production,
//                n'importe quel client pourrait confirmer sa réservation sans payer).
const MODE_PAIEMENT = 'manuel';

// Création du PREMIER administrateur (page installation.php).
// 1. Écrivez ici un code secret long (ex. 20 caractères) et envoyez ce fichier sur le serveur.
// 2. Ouvrez installation.php, saisissez ce code et créez le compte.
// 3. Remettez '' : la page est alors désactivée. Elle ne fonctionne de toute façon
//    que tant qu'aucun administrateur n'existe.
const CODE_INSTALLATION = 'test-local-123';

<?php
// Catalogue des hébergements (unités et capacités repris de suites.html).
// Tarifs en FCFA : VALEURS DE TEST, à remplacer par les vrais tarifs.
const ACOMPTE_POURCENT = 30;
const DELAI_EXPIRATION_H = 24;

function catalogue(): array {
    return [
        'classique' => ['nom' => 'Chambre Classique', 'cap' => 2, 'unites' => 3, 'tarif' => 120000],
        'superieure' => ['nom' => 'Chambre Supérieure', 'cap' => 2, 'unites' => 2, 'tarif' => 150000],
        'superieure-jumeaux' => ['nom' => 'Chambre Supérieure, lits jumeaux', 'cap' => 2, 'unites' => 2, 'tarif' => 150000],
        'luxury' => ['nom' => 'Chambre Luxury', 'cap' => 2, 'unites' => 2, 'tarif' => 180000],
        'junior' => ['nom' => 'Suite Junior', 'cap' => 2, 'unites' => 2, 'tarif' => 220000],
        'prestige' => ['nom' => 'Suite Prestige', 'cap' => 2, 'unites' => 2, 'tarif' => 280000],
        'opera' => ['nom' => 'Suite Opéra', 'cap' => 2, 'unites' => 1, 'tarif' => 380000],
        'imperiale' => ['nom' => 'Suite Impériale', 'cap' => 2, 'unites' => 1, 'tarif' => 550000],
        'presidentielle' => ['nom' => 'Suite Présidentielle', 'cap' => 6, 'unites' => 1, 'tarif' => 900000],
    ];
}
<?php
/**
 * index.php
 * Point d'entrée :
 *  - utilisateur connecté  : redirection vers son tableau de bord selon le rôle ;
 *  - visiteur non connecté : affichage de la Landing Page (connexion en modale).
 */
require_once __DIR__ . '/includes/auth.php';

$utilisateur = utilisateur_courant();

if ($utilisateur !== null) {
    rediriger(tableau_de_bord_url($utilisateur['role']));
}

require __DIR__ . '/includes/landing.php';

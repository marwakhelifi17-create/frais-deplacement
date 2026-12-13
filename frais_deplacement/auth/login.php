<?php
/**
 * auth/login.php
 * Traitement de la connexion : vérifie l'email et le mot de passe, puis ouvre la session.
 *
 * Le formulaire de connexion est affiché dans la fenêtre modale de la Landing Page
 * (includes/landing.php) et envoie son POST ici. Ce fichier conserve exactement le
 * mécanisme d'authentification d'origine (CSRF, requête préparée, password_verify,
 * session régénérée). Une erreur renvoie vers la Landing Page, modale ouverte.
 */
require_once __DIR__ . '/../includes/auth.php';

// Un utilisateur déjà connecté n'a rien à faire ici : retour à son tableau de bord
if (utilisateur_courant() !== null) {
    rediriger('index.php');
}

// Accès direct (GET) : la connexion se fait dans la modale de la page d'accueil
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('index.php?connexion=1');
}

$erreurs = [];   // liste des messages d'erreur à afficher
$email   = '';   // pour réafficher l'email saisi en cas d'erreur

// --- Traitement du formulaire (méthode POST) ---
{
    verifier_csrf();   // refuse la requête si le jeton CSRF est invalide

    $email        = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';

    if ($email === '' || $mot_de_passe === '') {
        $erreurs[] = 'Veuillez saisir votre email et votre mot de passe.';
    } else {
        // Requête préparée : l'email n'est jamais concaténé dans le SQL
        $requete = $pdo->prepare(
            'SELECT id, nom, mot_de_passe FROM utilisateurs WHERE email = :email'
        );
        $requete->execute([':email' => $email]);
        $compte = $requete->fetch();

        // password_verify compare le mot de passe saisi avec le hash stocké en base
        if ($compte && password_verify($mot_de_passe, $compte['mot_de_passe'])) {

            // Si l'algorithme de hachage par défaut a évolué, on met le hash à jour
            if (password_needs_rehash($compte['mot_de_passe'], PASSWORD_DEFAULT)) {
                $maj = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = :hash WHERE id = :id');
                $maj->execute([
                    ':hash' => password_hash($mot_de_passe, PASSWORD_DEFAULT),
                    ':id'   => $compte['id'],
                ]);
            }

            connecter_utilisateur($compte);   // régénère l'id de session et mémorise l'utilisateur
            unset($_SESSION['csrf_token']);   // nouveau jeton CSRF pour la nouvelle session

            definir_message('success', 'Bienvenue ' . $compte['nom'] . ' !');
            rediriger('index.php');           // index.php redirige selon le rôle
        } else {
            // Message volontairement vague : on ne révèle pas si l'email existe
            $erreurs[] = 'Email ou mot de passe incorrect.';
        }
    }
}

// Échec : on mémorise les erreurs et l'email saisi, puis on rouvre la modale
$_SESSION['login_erreurs'] = $erreurs;
$_SESSION['login_email']   = $email;
rediriger('index.php?connexion=1');

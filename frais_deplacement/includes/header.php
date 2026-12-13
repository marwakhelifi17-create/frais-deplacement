<?php
/**
 * includes/header.php
 * En-tête commun : <head>, barre de navigation adaptée au rôle, messages flash.
 *
 * Variable optionnelle à définir AVANT l'inclusion :
 *   $titre_page : titre de l'onglet et de la page
 *
 * Ce fichier suppose que includes/auth.php a déjà été inclus.
 */

$titre_page   = $titre_page ?? 'Gestion des frais de déplacement';
$utilisateur_nav = utilisateur_courant();     // null si visiteur non connecté

// Notifications de l'employé (cloche dans la barre de navigation)
$nb_notifs_nav = 0;
$notifs_nav    = [];
if ($utilisateur_nav && $utilisateur_nav['role'] === 'employe') {
    require_once __DIR__ . '/fonctions_notifications.php';
    $nb_notifs_nav = compter_notifications_non_lues($pdo, (int) $utilisateur_nav['id']);
    $notifs_nav    = liste_notifications($pdo, (int) $utilisateur_nav['id'], 6);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titre_page) ?> - Frais de déplacement</title>
    <!-- Bootstrap 5 (CDN) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <!-- Polices : Inter (interface) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <!-- Bootstrap Icons (icônes animées par style.css) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Notre feuille de style personnalisée -->
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="d-flex flex-column min-vh-100">

<!-- ===================== BARRE DE NAVIGATION ===================== -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= e(url('index.php')) ?>"><span class="marque-ico"><i class="bi bi-airplane-fill"></i></span>Frais de déplacement</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#menuPrincipal" aria-controls="menuPrincipal"
                aria-expanded="false" aria-label="Afficher le menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="menuPrincipal">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <?php if ($utilisateur_nav): ?>

                    <?php // Menu de l'employé ?>
                    <?php if ($utilisateur_nav['role'] === 'employe'): ?>
                        <?= lien_nav('employe/index.php', 'Tableau de bord') ?>
                        <?= lien_nav('employe/missions.php', 'Mes missions') ?>
                        <?= lien_nav('employe/frais.php', 'Mes frais') ?>

                    <?php // Menu du manager ?>
                    <?php elseif ($utilisateur_nav['role'] === 'manager'): ?>
                        <?= lien_nav('manager/index.php', 'Tableau de bord') ?>
                        <?= lien_nav('manager/frais_equipe.php', 'Frais de l\'équipe') ?>

                    <?php // Menu de l'administrateur ?>
                    <?php elseif ($utilisateur_nav['role'] === 'admin'): ?>
                        <?= lien_nav('admin/index.php', 'Tableau de bord') ?>
                        <?= lien_nav('admin/utilisateurs.php', 'Utilisateurs') ?>
                        <?= lien_nav('admin/categories.php', 'Catégories') ?>
                        <?= lien_nav('admin/rapports.php', 'Rapports') ?>
                    <?php endif; ?>

                <?php endif; ?>
            </ul>

            <ul class="navbar-nav align-items-lg-center">
                <?php if ($utilisateur_nav): ?>

                    <?php // Cloche de notifications (employés) ?>
                    <?php if ($utilisateur_nav['role'] === 'employe'): ?>
                    <li class="nav-item dropdown notif-cloche">
                        <a class="nav-link" href="#" role="button" data-bs-toggle="dropdown"
                           aria-expanded="false" aria-label="Notifications (<?= (int) $nb_notifs_nav ?> non lues)">
                            <i class="bi <?= $nb_notifs_nav > 0 ? 'bi-bell-fill' : 'bi-bell' ?>"></i>
                            <?php if ($nb_notifs_nav > 0): ?>
                                <span class="notif-badge"><?= $nb_notifs_nav > 9 ? '9+' : (int) $nb_notifs_nav ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end notif-menu">
                            <div class="notif-entete">
                                <strong>Notifications</strong>
                                <?php if ($nb_notifs_nav > 0): ?>
                                    <form method="post" action="<?= e(url('employe/notifications.php')) ?>" class="m-0">
                                        <?= csrf_champ() ?>
                                        <input type="hidden" name="action" value="tout_lire">
                                        <button type="submit" class="notif-lien-lire">Tout marquer comme lu</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                            <?php if (empty($notifs_nav)): ?>
                                <div class="notif-vide"><i class="bi bi-bell-slash"></i>Aucune notification pour le moment.</div>
                            <?php endif; ?>
                            <?php foreach ($notifs_nav as $n): $st = style_notification($n['type']); ?>
                                <a class="notif-item <?= $n['lue'] ? '' : 'non-lue' ?>"
                                   href="<?= e(url('employe/notifications.php?ouvrir=' . (int) $n['id'])) ?>">
                                    <span class="notif-ico text-bg-<?= e($st['classe']) ?>"><i class="bi <?= e($st['icone']) ?>"></i></span>
                                    <span class="notif-corps">
                                        <span class="notif-texte"><?= e($n['message']) ?></span>
                                        <span class="notif-temps"><?= e(temps_ecoule($n['date_creation'])) ?></span>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                            <a class="notif-pied" href="<?= e(url('employe/notifications.php')) ?>">Voir toutes les notifications</a>
                        </div>
                    </li>
                    <?php endif; ?>

                    <!-- Menu déroulant de l'utilisateur connecté -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="avatar"><?= e(mb_strtoupper(mb_substr($utilisateur_nav['nom'], 0, 1))) ?></span>
                            <?= e($utilisateur_nav['nom']) ?>
                            <span class="badge text-bg-secondary"><?= e(libelle_role($utilisateur_nav['role'])) ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?= e(url('auth/profil.php')) ?>"><i class="bi bi-person-circle"></i>Mon profil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= e(url('auth/logout.php')) ?>"><i class="bi bi-box-arrow-right"></i>Déconnexion</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <?= lien_nav('auth/login.php', 'Connexion') ?>
                    <?= lien_nav('auth/register.php', 'Inscription') ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- ===================== CONTENU PRINCIPAL ===================== -->
<main class="container my-4 flex-grow-1">

    <?php // Affichage des messages de succès / d'erreur (messages flash) ?>
    <?php foreach (recuperer_messages() as $message): ?>
        <div class="alert alert-<?= e($message['type']) ?> alert-dismissible fade show" role="alert">
            <i class="bi <?= e(icone_alerte($message['type'])) ?> alert-ico"></i>
            <span><?= e($message['texte']) ?></span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
        </div>
    <?php endforeach; ?>
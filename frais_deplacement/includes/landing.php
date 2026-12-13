<?php
/**
 * includes/landing.php
 * Vue de la Landing Page affichée aux visiteurs non connectés (via index.php).
 * La connexion se fait dans une fenêtre modale dont le formulaire envoie un
 * vrai POST vers auth/login.php (même jeton CSRF, même traitement PHP).
 *
 * Suppose que includes/auth.php a déjà été inclus (session, url(), e(), csrf).
 */

// Messages flash (ex. « Vous avez été déconnecté ») + erreurs de connexion
$messages_flash  = recuperer_messages();
$erreurs_login   = $_SESSION['login_erreurs'] ?? [];
$email_precedent = $_SESSION['login_email'] ?? '';
unset($_SESSION['login_erreurs'], $_SESSION['login_email']);

// La modale s'ouvre seule en cas d'erreur, ou si on arrive avec ?connexion=1
$ouvrir_modale = !empty($erreurs_login) || (($_GET['connexion'] ?? '') === '1');

/** Icône SVG issue du sprite défini plus bas. */
function ico(string $nom, string $classe = ''): string
{
    return '<svg class="icon ' . e($classe) . '" aria-hidden="true"><use href="#i-' . e($nom) . '"/></svg>';
}

$fonctionnalites = [
    ['plane',    'Demandes de déplacement',  'Créez une mission avec destination, dates et objectif, puis modifiez-la tant que nécessaire.'],
    ['receipt',  'Frais professionnels',     'Déclarez transport, hébergement, restauration ou autres dépenses et joignez le justificatif (PDF, JPG, PNG).'],
    ['search',   'Suivi des demandes',       'Chaque frais affiche son statut : en attente, validé, refusé ou remboursé.'],
    ['check',    'Validation par le manager', 'Le responsable examine les frais de son équipe, les valide ou les refuse avec un commentaire.'],
    ['users',    'Gestion des utilisateurs', 'L\'administrateur crée les comptes, attribue les rôles et rattache chaque employé à un manager.'],
    ['chart',    'Tableaux de bord et rapports', 'Un tableau de bord par rôle et des rapports chiffrés avec graphiques pour l\'administrateur.'],
    ['history',  'Historique',               'Retrouvez vos missions et vos frais passés, avec leur détail et la décision prise.'],
    ['wallet',   'Suivi des remboursements', 'Le statut « Remboursé » indique que la somme a bien été versée à l\'employé.'],
];

$etapes = [
    ['L\'employé crée sa mission',     'Il renseigne la destination, les dates et l\'objectif du déplacement.',            'Employé'],
    ['Il déclare ses frais',           'Pour chaque dépense : catégorie, montant, date et justificatif en pièce jointe.',   'Employé'],
    ['Le manager examine',             'Il consulte le détail, puis valide ou refuse chaque frais en laissant un commentaire.', 'Manager'],
    ['Remboursement et suivi',         'Le frais passe à « Remboursé » et reste consultable ; l\'administrateur suit les totaux.', 'Manager · Admin'],
];

$avantages = [
    ['Centralisation des demandes',          'Missions, frais et justificatifs au même endroit, fini les fichiers dispersés.'],
    ['Gain de temps administratif',          'Moins de saisies répétées et de relances : chacun voit où en est chaque demande.'],
    ['Meilleur suivi des dépenses',          'Totaux par statut et par catégorie pour garder la main sur le budget.'],
    ['Validations simplifiées',              'Le manager traite chaque frais en quelques clics, décision et motif tracés.'],
    ['Interface accessible et intuitive',    'Une navigation claire adaptée à chaque rôle, utilisable sur ordinateur comme sur mobile.'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Frais de Déplacement – Gérez vos déplacements professionnels</title>
    <meta name="description" content="Plateforme de gestion des missions, des frais de déplacement et de leur validation : suivi clair, remboursements tracés, rapports pour l'administrateur.">
    <meta name="theme-color" content="#2563EB">
    <link rel="icon" type="image/svg+xml" href="<?= e(url('assets/images/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= e(url('assets/css/landing.css')) ?>">
    <script>document.documentElement.classList.add('js');</script>
</head>
<body class="landing">

<!-- Sprite d'icônes (SVG inline : aucune dépendance externe) -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <symbol id="i-plane" viewBox="0 0 24 24"><path d="M21.5 3 2.5 10.5l7 3 3 7z"/><path d="M9.5 13.5 21.5 3"/></symbol>
    <symbol id="i-receipt" viewBox="0 0 24 24"><path d="M5 3h14v18l-3.5-2-3.5 2-3.5-2L5 21z"/><path d="M9 8h6M9 12h6"/></symbol>
    <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.8 2.8L16 9.5"/></symbol>
    <symbol id="i-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.7a3.5 3.5 0 0 1 0 6.6M18 14.3c2.2.7 3.5 2.6 3.5 5.7"/></symbol>
    <symbol id="i-chart" viewBox="0 0 24 24"><path d="M4 20V4M4 20h16"/><path d="M8 16v-4M12 16V8M16 16v-6"/></symbol>
    <symbol id="i-history" viewBox="0 0 24 24"><path d="M3.5 12a8.5 8.5 0 1 0 2.5-6"/><path d="M3.5 4v4.5H8"/><path d="M12 8v4.5l3 1.5"/></symbol>
    <symbol id="i-wallet" viewBox="0 0 24 24"><path d="M4 7.5A2.5 2.5 0 0 1 6.5 5H19v14H6.5A2.5 2.5 0 0 1 4 16.5z"/><path d="M19 9h-4a2 2 0 0 0 0 4h4"/></symbol>
    <symbol id="i-eye" viewBox="0 0 24 24"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></symbol>
    <symbol id="i-eye-off" viewBox="0 0 24 24"><path d="M3 3l18 18"/><path d="M10.6 5.1A9.7 9.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></symbol>
    <symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
    <symbol id="i-menu" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></symbol>
    <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
    <symbol id="i-alert" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16v.01"/></symbol>
    <symbol id="i-shield" viewBox="0 0 24 24"><path d="M12 3 4.5 6v5.5c0 4.5 3.1 8 7.5 9.5 4.4-1.5 7.5-5 7.5-9.5V6z"/><path d="m9 12 2.2 2.2L15.5 10"/></symbol>
    <symbol id="i-clip" viewBox="0 0 24 24"><path d="m20 11.5-8 8a5 5 0 0 1-7-7l8.5-8.5a3.3 3.3 0 0 1 4.7 4.7L9.5 17.2a1.7 1.7 0 0 1-2.4-2.4L15 7"/></symbol>
</svg>

<a class="skip-link" href="#accueil">Aller au contenu</a>

<?php if ($messages_flash): ?>
<div class="toasts" role="status" aria-live="polite">
    <?php foreach ($messages_flash as $m): ?>
        <div class="toast toast-<?= e($m['type']) ?>">
            <?= ico($m['type'] === 'success' ? 'check' : 'alert') ?>
            <span><?= e($m['texte']) ?></span>
            <button type="button" aria-label="Fermer le message"><?= ico('x') ?></button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ===================== HEADER ===================== -->
<header class="site-header" id="site-header">
    <div class="container header-inner">
        <a class="brand" href="#accueil" aria-label="Frais de Déplacement – Accueil">
            <span class="brand-mark"><?= ico('plane') ?></span>
            <span>Frais de Déplacement</span>
        </a>

        <nav class="main-nav" id="main-nav" aria-label="Navigation principale">
            <ul class="nav-list">
                <li><a class="nav-link is-active" href="#accueil">Accueil</a></li>
                <li><a class="nav-link" href="#fonctionnalites">Fonctionnalités</a></li>
                <li><a class="nav-link" href="#comment-ca-marche">Comment ça marche ?</a></li>
                <li><a class="nav-link" href="#a-propos">À propos</a></li>
                <li class="nav-cta-mobile"><button type="button" class="btn btn-outline" data-open-login>Se connecter</button></li>
            </ul>
        </nav>

        <div class="header-cta">
            <button type="button" class="btn btn-outline btn-sm" data-open-login>Se connecter</button>
        </div>
        <button type="button" class="nav-toggle" id="nav-toggle" aria-expanded="false" aria-controls="main-nav" aria-label="Ouvrir le menu">
            <?= ico('menu', 'icon-open') ?><?= ico('x', 'icon-close') ?>
        </button>
    </div>
</header>

<main>
<!-- ===================== HERO ===================== -->
<section class="hero" id="accueil">
    <div class="container hero-grid">
        <div class="reveal">
            <h1>Gérez vos déplacements professionnels <span>en toute simplicité</span></h1>
            <p class="hero-lead">Missions, frais et justificatifs au même endroit : l'employé déclare, le manager valide, et chacun suit l'avancement des remboursements en temps réel.</p>
            <div class="hero-actions">
                <a class="btn btn-primary" href="#fonctionnalites">Découvrir la plateforme <?= ico('arrow') ?></a>
                <a class="btn btn-outline" href="#a-propos">En savoir plus</a>
            </div>
            <ul class="hero-points">
                <li><?= ico('check') ?> Validation en ligne</li>
                <li><?= ico('check') ?> Justificatifs joints</li>
                <li><?= ico('check') ?> Accès selon le rôle</li>
            </ul>
        </div>

        <div class="mock reveal" style="--d:.12s" aria-hidden="true">
            <div class="mock-window">
                <div class="mock-bar"><i></i><i></i><i></i><b>Mes frais · aperçu illustratif</b></div>
                <div class="mock-body">
                    <div class="mock-stats">
                        <div class="mock-stat"><small>En attente</small><strong>2 450 DH</strong></div>
                        <div class="mock-stat"><small>Validés</small><strong>3 120 DH</strong></div>
                        <div class="mock-stat"><small>Remboursés</small><strong>1 850 DH</strong></div>
                    </div>
                    <div class="mock-bars"><i style="height:35%"></i><i style="height:55%"></i><i style="height:40%"></i><i style="height:80%"></i><i style="height:50%"></i><i style="height:95%"></i><i style="height:65%"></i></div>
                    <div class="mock-list">
                        <div class="mock-row"><span class="mock-ico"><?= ico('plane') ?></span><div><b>Billet d'avion</b><small>Mission Paris</small></div><span class="mock-amount">1 850 DH</span><span class="badge badge-paid">Remboursé</span></div>
                        <div class="mock-row"><span class="mock-ico"><?= ico('receipt') ?></span><div><b>Hôtel (2 nuits)</b><small>Mission Marrakech</small></div><span class="mock-amount">1 200 DH</span><span class="badge badge-ok">Validé</span></div>
                        <div class="mock-row"><span class="mock-ico"><?= ico('clip') ?></span><div><b>Repas client</b><small>Mission Tanger</small></div><span class="mock-amount">450 DH</span><span class="badge badge-wait">En attente</span></div>
                    </div>
                </div>
            </div>
            <div class="mock-float"><span class="ok"><?= ico('check') ?></span><div><b>Frais validé</b><small>Décision du manager</small></div></div>
        </div>
    </div>
</section>

<!-- ===================== FONCTIONNALITÉS ===================== -->
<section class="section" id="fonctionnalites">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Fonctionnalités</span>
            <h2>Tout ce qu'il faut pour gérer vos frais de déplacement</h2>
            <p>Une plateforme pensée pour les trois profils de l'entreprise : employés, managers et administrateurs.</p>
        </div>
        <div class="cards">
            <?php foreach ($fonctionnalites as $i => $f): ?>
                <article class="card reveal" style="--d:<?= ($i % 4) * 0.07 ?>s">
                    <div class="card-icon"><?= ico($f[0]) ?></div>
                    <h3><?= e($f[1]) ?></h3>
                    <p><?= e($f[2]) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- ===================== COMMENT ÇA MARCHE ===================== -->
<section class="section section-alt" id="comment-ca-marche">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Comment ça marche ?</span>
            <h2>Du déplacement au remboursement en 4 étapes</h2>
            <p>Un circuit simple, identique pour toute l'entreprise.</p>
        </div>
        <ol class="steps" style="list-style:none;margin:0;padding:0">
            <?php foreach ($etapes as $i => $s): ?>
                <li class="step reveal" style="--d:<?= $i * 0.08 ?>s">
                    <span class="step-num"><?= $i + 1 ?></span>
                    <h3><?= e($s[0]) ?></h3>
                    <p><?= e($s[1]) ?></p>
                    <span class="badge badge-paid tag"><?= e($s[2]) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<!-- ===================== AVANTAGES ===================== -->
<section class="section" id="avantages">
    <div class="container benefits-grid">
        <div class="benefits-intro reveal">
            <span class="eyebrow">Avantages</span>
            <h2>Moins d'administratif, plus de visibilité</h2>
            <p>La plateforme remplace les échanges par e-mail et les tableurs par un circuit clair, tracé de bout en bout.</p>
            <button type="button" class="btn btn-primary" data-open-login>Accéder à la plateforme <?= ico('arrow') ?></button>
        </div>
        <ul class="benefit-list">
            <?php foreach ($avantages as $i => $a): ?>
                <li class="benefit reveal" style="--d:<?= $i * 0.06 ?>s">
                    <span class="benefit-check"><?= ico('check') ?></span>
                    <div><h3><?= e($a[0]) ?></h3><p><?= e($a[1]) ?></p></div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<!-- ===================== À PROPOS ===================== -->
<section class="section section-alt about" id="a-propos">
    <div class="container about-grid">
        <div class="reveal">
            <span class="eyebrow">À propos</span>
            <h2>Une application pour structurer la gestion des frais</h2>
            <p>« Frais de Déplacement » est une application web qui accompagne le parcours complet d'un déplacement professionnel : de la mission au remboursement, en passant par la déclaration des dépenses et leur validation.</p>
            <p>Elle apporte aux entreprises un suivi fiable et des règles d'accès adaptées : chacun ne voit et ne fait que ce que son rôle lui permet.</p>
        </div>
        <div class="roles">
            <div class="role reveal"><span class="card-icon"><?= ico('plane') ?></span><div><h3>Employé</h3><p>Crée ses missions, déclare ses frais et suit leur traitement.</p></div></div>
            <div class="role reveal" style="--d:.07s"><span class="card-icon"><?= ico('check') ?></span><div><h3>Manager</h3><p>Valide ou refuse les frais de son équipe et indique les remboursements.</p></div></div>
            <div class="role reveal" style="--d:.14s"><span class="card-icon"><?= ico('shield') ?></span><div><h3>Administrateur</h3><p>Gère les utilisateurs, les catégories et consulte les rapports.</p></div></div>
        </div>
    </div>
</section>

<!-- ===================== APPEL À L'ACTION ===================== -->
<section class="section cta" id="demarrer" style="padding-bottom:96px">
    <div class="container">
        <div class="cta-box reveal">
            <h2>Prêt à simplifier la gestion de vos déplacements ?</h2>
            <p>Connectez-vous pour déclarer vos frais, traiter les demandes de votre équipe ou piloter l'activité.</p>
            <button type="button" class="btn btn-light" data-open-login>Accéder à la plateforme <?= ico('arrow') ?></button>
        </div>
    </div>
</section>
</main>

<!-- ===================== FOOTER ===================== -->
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <a class="brand" href="#accueil"><span class="brand-mark"><?= ico('plane') ?></span><span>Frais de Déplacement</span></a>
                <p>Gestion des missions, des frais professionnels et de leur validation, avec un suivi clair pour chaque rôle.</p>
            </div>
            <div>
                <h3>Navigation</h3>
                <ul class="footer-links">
                    <li><a href="#accueil">Accueil</a></li>
                    <li><a href="#fonctionnalites">Fonctionnalités</a></li>
                    <li><a href="#comment-ca-marche">Comment ça marche ?</a></li>
                    <li><a href="#a-propos">À propos</a></li>
                </ul>
            </div>
            <div>
                <h3>Accès</h3>
                <ul class="footer-links">
                    <li><button type="button" class="link-btn" data-open-login>Se connecter</button></li>
                    <li><a href="<?= e(url('auth/register.php')) ?>">Créer un compte</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> Frais de Déplacement. Tous droits réservés.</span>
            <span>Projet de développement web</span>
        </div>
    </div>
</footer>

<!-- ===================== MODALE DE CONNEXION ===================== -->
<div class="modal" id="login-modal" role="dialog" aria-modal="true" aria-labelledby="login-title" aria-hidden="true"<?= $ouvrir_modale ? ' data-autoopen' : '' ?>>
    <div class="modal-backdrop"></div>
    <div class="modal-dialog">
        <button type="button" class="modal-close" data-close-login aria-label="Fermer la fenêtre de connexion"><?= ico('x') ?></button>
        <div class="modal-head">
            <span class="brand-mark"><?= ico('shield') ?></span>
            <h2 id="login-title">Connexion</h2>
            <p>Accédez à vos notes de frais</p>
        </div>

        <?php foreach ($erreurs_login as $erreur): ?>
            <div class="alert" role="alert"><?= ico('alert') ?><span><?= e($erreur) ?></span></div>
        <?php endforeach; ?>

        <?php // Vrai formulaire : traité par auth/login.php (password_verify, session, CSRF, redirection par rôle) ?>
        <form id="login-form" method="post" action="<?= e(url('auth/login.php')) ?>" novalidate>
            <?= csrf_champ() ?>
            <div class="field">
                <label for="login-email">Adresse email</label>
                <input class="input<?= $erreurs_login ? ' has-error' : '' ?>" type="email" id="login-email" name="email"
                       value="<?= e($email_precedent) ?>" placeholder="vous@entreprise.com" autocomplete="username" maxlength="150" required>
                <p class="field-error">Veuillez saisir une adresse email valide.</p>
            </div>
            <div class="field">
                <label for="login-password">Mot de passe</label>
                <div class="input-wrap">
                    <input class="input<?= $erreurs_login ? ' has-error' : '' ?>" type="password" id="login-password" name="mot_de_passe"
                           placeholder="Votre mot de passe" autocomplete="current-password" required>
                    <button type="button" class="toggle-pw" id="toggle-pw" aria-label="Afficher le mot de passe" aria-pressed="false">
                        <?= ico('eye', 'icon-on') ?><?= ico('eye-off', 'icon-off') ?>
                    </button>
                </div>
                <p class="field-error">Veuillez saisir votre mot de passe.</p>
            </div>
            <button type="submit" class="btn btn-primary btn-block"><span>Se connecter</span></button>
        </form>
        <p class="modal-foot">Pas encore de compte ? <a href="<?= e(url('auth/register.php')) ?>">S'inscrire</a></p>
    </div>
</div>

<script src="<?= e(url('assets/js/landing.js')) ?>"></script>
</body>
</html>

<?php
/**
 * employe/notifications.php
 * Liste des notifications de l'employé (décisions de son manager).
 *  - ?ouvrir=ID : marque la notification comme lue puis ouvre le frais concerné
 *  - POST action=tout_lire : marque toutes les notifications comme lues
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/fonctions_notifications.php';

$utilisateur = exiger_role(['employe']);
$id_employe  = (int) $utilisateur['id'];

// --- Tout marquer comme lu ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'tout_lire') {
    verifier_csrf();
    marquer_toutes_lues($pdo, $id_employe);
    definir_message('success', 'Toutes les notifications ont été marquées comme lues.');
    rediriger('employe/notifications.php');
}

// --- Ouverture d'une notification : lue + redirection vers le frais ---
if (isset($_GET['ouvrir'])) {
    $id_frais = marquer_notification_lue($pdo, (int) $_GET['ouvrir'], $id_employe);
    if ($id_frais === null) {
        definir_message('danger', 'Notification introuvable.');
        rediriger('employe/notifications.php');
    }
    // Le frais a pu être supprimé entre-temps (id_frais = 0 / NULL)
    rediriger($id_frais > 0 ? 'employe/frais_detail.php?id=' . $id_frais : 'employe/notifications.php');
}

$notifications = liste_notifications($pdo, $id_employe);
$nb_non_lues   = compter_notifications_non_lues($pdo, $id_employe);

$titre_page = 'Notifications';
require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="titre-page mb-0">Notifications</h1>
    <?php if ($nb_non_lues > 0): ?>
        <form method="post" class="m-0">
            <?= csrf_champ() ?>
            <input type="hidden" name="action" value="tout_lire">
            <button type="submit" class="btn btn-outline-primary">Tout marquer comme lu (<?= $nb_non_lues ?>)</button>
        </form>
    <?php endif; ?>
</div>

<div class="card shadow-sm">
    <div class="list-group list-group-flush">
        <?php if (empty($notifications)): ?>
            <div class="list-group-item text-center text-muted py-5">
                <i class="bi bi-bell-slash fs-3 d-block mb-2"></i>
                Aucune notification. Vous serez prévenu dès que votre manager traitera une demande.
            </div>
        <?php endif; ?>
        <?php foreach ($notifications as $n): $st = style_notification($n['type']); ?>
            <a class="list-group-item list-group-item-action notif-ligne <?= $n['lue'] ? '' : 'non-lue' ?>"
               href="<?= e(url('employe/notifications.php?ouvrir=' . (int) $n['id'])) ?>">
                <span class="notif-ico text-bg-<?= e($st['classe']) ?>"><i class="bi <?= e($st['icone']) ?>"></i></span>
                <span class="notif-corps">
                    <span class="notif-texte"><?= e($n['message']) ?></span>
                    <span class="notif-temps"><?= e(formater_date_heure($n['date_creation'])) ?> · <?= e(temps_ecoule($n['date_creation'])) ?></span>
                </span>
                <?php if (!$n['lue']): ?><span class="badge text-bg-primary ms-auto">Nouveau</span><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

<?php
/**
 * includes/fonctions_notifications.php
 * Notifications envoyées à l'employé quand son manager traite une demande
 * (validée, refusée, remboursée ou remise en attente).
 */

require_once __DIR__ . '/fonctions.php';

/**
 * Crée la table "notifications" si elle n'existe pas encore.
 * Évite une erreur SQL si la migration n'a pas été importée.
 * (CREATE TABLE valide implicitement une transaction MySQL : à appeler
 * AVANT beginTransaction().)
 */
function assurer_table_notifications(PDO $pdo): void
{
    static $fait = false;
    if ($fait || !empty($_SESSION['table_notifications_ok'])) {
        return;
    }
    $fait = true;
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS notifications (
            id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
            id_utilisateur INT UNSIGNED NOT NULL,
            id_frais       INT UNSIGNED NULL,
            type           ENUM(\'en_attente\', \'valide\', \'refuse\', \'rembourse\') NOT NULL,
            message        VARCHAR(1000) NOT NULL,
            lue            TINYINT(1) NOT NULL DEFAULT 0,
            date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_notifications_user (id_utilisateur, lue, date_creation),
            CONSTRAINT fk_notifications_utilisateur FOREIGN KEY (id_utilisateur)
                REFERENCES utilisateurs (id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_notifications_frais FOREIGN KEY (id_frais)
                REFERENCES frais (id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB'
    );
    $_SESSION['table_notifications_ok'] = true;
}

/**
 * Construit le texte de la notification à partir de la décision du manager.
 */
function message_decision(array $frais, string $statut, string $nom_manager, ?string $commentaire): string
{
    $objet = '« ' . $frais['description'] . ' » (' . formater_montant($frais['montant']) . ')';

    switch ($statut) {
        case 'valide':
            $texte = "Votre frais $objet a été validé par $nom_manager.";
            break;
        case 'refuse':
            $texte = "Votre frais $objet a été refusé par $nom_manager.";
            break;
        case 'rembourse':
            $texte = "Votre frais $objet a été remboursé (décision de $nom_manager).";
            break;
        default:
            $texte = "Votre frais $objet a été remis en attente par $nom_manager.";
    }
    if ($commentaire !== null && $commentaire !== '') {
        $texte .= ' Commentaire : ' . $commentaire;
    }
    return mb_substr($texte, 0, 1000);
}

/**
 * Enregistre une notification pour un utilisateur.
 */
function creer_notification(PDO $pdo, int $id_destinataire, ?int $id_frais, string $type, string $message): void
{
    assurer_table_notifications($pdo);
    $requete = $pdo->prepare(
        'INSERT INTO notifications (id_utilisateur, id_frais, type, message)
         VALUES (:utilisateur, :frais, :type, :message)'
    );
    $requete->execute([
        ':utilisateur' => $id_destinataire,
        ':frais'       => $id_frais,
        ':type'        => $type,
        ':message'     => $message,
    ]);
}

/**
 * Nombre de notifications non lues d'un utilisateur.
 */
function compter_notifications_non_lues(PDO $pdo, int $id_utilisateur): int
{
    assurer_table_notifications($pdo);
    $requete = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE id_utilisateur = :id AND lue = 0');
    $requete->execute([':id' => $id_utilisateur]);
    return (int) $requete->fetchColumn();
}

/**
 * Dernières notifications d'un utilisateur (les plus récentes d'abord).
 * $limite = 0 : toutes.
 */
function liste_notifications(PDO $pdo, int $id_utilisateur, int $limite = 0): array
{
    assurer_table_notifications($pdo);
    $sql = 'SELECT id, id_frais, type, message, lue, date_creation
            FROM notifications WHERE id_utilisateur = :id
            ORDER BY date_creation DESC, id DESC';
    if ($limite > 0) {
        $sql .= ' LIMIT ' . $limite;   // entier forcé : aucun risque d'injection
    }
    $requete = $pdo->prepare($sql);
    $requete->execute([':id' => $id_utilisateur]);
    return $requete->fetchAll();
}

/**
 * Marque une notification comme lue (seulement si elle appartient à l'utilisateur).
 * Retourne l'id du frais concerné, ou null si la notification est introuvable.
 */
function marquer_notification_lue(PDO $pdo, int $id_notification, int $id_utilisateur): ?int
{
    assurer_table_notifications($pdo);
    $requete = $pdo->prepare('SELECT id_frais FROM notifications WHERE id = :id AND id_utilisateur = :user');
    $requete->execute([':id' => $id_notification, ':user' => $id_utilisateur]);
    $ligne = $requete->fetch();
    if ($ligne === false) {
        return null;
    }
    $maj = $pdo->prepare('UPDATE notifications SET lue = 1 WHERE id = :id AND id_utilisateur = :user');
    $maj->execute([':id' => $id_notification, ':user' => $id_utilisateur]);
    return (int) ($ligne['id_frais'] ?? 0);
}

/**
 * Marque toutes les notifications de l'utilisateur comme lues.
 */
function marquer_toutes_lues(PDO $pdo, int $id_utilisateur): void
{
    assurer_table_notifications($pdo);
    $requete = $pdo->prepare('UPDATE notifications SET lue = 1 WHERE id_utilisateur = :id AND lue = 0');
    $requete->execute([':id' => $id_utilisateur]);
}

/**
 * Icône et couleur (classe Bootstrap) d'un type de notification, d'après STATUTS.
 */
function style_notification(string $type): array
{
    $info = STATUTS[$type] ?? ['classe' => 'secondary', 'icone' => 'bi-bell-fill'];
    return ['classe' => $info['classe'], 'icone' => $info['icone']];
}

/**
 * Durée écoulée depuis une date : "à l'instant", "il y a 5 min", "il y a 2 h", "il y a 3 j".
 */
function temps_ecoule(string $date): string
{
    $secondes = max(0, time() - strtotime($date));
    if ($secondes < 60)    return 'à l\'instant';
    if ($secondes < 3600)  return 'il y a ' . floor($secondes / 60) . ' min';
    if ($secondes < 86400) return 'il y a ' . floor($secondes / 3600) . ' h';
    if ($secondes < 7 * 86400) return 'il y a ' . floor($secondes / 86400) . ' j';
    return 'le ' . formater_date($date);
}

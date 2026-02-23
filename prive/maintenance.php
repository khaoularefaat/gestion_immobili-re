<?php
session_start();
include '../backend/db.php';

// Only allow logged-in users with one of the roles
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], [ 'admin', 'maintenance'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'];

function setNotification($message, $type = 'success') {
    $_SESSION['notification'] = [
        'message' => $message,
        'type' => $type
    ];
}

if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM maintenance WHERE id=?");
    $stmt->execute([$_GET['delete']]);
    
    setNotification('Maintenance supprimée avec succès', 'success');
    header("Location: maintenance.php");
    exit;
}

$editMaintenance = null;
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM maintenance WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editMaintenance = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $logement_id  = $_POST['logement_id'];
    $societe_id   = !empty($_POST['societe_id']) ? $_POST['societe_id'] : null;
    $type         = $_POST['type'];
    $statut       = $_POST['statut'];
    $objet        = $_POST['objet'];
    $description  = $_POST['description'];
    $date_prevue  = $_POST['date_prevue'];
    $cout         = $_POST['cout'];

    if (!empty($_POST['id'])) {
        $sql = "UPDATE maintenance SET
                logement_id=?, societe_id=?, type=?, objet=?,
                description=?, date_prevue=?, statut=?, cout=?
                WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $logement_id,
            $societe_id,
            $type,
            $objet,
            $description,
            $date_prevue,
            $statut,
            $cout,
            $_POST['id']
        ]);
        setNotification('Maintenance mise à jour avec succès', 'success');
    } else {
        $sql = "INSERT INTO maintenance 
                (logement_id, societe_id, type, objet, description, date_prevue, statut, cout)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $logement_id,
            $societe_id,
            $type,
            $objet,
            $description,
            $date_prevue,
            $statut,
            $cout
        ]);
        setNotification('Maintenance créée avec succès', 'success');
    }

    header("Location: maintenance.php");
    exit;
}

$logements = $conn->query("SELECT id, nom FROM logement")->fetchAll(PDO::FETCH_ASSOC);
$societes  = $conn->query("SELECT id, nom_societe FROM societe")->fetchAll(PDO::FETCH_ASSOC);

$maintenances = $conn->query("
    SELECT m.*, l.nom AS logement_nom, s.nom_societe
    FROM maintenance m
    JOIN logement l ON m.logement_id = l.id
    LEFT JOIN societe s ON m.societe_id = s.id
    ORDER BY m.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Maintenance</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="style2.css">
</head>

<body>

<div class="notification-container" id="notificationContainer"></div>

<div class="confirm-modal" id="confirmModal">
    <div class="confirm-content">
        <div class="confirm-header">
            <div class="confirm-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h3 class="confirm-title">Confirmation</h3>
        </div>
        <p class="confirm-message" id="confirmMessage"></p>
        <div class="confirm-buttons">
            <button class="confirm-btn confirm-btn-cancel" onclick="closeConfirmModal()">
                <i class="fas fa-times"></i> Annuler
            </button>
            <button class="confirm-btn confirm-btn-confirm" id="confirmBtn">
                <i class="fas fa-check"></i> Confirmer
            </button>
        </div>
    </div>
</div>

<?php
if (isset($_SESSION['notification'])) {
    $notif = $_SESSION['notification'];
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            showNotification('" . addslashes($notif['message']) . "', '" . $notif['type'] . "');
        });
    </script>";
    unset($_SESSION['notification']);
}
?>

<header>
    <div class="header-top">

        <div class="logo-section">
            <div class="logo-icon">
                <i class="fas fa-briefcase"></i>
            </div>
            <div class="logo-text">
                <h1>Gestion Maintenance</h1>
                <p>Système de gestion des demandes</p>
            </div>
        </div>

       <div class="header-choice">
        <div class="custom-select">
            <div class="select-selected">Maintenance</div>
                <div class="select-items select-hide">
                    <div data-value="societe.php">Société</div>
                </div>
            </div>
        </div>

        <div class="header-buttons">
           
            <a href="accueil.php" style="text-decoration: none;">
            <button class="btn-dashboard">
                <i class="fas fa-chart-line"></i>
                Dashboard
            </button>
            </a>
            <a href="logout.php" style="text-decoration: none;">
            <button class="btn-logout">
                <i class="fas fa-sign-out-alt"></i>
                Déconnecter
            </button>
            </a>
        </div>

    </div>
</header>

<div class="container">
    <div class="form-card">
        <h2>
            <i class="fas fa-plus-circle"></i>
            <?= $editMaintenance ? "Modifier Maintenance" : "Nouvelle Demande de Maintenance" ?>
        </h2>
        <form method="POST" id="maintenanceForm">
            <input type="hidden" name="id" value="<?= $editMaintenance['id'] ?? '' ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label><i class="fas fa-home"></i>Logement ID *</label>
                    <select name="logement_id" required>
                        <option value="">-- Choisir un logement --</option>
                        <?php foreach ($logements as $logement): ?>
                            <option value="<?= $logement['id']; ?>" <?= ($editMaintenance['logement_id'] ?? '') == $logement['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($logement['id']); ?> - <?= htmlspecialchars($logement['nom']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-building"></i>Société ID</label>
                    <select name="societe_id">
                        <option value="">-- Choisir un Société --</option>
                        <?php foreach ($societes as $societe): ?>
                            <option value="<?= $societe['id']; ?>" <?= ($editMaintenance['societe_id'] ?? '') == $societe['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($societe['id']); ?> - <?= htmlspecialchars($societe['nom_societe']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-tag"></i>Type *</label>
                    <select name="type" required>
                        <option value="">Sélectionner...</option>
                        <option value="menage" <?= ($editMaintenance['type'] ?? '') === 'menage' ? 'selected' : '' ?>>Ménage</option>
                        <option value="probleme_technique" <?= ($editMaintenance['type'] ?? '') === 'probleme_technique' ? 'selected' : '' ?>>Problème Technique</option>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i>Statut *</label>
                    <select name="statut" required>
                        <option value="en_attente" <?= ($editMaintenance['statut'] ?? '') === 'en_attente' ? 'selected' : '' ?>>En Attente</option>
                        <option value="en_cours" <?= ($editMaintenance['statut'] ?? '') === 'en_cours' ? 'selected' : '' ?>>En Cours</option>
                        <option value="terminee" <?= ($editMaintenance['statut'] ?? '') === 'terminee' ? 'selected' : '' ?>>Terminée</option>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-tags"></i>Coût </label>
                    <input type="number" step="0.01" name="cout" value="<?= $editMaintenance['cout'] ?? '' ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-box"></i>Objet *</label>
                    <input type="text" name="objet" maxlength="255" value="<?= $editMaintenance['objet'] ?? '' ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i>Date Prévue *</label>
                    <input type="date" name="date_prevue" value="<?= $editMaintenance['date_prevue'] ?? '' ?>" required>
                </div>

                <div class="form-group form-group-full">
                    <label><i class="fas fa-align-left"></i>Description *</label>
                    <textarea name="description" required><?= $editMaintenance['description'] ?? '' ?></textarea>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-save"></i>
                <?= $editMaintenance ? 'Mettre à jour' : 'Enregistrer la Maintenance' ?>
            </button>
        </form>
    </div>

    <div class="table-card">
        <h2>
            <i class="fas fa-clipboard-list"></i>
            Liste des Maintenances
        </h2>
        <table>
            <thead>
                <tr>
                    <th><i class="fas fa-hashtag"></i>ID</th>
                    <th><i class="fas fa-home"></i>Logement</th>
                    <th><i class="fas fa-tag"></i>Type</th>
                    <th><i class="fas fa-box"></i>Objet</th>
                    <th><i class="fas fa-calendar"></i>Date Demande</th>
                    <th><i class="fas fa-calendar-check"></i>Date Prévue</th>
                    <th><i class="fas fa-info-circle"></i>Statut</th>
                    <th><i class="fas fa-wrench"></i>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($maintenances)): ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 20px; color: #666;">
                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                        Aucune maintenance enregistrée
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($maintenances as $m): ?>
                    <tr>
                        <td><strong><?= $m['id']; ?></strong></td>
                        <td><?= htmlspecialchars($m['logement_nom']); ?></td>
                        <td>
                            <?php if ($m['type'] == "menage"): ?>
                                <span class="type-badge">
                                    <i class="fas fa-broom"></i> Ménage
                                </span>
                            <?php else: ?>
                                <span class="type-badge">
                                    <i class="fas fa-wrench"></i> Technique
                                </span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($m['objet']); ?></td>
                        <td><?= $m['date_demande']; ?></td>
                        <td><?= $m['date_prevue']; ?></td>
                        <td>
                            <?php if ($m['statut'] === 'en_attente'): ?>
                                <span class="status status-en_attente">
                                    <i class="fas fa-clock"></i> En Attente
                                </span>
                            <?php elseif ($m['statut'] === 'terminee'): ?>
                                <span class="status status-terminee">
                                    <i class="fas fa-check-circle"></i> Terminée
                                </span>
                            <?php else: ?>
                                <span class="status status-en_cours">
                                    <i class="fas fa-spinner"></i> En Cours
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="maintenance.php?edit=<?= $m['id']; ?>" class="btn-icon btn-edit" title="Modifier">
                                    <i class="fas fa-pen"></i>
                                </a>
                                <a href="#" class="btn-icon btn-delete"
                                    onclick="confirmDelete(event, 'maintenance.php?delete=<?= $m['id']; ?>', 'Voulez-vous vraiment supprimer cette maintenance ?')" title="Supprimer">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </div>
                        </td>
                    </tr>    
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="script.js"></script>

</body>
</html>
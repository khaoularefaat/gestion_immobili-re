<?php
session_start();
include '../backend/db.php';

// Only allow logged-in users with one of the roles
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'commercial', 'maintenance'])) {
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
    $stmt = $conn->prepare("DELETE FROM societe WHERE id=?");
    $stmt->execute([$_GET['delete']]);
    
    setNotification('Société supprimée avec succès', 'success');
    header("Location: societe.php");
    exit;
}

$editSociete = null;
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM societe WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editSociete = $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom_societe = $_POST['nom_societe'];
    $telephone = $_POST['telephone'];
    $email = $_POST['email'];
    $adresse = $_POST['adresse'];
    $rc = $_POST['rc'];
    $ice = $_POST['ice'];
    $if_fiscal = $_POST['if_fiscal'];
    $tp = $_POST['tp'];
    $cnss = $_POST['cnss'];
    
    if (!empty($_POST['id'])) {
        $sql = "UPDATE societe SET
                nom_societe=?, telephone=?, email=?, adresse=?, rc=?,
                ice=?, if_fiscal=?, tp=?, cnss=?
                WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $nom_societe, $telephone, $email, $adresse, $rc,
            $ice, $if_fiscal, $tp, $cnss,
            $_POST['id']
        ]);
        setNotification('Société mise à jour avec succès', 'success');
    } else {
        $sql = "INSERT INTO societe 
                (nom_societe, telephone, email, adresse, rc, ice, if_fiscal, tp, cnss)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $nom_societe, $telephone, $email, $adresse, $rc,
            $ice, $if_fiscal, $tp, $cnss
        ]);
        setNotification('Société créée avec succès', 'success');
    }
    
    header("Location: societe.php");
    exit;
}

$societes = $conn->query("
    SELECT s.*, COALESCE(SUM(m.cout), 0) AS total_cout
    FROM societe s
    LEFT JOIN maintenance m ON s.id = m.societe_id
    GROUP BY s.id
    ORDER BY s.id DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Sociétés</title>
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
                <h1>Gestion Sociétés</h1>
                <p>Système de gestion des entreprises</p>
            </div>
        </div>

       <div class="header-choice">
        <div class="custom-select">
            <div class="select-selected">Société</div>
                <div class="select-items select-hide">
                    <div data-value="maintenance.php">Maintenance</div>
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
            <?= $editSociete ? "Modifier Société" : "Nouvelle Société" ?>
        </h2>
        <form method="POST" id="societeForm">
            <input type="hidden" name="id" value="<?= $editSociete['id'] ?? '' ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label><i class="fas fa-briefcase"></i> Nom de la Société *</label>
                    <input type="text" name="nom_societe" value="<?= htmlspecialchars($editSociete['nom_societe'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                <label><i class="fas fa-phone"></i> Téléphone</label>
                <input 
                    type="tel"
                    name="telephone"
                    value="<?= htmlspecialchars($editSociete['telephone'] ?? '') ?>"
                    pattern="0[0-9]{9}"
                    maxlength="10"
                    placeholder="06XX XXX XXX"
                    required
                    title="Le numéro doit commencer par 0 et contenir exactement 10 chiffres">
                </div>


                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($editSociete['email'] ?? '') ?>"placeholder="email@exemple.com" required>
                </div>

                <div class="form-group form-group-full">
                    <label><i class="fas fa-map-marker-alt"></i> Adresse</label>
                    <input type="text" name="adresse" value="<?= htmlspecialchars($editSociete['adresse'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-file-alt"></i> RC</label>
                    <input type="text" name="rc" value="<?= htmlspecialchars($editSociete['rc'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-building"></i> ICE</label>
                    <input type="text" name="ice" value="<?= htmlspecialchars($editSociete['ice'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-receipt"></i> Identifiant Fiscal</label>
                    <input type="text" name="if_fiscal" value="<?= htmlspecialchars($editSociete['if_fiscal'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-percent"></i> TP (patente)</label>
                    <input type="text" name="tp" value="<?= htmlspecialchars($editSociete['tp'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-id-card"></i> CNSS</label>
                    <input type="text" name="cnss" value="<?= htmlspecialchars($editSociete['cnss'] ?? '') ?>" required>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-save"></i>
                <?= $editSociete ? 'Mettre à jour' : 'Enregistrer la Société' ?>
            </button>
        </form>
    </div>

    <div class="table-card">
        <h2>
            <i class="fas fa-clipboard-list"></i>
            Liste des Sociétés
        </h2>
        <table>
            <thead>
                <tr>
                    <th><i class="fas fa-hashtag"></i> ID</th>
                    <th><i class="fas fa-briefcase"></i> Nom Société</th>
                    <th><i class="fas fa-phone"></i> Téléphone</th>
                    <th><i class="fas fa-envelope"></i> Email</th>
                    <th><i class="fas fa-building"></i> ICE</th>
                    <th><i class="fas fa-file-alt"></i> RC</th>
                    <th><i class="fas fa-calculator"></i> chiffre total</th>
                    <th><i class="fas fa-wrench"></i> Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($societes)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 20px; color: #666;">
                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 10px; display: block;"></i>
                        Aucune société enregistrée
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($societes as $s): ?>
                    <tr>
                        <td><strong><?= $s['id']; ?></strong></td>
                        <td><?= htmlspecialchars($s['nom_societe']); ?></td>
                        <td><?= htmlspecialchars($s['telephone'] ?: '-'); ?></td>
                        <td><?= htmlspecialchars($s['email'] ?: '-'); ?></td>
                        <td><?= htmlspecialchars($s['ice'] ?: '-'); ?></td>
                        <td><?= htmlspecialchars($s['rc'] ?: '-'); ?></td>
                        <td><?= htmlspecialchars(number_format($s['total_cout'], 2, ',', ' ')); ?> DH</td>

                        <td>
                            <div class="actions">
                                <a href="societe.php?edit=<?= $s['id']; ?>" class="btn-icon btn-edit" title="Modifier">
                                    <i class="fas fa-pen"></i>
                                </a>
                                <a href="#" class="btn-icon btn-delete"
                                    onclick="confirmDelete(event, 'societe.php?delete=<?= $s['id']; ?>', 'Voulez-vous vraiment supprimer cette société ?')" title="Supprimer">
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
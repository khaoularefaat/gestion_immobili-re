<?php
session_start();
include '../backend/db.php';

// Only allow logged-in users with one of the roles
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], [ 'admin', 'commercial'])) {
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
    $stmt = $conn->prepare("DELETE FROM photo_logement WHERE id_logement=?");
    $stmt->execute([$_GET['delete']]);
    
    $stmt = $conn->prepare("DELETE FROM logement WHERE id=?");
    $stmt->execute([$_GET['delete']]);
    
    setNotification('Logement supprimé avec succès', 'success');
    header("Location: logement.php");
    exit;
}

if (isset($_GET['delete_photo'])) {
    $stmt = $conn->prepare("SELECT photo_path FROM photo_logement WHERE id=?");
    $stmt->execute([$_GET['delete_photo']]);
    $photo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($photo && file_exists($photo['photo_path'])) {
        unlink($photo['photo_path']);
    }
    
    $stmt = $conn->prepare("DELETE FROM photo_logement WHERE id=?");
    $stmt->execute([$_GET['delete_photo']]);
    
    setNotification('Photo supprimée avec succès', 'success');
    header("Location: logement.php?edit=" . $_GET['logement_id']);
    exit;
}

$editLogement = null;
$photos = [];
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM logement WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editLogement = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $conn->prepare("SELECT * FROM photo_logement WHERE id_logement=?");
    $stmt->execute([$_GET['edit']]);
    $photos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'];
    $surface = $_POST['surface'];
    $ville = $_POST['ville'];
    $adresse = $_POST['adresse'];
    $description = $_POST['description'];
    $chambres = $_POST['chambres'];
    $salle_bain = $_POST['salle_bain'];
    $etage = $_POST['etage'];
    $salons = $_POST['salons'];
    $prix_nuit = $_POST['prix_nuit'];
    $n_adultes = $_POST['n_adultes'];
    $n_enfants = $_POST['n_enfants'];
    $equipements = isset($_POST['equipements']) ? implode(',', $_POST['equipements']) : '';
    
    if (!empty($_POST['id'])) {
        $sql = "UPDATE logement SET
                nom=?, surface=?, ville=?, adresse=?, description=?,
                chambres=?, salle_bain=?, etage=?, salons=?, prix_nuit=?,
                n_adultes=?, n_enfants=?, equipements=?
                WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $nom, $surface, $ville, $adresse, $description,
            $chambres, $salle_bain, $etage, $salons, $prix_nuit,
            $n_adultes, $n_enfants, $equipements,
            $_POST['id']
        ]);
        $logement_id = $_POST['id'];
        setNotification('Logement mis à jour avec succès', 'success');
    } else {
        $sql = "INSERT INTO logement 
                (nom, surface, ville, adresse, description, chambres, salle_bain, 
                etage, salons, prix_nuit, n_adultes, n_enfants, equipements)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $nom, $surface, $ville, $adresse, $description,
            $chambres, $salle_bain, $etage, $salons, $prix_nuit,
            $n_adultes, $n_enfants, $equipements
        ]);
        $logement_id = $conn->lastInsertId();
        setNotification('Logement créé avec succès', 'success');
    }
    
    if (isset($_FILES['photos']) && $_FILES['photos']['error'][0] !== UPLOAD_ERR_NO_FILE) {
        $upload_dir = 'uploads/logements/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        foreach ($_FILES['photos']['tmp_name'] as $key => $tmp_name) {
            if ($_FILES['photos']['error'][$key] === UPLOAD_ERR_OK) {
                $file_name = time() . '_' . $key . '_' . basename($_FILES['photos']['name'][$key]);
                $target_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($tmp_name, $target_path)) {
                    $stmt = $conn->prepare("INSERT INTO photo_logement (id_logement, photo_path) VALUES (?, ?)");
                    $stmt->execute([$logement_id, $target_path]);
                }
            }
        }
    }
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM photo_logement WHERE id_logement=?");
    $stmt->execute([$logement_id]);
    $photo_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $stmt = $conn->prepare("UPDATE logement SET is_photo=? WHERE id=?");
    $stmt->execute([$photo_count > 0 ? 1 : 0, $logement_id]);
    
    header("Location: logement.php");
    exit;
}

$logements = $conn->query("
    SELECT l.*, 
           (SELECT photo_path 
            FROM photo_logement 
            WHERE id_logement = l.id 
            LIMIT 1) AS photo_principale,
           (SELECT SUM(r.total) 
            FROM reservation r 
            WHERE r.logement_id = l.id and r.statut = 'confirmee') AS total_reservations
    FROM logement l
    ORDER BY l.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Logements</title>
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
                <i class="fas fa-building"></i>
            </div>
            <div class="logo-text">
                <h1>Gestion Logements</h1>
                <p>Système de gestion immobilière</p>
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
            <?= $editLogement ? "Modifier Logement" : "Nouveau Logement" ?>
        </h2>
        <form method="POST" enctype="multipart/form-data" id="logementForm">
            <input type="hidden" name="id" value="<?= $editLogement['id'] ?? '' ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label><i class="fas fa-home"></i>Nom du Logement *</label>
                    <input type="text" name="nom" value="<?= $editLogement['nom'] ?? '' ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-chart-area"></i>Surface (m²) *</label>
                    <input type="number" step="0.01" name="surface" value="<?= $editLogement['surface'] ?? '' ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-city"></i>Ville *</label>
                    <input type="text" name="ville" value="<?= $editLogement['ville'] ?? '' ?>" required>
                </div>

                <div class="form-group form-group-full">
                    <label><i class="fas fa-map-marker-alt"></i>Adresse *</label>
                    <input type="text" name="adresse" value="<?= $editLogement['adresse'] ?? '' ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-bed"></i>Chambres *</label>
                    <input type="number" name="chambres" value="<?= $editLogement['chambres'] ?? '' ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-bath"></i>Salles de bain *</label>
                    <input type="number" name="salle_bain" value="<?= $editLogement['salle_bain'] ?? '' ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-couch"></i>Salons *</label>
                    <input type="number" name="salons" value="<?= $editLogement['salons'] ?? '' ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-layer-group"></i>Étage</label>
                    <input type="number" name="etage" value="<?= $editLogement['etage'] ?? '' ?>">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-user-friends"></i>Nombre d'adultes</label>
                    <input type="number" name="n_adultes" value="<?= $editLogement['n_adultes'] ?? '' ?>">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-child"></i>Nombre d'enfants</label>
                    <input type="number" name="n_enfants" value="<?= $editLogement['n_enfants'] ?? '' ?>">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-moon"></i>Prix par Nuit (MAD) *</label>
                    <input type="number" step="0.01" name="prix_nuit" value="<?= $editLogement['prix_nuit'] ?? '' ?>" required>
                </div>

                <div class="form-group form-group-full">
                    <label><i class="fas fa-align-left"></i>Description</label>
                    <textarea name="description" rows="3"><?= $editLogement['description'] ?? '' ?></textarea>
                </div>

                <div class="form-group form-group-full">
                    <label><i class="fas fa-list"></i>Équipements</label>
                    <div class="equipements-grid">
                        <?php 
                        $equipements_list = ['Terrasse','Balcon','Parking','Ascenseur','Chauffage','Climatisation','Concierge','Cuisine équipée','Sécurité'];
                        $selected_equipements = isset($editLogement['equipements']) ? explode(',', $editLogement['equipements']) : [];
                        foreach ($equipements_list as $eq): ?>
                            <div class="checkbox-item">
                                <input type="checkbox" 
                                       name="equipements[]" 
                                       value="<?= $eq ?>" 
                                       id="eq_<?= str_replace(' ', '_', $eq) ?>"
                                       <?= in_array($eq, $selected_equipements) ? 'checked' : '' ?>>
                                <label for="eq_<?= str_replace(' ', '_', $eq) ?>"><?= $eq ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group form-group-full">
                    <label><i class="fas fa-images"></i>Gestion des Photos</label>
                    
                    <?php if (!empty($photos)): ?>
                        <div class="photos-section">
                            <h4><i class="fas fa-images"></i> Photos existantes (<?= count($photos) ?>)</h4>
                            <div class="photos-grid">
                                <?php foreach ($photos as $photo): ?>
                                    <div class="photo-card">
                                        <img src="<?= $photo['photo_path'] ?>" alt="Photo logement">
                                        <a href="#" 
                                           class="delete-btn" 
                                           onclick="confirmDelete(event, 'logement.php?delete_photo=<?= $photo['id'] ?>&logement_id=<?= $editLogement['id'] ?>', 'Voulez-vous vraiment supprimer cette photo ?')"
                                           title="Supprimer">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="upload-section">
                        <label for="photo-input" class="add-photo-btn">
                            <i class="fas fa-plus-circle"></i>
                            Ajouter des photos
                            <input type="file" id="photo-input" name="photos[]" multiple accept="image/*">
                        </label>
                        <div id="new-photos-container" class="new-photos-preview"></div>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-save"></i>
                <?= $editLogement ? 'Mettre à jour' : 'Enregistrer le Logement' ?>
            </button>
            <a href="logement.php" class="btn-cancel">
        <i class="fas fa-times"></i>
        Annuler
    </a>
        </form>
    </div>

    <div class="table-card">
        <h2>
            <i class="fas fa-clipboard-list"></i>
            Liste des Logements
        </h2>
        <table>
            <thead>
                <tr>
                    <th><i class="fas fa-hashtag"></i>ID</th>
                    <th><i class="fas fa-tag"></i>Nom</th>
                    <th><i class="fas fa-city"></i>Ville</th>
                    <th><i class="fas fa-arrows-alt"></i>Surface</th>
                    <th><i class="fas fa-bed"></i>Chambres</th>
                    <th><i class="fas fa-dollar-sign"></i>Prix/Nuit</th>
                    <th><i class="fas fa-calculator"></i>Chiffre Total</th>
                    <th><i class="fas fa-wrench"></i>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logements as $l): ?>
                <tr>
                    <td><strong><?= $l['id']; ?></strong></td>
                    <td><?= htmlspecialchars($l['nom']); ?></td>
                    <td><?= htmlspecialchars($l['ville']); ?></td>
                    <td><?= $l['surface']; ?> m²</td>
                    <td><?= $l['chambres']; ?></td>
                    <td><?= number_format($l['prix_nuit'], 2); ?> DH</td>
                    <td><?= $l['total_reservations'] ? number_format($l['total_reservations'], 2) . ' DH' : '-'; ?></td>
                    <td>
                        <div class="actions">
                            <a href="logement.php?edit=<?= $l['id']; ?>" class="btn-icon btn-edit" title="Modifier">
                                <i class="fas fa-pen"></i>
                            </a>
                            <a href="#" class="btn-icon btn-delete"
                                onclick="confirmDelete(event, 'logement.php?delete=<?= $l['id']; ?>', 'Voulez-vous vraiment supprimer ce logement et toutes ses photos ?')" title="Supprimer">
                                <i class="fas fa-trash-alt"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function showNotification(message, type = 'success') {
    const container = document.getElementById('notificationContainer');
    const notification = document.createElement('div');
    
    const icons = {
        success: 'fa-check-circle',
        error: 'fa-times-circle',
        warning: 'fa-exclamation-circle',
        info: 'fa-info-circle'
    };
    
    const titles = {
        success: 'Succès',
        error: 'Erreur',
        warning: 'Attention',
        info: 'Information'
    };
    
    notification.className = `notification ${type}`;
    notification.innerHTML = `
        <div class="notification-icon">
            <i class="fas ${icons[type]}"></i>
        </div>
        <div class="notification-content">
            <div class="notification-title">${titles[type]}</div>
            <div class="notification-message">${message}</div>
        </div>
        <button class="notification-close" onclick="closeNotification(this)">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    container.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('hide');
        setTimeout(() => {
            notification.remove();
        }, 400);
    }, 4000);
}

function closeNotification(btn) {
    const notification = btn.closest('.notification');
    notification.classList.add('hide');
    setTimeout(() => {
        notification.remove();
    }, 400);
}

let confirmCallback = null;

function confirmDelete(event, url, message) {
    event.preventDefault();
    
    const modal = document.getElementById('confirmModal');
    const messageEl = document.getElementById('confirmMessage');
    const confirmBtn = document.getElementById('confirmBtn');
    
    messageEl.textContent = message;
    modal.classList.add('show');
    
    confirmCallback = function() {
        window.location.href = url;
    };
    
    confirmBtn.onclick = confirmCallback;
}

function closeConfirmModal() {
    const modal = document.getElementById('confirmModal');
    modal.classList.remove('show');
    confirmCallback = null;
}

document.getElementById('confirmModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeConfirmModal();
    }
});

let selectedFiles = [];

document.getElementById('photo-input').addEventListener('change', function(e) {
    const files = Array.from(e.target.files);
    
    files.forEach(file => {
        if (file.type.startsWith('image/')) {
            selectedFiles.push(file);
        }
    });
    
    updatePhotosPreview();
    e.target.value = '';
});

function updatePhotosPreview() {
    const container = document.getElementById('new-photos-container');
    container.innerHTML = '';
    
    selectedFiles.forEach((file, index) => {
        const reader = new FileReader();
        reader.onload = function(e) {
            const photoDiv = document.createElement('div');
            photoDiv.className = 'new-photo-item';
            photoDiv.innerHTML = `
                <img src="${e.target.result}" alt="Nouvelle photo">
                <span class="new-badge">NOUVEAU</span>
                <button type="button" class="remove-new-btn" onclick="removePhoto(${index})">
                    <i class="fas fa-times"></i>
                </button>
            `;
            container.appendChild(photoDiv);
        };
        reader.readAsDataURL(file);
    });
}

function removePhoto(index) {
    selectedFiles.splice(index, 1);
    updatePhotosPreview();
}

document.getElementById('logementForm').addEventListener('submit', function(e) {
    const dataTransfer = new DataTransfer();
    selectedFiles.forEach(file => {
        dataTransfer.items.add(file);
    });
    document.getElementById('photo-input').files = dataTransfer.files;
});
</script>

</body>
</html>
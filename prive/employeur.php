<?php
session_start();
include '../backend/db.php';

// Only allow logged-in users with one of the roles
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], [ 'admin'])) {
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

// Delete employee
if (isset($_GET['delete'])) {
    $stmt = $conn->prepare("DELETE FROM employee WHERE id=?");
    $stmt->execute([$_GET['delete']]);
    
    setNotification('Employé supprimé avec succès', 'success');
    header("Location: employeur.php");
    exit;
}

// Edit employee
$editEmployee = null;
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM employee WHERE id=?");
    $stmt->execute([$_GET['edit']]);
    $editEmployee = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'];
    $date_embauche = $_POST['date_embauche'];
    $role_emp = $_POST['role'];
    $matricule = $_POST['matricule'];
    $n_cni = $_POST['n_cni'];
    $date_naissance = $_POST['date_naissance'];
    $situation_familiale = $_POST['situation_familiale'];
    
    if (!empty($_POST['id'])) {
        // Update
        $sql = "UPDATE employee SET
                nom=?, date_embauche=?, role=?, matricule=?, n_cni=?, 
                date_naissance=?, situation_familiale=?
                WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $nom, $date_embauche, $role_emp, $matricule, $n_cni,
            $date_naissance, $situation_familiale,
            $_POST['id']
        ]);
        setNotification('Employé mis à jour avec succès', 'success');
    } else {
        // Insert
        $sql = "INSERT INTO employee 
                (nom, date_embauche, role, matricule, n_cni, date_naissance, situation_familiale)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $nom, $date_embauche, $role_emp, $matricule, $n_cni,
            $date_naissance, $situation_familiale
        ]);
        setNotification('Employé créé avec succès', 'success');
    }
    
    header("Location: employeur.php");
    exit;
}

// Get all employees
$employees = $conn->query("SELECT * FROM employee ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Employés</title>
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
                <i class="fas fa-users"></i>
            </div>
            <div class="logo-text">
                <h1>Gestion Employés</h1>
                <p>Système de gestion du personnel</p>
            </div>
        </div>
        <div class="header-choice">
        <div class="custom-select">
            <div class="select-selected">Employés</div>
                <div class="select-items select-hide">
                    <div data-value="salaire.php">Salaire</div>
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
            <i class="fas fa-user-plus"></i>
            <?= $editEmployee ? "Modifier Employé" : "Nouvel Employé" ?>
        </h2>
        <form method="POST" id="employeeForm">
            <input type="hidden" name="id" value="<?= $editEmployee['id'] ?? '' ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label><i class="fas fa-user"></i> Nom Complet *</label>
                    <input type="text" name="nom" value="<?= $editEmployee['nom'] ?? '' ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-id-card"></i> Matricule *</label>
                    <input type="text" name="matricule" value="<?= $editEmployee['matricule'] ?? '' ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-id-badge"></i> N° CNI</label>
                    <input type="text" name="n_cni" value="<?= $editEmployee['n_cni'] ?? '' ?>">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-briefcase"></i> Rôle *</label>
                    <select name="role" required>
                        <option value="">Sélectionner...</option>
                        <?php 
                        $roles = ['Agent commercial', 'Gestionnaire de location', 'Comptable', 'Responsable maintenance', 'Accueil', 'Technicien'];
                        foreach ($roles as $r): ?>
                            <option value="<?= htmlspecialchars($r) ?>" <?= (isset($editEmployee['role']) && $editEmployee['role'] === $r) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($r) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-calendar-alt"></i> Date d'Embauche *</label>
                    <input type="date" name="date_embauche" value="<?= $editEmployee['date_embauche'] ?? '' ?>" required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-birthday-cake"></i> Date de Naissance</label>
                    <input type="date" name="date_naissance" value="<?= $editEmployee['date_naissance'] ?? '' ?>">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-info-circle"></i> Situation Familiale</label>
                    <select name="situation_familiale">
                        <option value="">Sélectionner...</option>
                        <?php 
                        $situations = ['Célibataire', 'Marié(e)', 'Divorcé(e)', 'Veuf / Veuve'];
                        foreach ($situations as $s): ?>
                            <option value="<?= htmlspecialchars($s) ?>" <?= (isset($editEmployee['situation_familiale']) && $editEmployee['situation_familiale'] === $s) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($s) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-save"></i>
                <?= $editEmployee ? 'Mettre à jour' : 'Enregistrer l\'Employé' ?>
            </button>
        </form>
    </div>

    <div class="table-card">
        <h2>
            <i class="fas fa-clipboard-list"></i>
            Liste des Employés (<?= count($employees) ?>)
        </h2>
        <table>
            <thead>
                <tr>
                    <th><i class="fas fa-hashtag"></i> ID</th>
                    <th><i class="fas fa-user"></i> Nom</th>
                    <th><i class="fas fa-id-card"></i> Matricule</th>
                    <th><i class="fas fa-briefcase"></i> Rôle</th>
                    <th><i class="fas fa-calendar"></i> Date d'Embauche</th>
                    <th><i class="fas fa-id-badge"></i> N° CNI</th>
                    <th><i class="fas fa-info-circle"></i> Situation</th>
                    <th><i class="fas fa-wrench"></i> Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($employees as $emp): ?>
                <tr>
                    <td><strong><?= $emp['id']; ?></strong></td>
                    <td><?= htmlspecialchars($emp['nom']); ?></td>
                    <td>
                        <span class="type-badge">
                            <i class="fas fa-id-card"></i> <?= htmlspecialchars($emp['matricule']); ?>
                        </span>
                    </td>
                    <td>
                        <?php
                        $roleIcons = [
                            'Agent commercial' => 'fa-handshake',
                            'Gestionnaire de location' => 'fa-key',
                            'Comptable' => 'fa-calculator',
                            'Responsable maintenance' => 'fa-tools',
                            'Accueil' => 'fa-concierge-bell',
                            'Technicien' => 'fa-wrench'
                        ];
                        $icon = $roleIcons[$emp['role']] ?? 'fa-user';
                        ?>
                        <span class="status status-en_cours">
                            <i class="fas <?= $icon ?>"></i> <?= htmlspecialchars($emp['role']); ?>
                        </span>
                    </td>
                    <td><?= date('d/m/Y', strtotime($emp['date_embauche'])); ?></td>
                    <td><?= htmlspecialchars($emp['n_cni'] ?? '-'); ?></td>
                    <td><?= htmlspecialchars($emp['situation_familiale'] ?? '-'); ?></td>
                    <td>
                        <div class="actions">
                            <a href="employeur.php?edit=<?= $emp['id']; ?>" class="btn-icon btn-edit" title="Modifier">
                                <i class="fas fa-pen"></i>
                            </a>
                            <a href="#" class="btn-icon btn-delete"
                                onclick="confirmDelete(event, 'employeur.php?delete=<?= $emp['id']; ?>', 'Voulez-vous vraiment supprimer cet employé ?')" title="Supprimer">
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
// Custom Select Dropdown
document.addEventListener('DOMContentLoaded', function() {
    const customSelects = document.querySelectorAll('.custom-select');
    
    customSelects.forEach(select => {
        const selected = select.querySelector('.select-selected');
        const items = select.querySelector('.select-items');
        
        // Toggle dropdown
        selected.addEventListener('click', function(e) {
            e.stopPropagation();
            closeAllSelect(select);
            items.classList.toggle('select-hide');
            selected.classList.toggle('select-arrow-active');
        });
        
        // Handle item selection
        items.querySelectorAll('div').forEach(item => {
            item.addEventListener('click', function() {
                const value = this.getAttribute('data-value');
                if (value) {
                    window.location.href = value;
                }
            });
        });
    });
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function() {
        closeAllSelect();
    });
    
    function closeAllSelect(except) {
        const items = document.querySelectorAll('.select-items');
        const selected = document.querySelectorAll('.select-selected');
        
        items.forEach((item, index) => {
            if (except !== item.closest('.custom-select')) {
                item.classList.add('select-hide');
                selected[index].classList.remove('select-arrow-active');
            }
        });
    }
});
</script>

</body>
</html>
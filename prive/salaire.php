<?php
session_start();
include '../backend/db.php';

// Only admin or sup_admin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin'])) {
    header('Location: login.php');
    exit;
}

function setNotification($message, $type = 'success') {
    $_SESSION['notification'] = [
        'message' => $message,
        'type' => $type
    ];
}

// ================== ADD SALAIRE WITH TAXE ==================
if (isset($_POST['add_salaire'])) {
    try {
        $conn->beginTransaction();
        
        $employee_id = $_POST['employee_id'];
        $salaire_jour = $_POST['salaire_jour'];
        $prime = $_POST['prime'] ?: 0;
        $avantage_nature = $_POST['avantage_nature'] ?: 0;
        $avance = $_POST['avance'] ?: 0;
        $pret = $_POST['pret'] ?: 0;
        $date_salaire = $_POST['date_salaire'];
        $jours_travailles = $_POST['jours_travailles'];
        $date_payee = $_POST['date_payee'] ?: NULL;
        
        $stmt = $conn->prepare("INSERT INTO salaire (employee_id, salaire_jour, prime, avantage_nature, avance, pret, date_salaire, date_payee, jours_travailles) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$employee_id, $salaire_jour, $prime, $avantage_nature, $avance, $pret, $date_salaire, $date_payee, $jours_travailles]);
        
        $salaire_id = $conn->lastInsertId();
        
        $taux_cnss = $_POST['taux_cnss'] ?: 0;
        $taux_retraite_cimr = $_POST['taux_retraite_cimr'] ?: 0;
        $taux_amo = $_POST['taux_amo'] ?: 0;
        $taux_prelevement_igr = $_POST['taux_prelevement_igr'] ?: 0;
        $taux_prime_ancienete = $_POST['taux_prime_ancienete'] ?: 0;
        
        $stmt = $conn->prepare("INSERT INTO taxe (id_salaire, taux_cnss, taux_retraite_cimr, taux_amo, taux_prelevement_igr, taux_prime_ancienete) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$salaire_id, $taux_cnss, $taux_retraite_cimr, $taux_amo, $taux_prelevement_igr, $taux_prime_ancienete]);
        
        $conn->commit();
        setNotification('Salaire ajouté avec succès', 'success');
        header("Location: salaire.php");
        exit;
    } catch (Exception $e) {
        $conn->rollBack();
        setNotification('Erreur: ' . $e->getMessage(), 'error');
    }
}

// ================== UPDATE SALAIRE WITH TAXE ==================
if (isset($_POST['update_salaire'])) {
    try {
        $conn->beginTransaction();
        
        $id = $_POST['salaire_id'];
        $employee_id = $_POST['employee_id'];
        $salaire_jour = $_POST['salaire_jour'];
        $prime = $_POST['prime'] ?: 0;
        $avantage_nature = $_POST['avantage_nature'] ?: 0;
        $avance = $_POST['avance'] ?: 0;
        $pret = $_POST['pret'] ?: 0;
        $date_salaire = $_POST['date_salaire'];
        $jours_travailles = $_POST['jours_travailles'];
        $date_payee = $_POST['date_payee'] ?: NULL;
        
        $stmt = $conn->prepare("UPDATE salaire SET employee_id=?, salaire_jour=?, prime=?, avantage_nature=?, avance=?, pret=?, date_salaire=?, date_payee=?, jours_travailles=? WHERE id=?");
        $stmt->execute([$employee_id, $salaire_jour, $prime, $avantage_nature, $avance, $pret, $date_salaire, $date_payee, $jours_travailles, $id]);
        
        $taux_cnss = $_POST['taux_cnss'] ?: 0;
        $taux_retraite_cimr = $_POST['taux_retraite_cimr'] ?: 0;
        $taux_amo = $_POST['taux_amo'] ?: 0;
        $taux_prelevement_igr = $_POST['taux_prelevement_igr'] ?: 0;
        $taux_prime_ancienete = $_POST['taux_prime_ancienete'] ?: 0;
        
        $stmt = $conn->prepare("UPDATE taxe SET taux_cnss=?, taux_retraite_cimr=?, taux_amo=?, taux_prelevement_igr=?, taux_prime_ancienete=? WHERE id_salaire=?");
        $stmt->execute([$taux_cnss, $taux_retraite_cimr, $taux_amo, $taux_prelevement_igr, $taux_prime_ancienete, $id]);
        
        $conn->commit();
        setNotification('Salaire mis à jour avec succès', 'success');
        header("Location: salaire.php");
        exit;
    } catch (Exception $e) {
        $conn->rollBack();
        setNotification('Erreur: ' . $e->getMessage(), 'error');
    }
}

// ================== DELETE SALAIRE ==================
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM salaire WHERE id=?");
    $stmt->execute([$id]);
    
    setNotification('Salaire supprimé avec succès', 'success');
    header("Location: salaire.php");
    exit;
}

// ================== GET SALAIRE FOR EDIT ==================
$salaire_to_edit = null;
$taxe_to_edit = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM salaire WHERE id=?");
    $stmt->execute([$id]);
    $salaire_to_edit = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($salaire_to_edit) {
        $stmt = $conn->prepare("SELECT * FROM taxe WHERE id_salaire=?");
        $stmt->execute([$id]);
        $taxe_to_edit = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// ================== FETCH ALL EMPLOYEES FOR DROPDOWN ==================
$employees = $conn->query("SELECT id, nom, matricule, role FROM employee ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);

// ================== FETCH ALL SALAIRES WITH EMPLOYEE INFO ==================
$salaires = $conn->query("
    SELECT s.*, e.nom, e.matricule, e.role, e.date_embauche,
           t.taux_cnss, t.taux_retraite_cimr, t.taux_amo, t.taux_prelevement_igr, t.taux_prime_ancienete
    FROM salaire s
    JOIN employee e ON s.employee_id = e.id
    LEFT JOIN taxe t ON s.id = t.id_salaire
    ORDER BY s.date_salaire DESC
")->fetchAll(PDO::FETCH_ASSOC);

function calculerSalaireNet($salaire) {
    $jours_mois = 26;
    $salaire_brut = ($salaire['salaire_jour'] * $jours_mois) + $salaire['prime'] + $salaire['avantage_nature'];
    
    $cnss = $salaire_brut * ($salaire['taux_cnss'] / 100);
    $retraite = $salaire_brut * ($salaire['taux_retraite_cimr'] / 100);
    $amo = $salaire_brut * ($salaire['taux_amo'] / 100);
    $igr = $salaire_brut * ($salaire['taux_prelevement_igr'] / 100);
    
    $total_deductions = $cnss + $retraite + $amo + $igr + $salaire['avance'] + $salaire['pret'];
    $salaire_net = $salaire_brut - $total_deductions;
    
    return [
        'brut' => $salaire_brut,
        'net' => $salaire_net,
        'deductions' => [
            'cnss' => $cnss,
            'retraite' => $retraite,
            'amo' => $amo,
            'igr' => $igr
        ]
    ];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Salaires</title>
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
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div class="logo-text">
                <h1>Gestion des Salaires</h1>
                <p>Système de gestion de la paie</p>
            </div>
        </div>
        <div class="header-choice">
            <div class="custom-select">
                <div class="select-selected">Salaires</div>
                <div class="select-items select-hide">
                    <div data-value="employeur.php">Employés</div>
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
            <i class="fas <?= $salaire_to_edit ? 'fa-edit' : 'fa-plus-circle' ?>"></i>
            <?= $salaire_to_edit ? 'Modifier Salaire' : 'Nouveau Salaire' ?>
        </h2>
        <form method="POST" id="salaireForm">
            <?php if($salaire_to_edit): ?>
                <input type="hidden" name="salaire_id" value="<?= $salaire_to_edit['id'] ?>">
            <?php endif; ?>

            <!-- Section Employé -->
            <div class="form-section">
               
                <div class="form-group">
                    <label><i class="fas fa-user-tie"></i> Employé *</label>
                    <select name="employee_id" required>
                        <option value="">-- Choisir un employé --</option>
                        <?php foreach($employees as $emp): 
                            $selected = ($salaire_to_edit && $salaire_to_edit['employee_id'] == $emp['id']) ? 'selected' : '';
                        ?>
                            <option value="<?= $emp['id'] ?>" <?= $selected ?>>
                                <?= htmlspecialchars($emp['nom']) ?> - <?= htmlspecialchars($emp['matricule']) ?> (<?= htmlspecialchars($emp['role']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Section Informations Salaire -->
            <div class="form-section">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-coins"></i> Salaire par jour (DH) *</label>
                        <input type="number" step="0.01" name="salaire_jour" 
                               value="<?= $salaire_to_edit ? htmlspecialchars($salaire_to_edit['salaire_jour']) : '' ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-calendar-check"></i> Jours Travaillés *</label>
                        <input type="number" name="jours_travailles" value="26"
                               value="<?= $salaire_to_edit ? htmlspecialchars($salaire_to_edit['jours_travailles']) : '26' ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-gift"></i> Prime (DH)</label>
                        <input type="number" step="0.01" name="prime" 
                               value="<?= $salaire_to_edit ? htmlspecialchars($salaire_to_edit['prime']) : '0' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-star"></i> Avantage en Nature (DH)</label>
                        <input type="number" step="0.01" name="avantage_nature" 
                               value="<?= $salaire_to_edit ? htmlspecialchars($salaire_to_edit['avantage_nature']) : '0' ?>">
                    </div>
                </div>
            </div>

            <!-- Section Déductions -->
            <div class="form-section">
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-hand-holding-usd"></i> Avance (DH)</label>
                        <input type="number" step="0.01" name="avance" 
                               value="<?= $salaire_to_edit ? htmlspecialchars($salaire_to_edit['avance']) : '0' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-file-invoice-dollar"></i> Prêt (DH)</label>
                        <input type="number" step="0.01" name="pret" 
                               value="<?= $salaire_to_edit ? htmlspecialchars($salaire_to_edit['pret']) : '0' ?>">
                    </div>
                </div>
            </div>

            <!-- Section Taxes -->
            <div class="form-section">
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-shield-alt"></i> CNSS (%)</label>
                        <input type="number" step="0.01" name="taux_cnss" value="4.48"
                               value="<?= $taxe_to_edit ? htmlspecialchars($taxe_to_edit['taux_cnss']) : '4.48' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-umbrella"></i> Retraite CIMR (%)</label>
                        <input type="number" step="0.01" name="taux_retraite_cimr" value="3"
                               value="<?= $taxe_to_edit ? htmlspecialchars($taxe_to_edit['taux_retraite_cimr']) : '3' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-hospital"></i> AMO (%)</label>
                        <input type="number" step="0.01" name="taux_amo" value="2.26"
                               value="<?= $taxe_to_edit ? htmlspecialchars($taxe_to_edit['taux_amo']) : '2.26' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-file-invoice"></i> IGR - Prélèvement (%)</label>
                        <input type="number" step="0.01" name="taux_prelevement_igr" value="0"
                               value="<?= $taxe_to_edit ? htmlspecialchars($taxe_to_edit['taux_prelevement_igr']) : '0' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-award"></i> Prime Ancienneté (%)</label>
                        <input type="number" step="0.01" name="taux_prime_ancienete" value="0"
                               value="<?= $taxe_to_edit ? htmlspecialchars($taxe_to_edit['taux_prime_ancienete']) : '0' ?>">
                    </div>
                </div>
            </div>

            <!-- Section Dates -->
            <div class="form-section">
                <div class="form-grid">
                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> Date Salaire (Mois) *</label>
                        <input type="date" name="date_salaire" 
                               value="<?= $salaire_to_edit ? htmlspecialchars($salaire_to_edit['date_salaire']) : '' ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label><i class="fas fa-calendar-check"></i> Date de Paiement</label>
                        <input type="date" name="date_payee" 
                               value="<?= $salaire_to_edit ? htmlspecialchars($salaire_to_edit['date_payee']) : '' ?>">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-submit" name="<?= $salaire_to_edit ? 'update_salaire' : 'add_salaire' ?>">
                <i class="fas fa-save"></i>
                <?= $salaire_to_edit ? 'Mettre à jour' : 'Enregistrer le Salaire' ?>
            </button>
            
            <?php if($salaire_to_edit): ?>
                <a href="salaire.php" style="text-decoration: none; margin-left: 10px;">
                    <button type="button" class="btn-submit" style="background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);">
                        <i class="fas fa-times"></i> Annuler
                    </button>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-card">
        <h2>
            <i class="fas fa-clipboard-list"></i>
            Liste des Salaires (<?= count($salaires) ?>)
        </h2>
        <table>
            <thead>
                <tr>
                    <th><i class="fas fa-hashtag"></i> ID</th>
                    <th><i class="fas fa-user"></i> Employé</th>
                    <th><i class="fas fa-id-card"></i> Matricule</th>
                    <th><i class="fas fa-briefcase"></i> Métier</th>
                    <th><i class="fas fa-calendar"></i> Date Embauche</th>
                    <th><i class="fas fa-money-bill"></i> Salaire Brut</th>
                    <th><i class="fas fa-wallet"></i> Salaire Net</th>
                    <th><i class="fas fa-calendar-alt"></i> Date Salaire</th>
                    <th><i class="fas fa-calendar-check"></i> Date Paiement</th>
                    <th><i class="fas fa-info-circle"></i> Statut</th>
                    <th><i class="fas fa-wrench"></i> Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($salaires as $s): 
                    $calc = calculerSalaireNet($s);
                ?>
                <tr>
                    <td><strong><?= $s['id'] ?></strong></td>
                    <td><?= htmlspecialchars($s['nom']) ?></td>
                    <td>
                        <span class="type-badge">
                            <i class="fas fa-id-card"></i> <?= htmlspecialchars($s['matricule']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="status status-en_cours">
                            <i class="fas fa-briefcase"></i> <?= htmlspecialchars($s['role']) ?>
                        </span>
                    </td>
                    <td><?= date('d/m/Y', strtotime($s['date_embauche'])) ?></td>
                    <td><strong><?= number_format($calc['brut'], 2) ?> DH</strong></td>
                    <td><strong style="color: #27ae60;"><?= number_format($calc['net'], 2) ?> DH</strong></td>
                    <td><?= date('m/Y', strtotime($s['date_salaire'])) ?></td>
                    <td><?= $s['date_payee'] ? date('d/m/Y', strtotime($s['date_payee'])) : '-' ?></td>
                    <td>
                        <?php if($s['date_payee']): ?>
                            <span class="status status-active">
                                <i class="fas fa-check-circle"></i> Payé
                            </span>
                        <?php else: ?>
                            <span class="status status-inactive">
                                <i class="fas fa-times-circle"></i> Non payé
                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="actions">
                            <a href="?edit=<?= $s['id'] ?>" class="btn-icon btn-edit" title="Modifier">
                                <i class="fas fa-pen"></i>
                            </a>
                            <a href="paie.php?id=<?= $s['id'] ?>" class="btn-icon btn-view" title="Voir" style="background: linear-gradient(135deg, #3498db, #2980b9);">
                                <i class="fas fa-eye"></i>
                            </a>
                            <a href="#" class="btn-icon btn-delete"
                               onclick="confirmDelete(event, '?delete=<?= $s['id'] ?>', 'Voulez-vous vraiment supprimer ce salaire ?')" title="Supprimer">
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

// Custom select functionality
document.addEventListener('DOMContentLoaded', function() {
    var customSelects = document.querySelectorAll('.custom-select');
    
    customSelects.forEach(function(select) {
        var selected = select.querySelector('.select-selected');
        var items = select.querySelector('.select-items');
        
        selected.addEventListener('click', function(e) {
            e.stopPropagation();
            closeAllSelect(select);
            items.classList.toggle('select-hide');
            selected.classList.toggle('select-arrow-active');
        });
        
        var options = items.querySelectorAll('div');
        options.forEach(function(option) {
            option.addEventListener('click', function() {
                var value = this.getAttribute('data-value');
                if (value) {
                    window.location.href = value;
                }
            });
        });
    });
    
    function closeAllSelect(except) {
        var items = document.querySelectorAll('.select-items');
        var selected = document.querySelectorAll('.select-selected');
        
        items.forEach(function(item, index) {
            if (except && item.parentNode === except) return;
            item.classList.add('select-hide');
            selected[index].classList.remove('select-arrow-active');
        });
    }
    
    document.addEventListener('click', function() {
        closeAllSelect();
    });
});
</script>

</body>
</html>
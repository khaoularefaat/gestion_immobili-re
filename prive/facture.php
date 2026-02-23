<?php
// prive/creer_contrat.php
session_start();
include '../backend/db.php';
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'];
if (!in_array($role, ['admin', 'commercial'])) {
    echo "<h2>Accès refusé</h2>";
    exit;
}
function getInvoiceNumber($conn, $reservationId) {
    // Check if this reservation already has an invoice number
    $stmt = $conn->prepare("SELECT document_number FROM document_numbers WHERE reservation_id = ? AND document_type = 'facture' LIMIT 1");
    $stmt->execute([$reservationId]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        return $existing['document_number'];
    }
    
    // Get the starting number and prefix from company settings
    $companyStmt = $conn->prepare("SELECT facture_number_start, facture_prefix FROM config LIMIT 1");
    $companyStmt->execute();
    $company = $companyStmt->fetch(PDO::FETCH_ASSOC);
    $startNumber = $company['facture_number_start'] ?? 1;
    $prefix = $company['facture_prefix'] ?? '';
    
    // Find the highest existing invoice number (extract just the numeric part)
    $maxStmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING_INDEX(document_number, '-', -1) AS UNSIGNED)) as max_num FROM document_numbers WHERE document_type = 'facture'");
    $maxStmt->execute();
    $maxResult = $maxStmt->fetch(PDO::FETCH_ASSOC);
    $maxNum = $maxResult['max_num'] ?? 0;
    
    // Use the higher of: (max existing number + 1) or (start number)
    $nextNumber = max($maxNum + 1, $startNumber);
    
    // Format with optional prefix: PREFIX-YYYY-NNNN (e.g., FA-2025-0001 or 2025-0001)
    $invoiceNumber = '';
    if (!empty($prefix)) {
        $invoiceNumber = strtoupper($prefix) . '-';
    }
    $invoiceNumber .=  str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    
    // Save this invoice number
    $insertStmt = $conn->prepare("INSERT INTO document_numbers (reservation_id, document_type, document_number) VALUES (?, 'facture', ?)");
    $insertStmt->execute([$reservationId, $invoiceNumber]);
    
    return $invoiceNumber;
}
// Fetch company info
$companyStmt = $conn->prepare("SELECT * FROM config LIMIT 1");
$companyStmt->execute();
$companyInfo = $companyStmt->fetch(PDO::FETCH_ASSOC);



// get reservation id
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    die("ID de réservation invalide.");
}
$ftmt = $conn->prepare("
    SELECT * 
    FROM document_numbers 
    WHERE reservation_id = ? 
      AND document_type = 'facture'
    LIMIT 1
");
$ftmt->execute([$id]);
$facture = $ftmt->fetch(PDO::FETCH_ASSOC);

// fetch reservation
$resStmt = $conn->prepare("SELECT * FROM reservation WHERE id = ? LIMIT 1");
$resStmt->execute([$id]);
$reservation = $resStmt->fetch(PDO::FETCH_ASSOC);
if (!$reservation) die("Réservation introuvable.");

// fetch client
$client = null;
if (!empty($reservation['client_id'])) {
    $cStmt = $conn->prepare("SELECT * FROM client WHERE id = ? LIMIT 1");
    $cStmt->execute([$reservation['client_id']]);
    $client = $cStmt->fetch(PDO::FETCH_ASSOC);
}

// fetch logement
$logement = null;
if (!empty($reservation['logement_id'])) {
    $lStmt = $conn->prepare("SELECT * FROM logement WHERE id = ? LIMIT 1");
    $lStmt->execute([$reservation['logement_id']]);
    $logement = $lStmt->fetch(PDO::FETCH_ASSOC);
}

// compute derived values
$startDate = !empty($reservation['date_depart']) ? new DateTime($reservation['date_depart']) : null;
$endDate   = !empty($reservation['date_sortie']) ? new DateTime($reservation['date_sortie']) : null;
$days = '-';
if ($startDate && $endDate) {
    $interval = $startDate->diff($endDate);
    $daysCount = max(1, $interval->days);
    $days = $daysCount;
}

// ✅ CORRECTION : Ne pas formater avant le calcul
$unitPrice_raw = 0;
if (!empty($logement['prix_nuit'])) {
    $unitPrice_raw = (float)$logement['prix_nuit'];
} elseif (!empty($reservation['prix'])) {
    $unitPrice_raw = (float)$reservation['prix'];
}

$tvaRate = isset($reservation['tva']) ? (float)$reservation['tva'] / 100 : 0.20;

// Initialiser les variables
$montantHT_val = 0;
$tva_val = 0;
$montantTTC_val = 0;
$montantHT = $tva = $montantTTC = '-';

// Calculer si données valides
if ($unitPrice_raw > 0 && is_numeric($days) && $days > 0) {
    $montantHT_val = $unitPrice_raw * (int)$days;
    $tva_val = $montantHT_val * $tvaRate;
    $montantTTC_val = $montantHT_val + $tva_val;
    
    // Formater APRÈS le calcul
    $montantHT  = number_format($montantHT_val, 2, '.', ' ');
    $tva        = number_format($tva_val, 2, '.', ' ');
    $montantTTC = number_format($montantTTC_val, 2, '.', ' ');
}

// Variable pour affichage uniquement
$unitPrice = $unitPrice_raw > 0 ? number_format($unitPrice_raw, 2, '.', ' ') : '-';

// Gestion du paiement
// Gestion du paiement
if (isset($_POST['update_payment'])) {
    $payment_status = $_POST['payment_status'];
    $mode_paiement = $_POST['mode_paiement'] ?? null;
    $tva_value = isset($_POST['tva']) ? intval($_POST['tva']) : 20; // ✅ AJOUTER
    
    if ($payment_status === 'payee') {
        $montant_paye = $montantTTC_val;
    } elseif ($payment_status === 'partiel') {
        $montant_paye = isset($_POST['montant_paye']) ? floatval($_POST['montant_paye']) : 0;
    } else {
        $montant_paye = 0;
    }
    
    // ✅ MODIFIER LA REQUÊTE UPDATE
    $stmt = $conn->prepare("UPDATE reservation SET payment_status = ?, mode_paiement = ?, montant_paye = ?, tva = ? WHERE id = ?");
    $stmt->execute([$payment_status, $mode_paiement, $montant_paye, $tva_value, $id]);
    
    header("Location: facture.php?id=" . $id);
    exit;
}

$paymentStatus = $reservation['payment_status'] ?? 'non_payee';
$montantPaye = isset($reservation['montant_paye']) ? floatval($reservation['montant_paye']) : 0;
$montantRestant = $montantTTC_val - $montantPaye;
$invoiceNumber = getInvoiceNumber($conn, $id);

// Company display values
$companyName = $companyInfo['nom'] ?? '';
$companyAddress = $companyInfo['adresse'] ?? '';
$companyCity = $companyInfo['ville'] ?? '';
$companyPostal = $companyInfo['code_postal'] ?? '';
$companyCountry = $companyInfo['pays'] ?? 'Maroc';
$companyPhone = $companyInfo['telephone'] ?? '';
$companyEmail = $companyInfo['email'] ?? '';
$companyLogo = $companyInfo['logo'] ?? '';
$companyRC = $companyInfo['rc'] ?? '';
$companyIF = $companyInfo['if_number'] ?? '';
$companyTVA = $companyInfo['tva_rate'] ?? '';

// Numéro de facture
$factureNum = "LA-2026-" . str_pad($id, 4, '0', STR_PAD_LEFT);
$dateFacture = date('d/m/Y');
$dateEcheance = $startDate ? $startDate->format('d/m/Y') : date('d/m/Y');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture <?= htmlspecialchars($factureNum) ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #e8ecf1;
            padding: 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }

        .print-btn {
            width: 100%;
            background: #2c5282;
            color: #fff;
            border: none;
            padding: 18px 28px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(44, 82, 130, 0.3);
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .print-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(44, 82, 130, 0.4);
            background: #1e3a5f;
        }

        .print-section {
            text-align: center;
            padding: 20px 0;
        }

        .payment-control {
            flex: 0 0 340px;
            background: #fff;
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid #e2e8f0;
            position: sticky;
            top: 20px;
        }

        .payment-control h3 {
            margin: 0 0 18px 0;
            font-size: 17px;
            color: #2c5282;
            font-weight: 700;
        }

        .payment-control select,
        .payment-control input {
            width: 100%;
            padding: 12px;
            margin-bottom: 14px;
            border: 2px solid #e8eaf6;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s;
            background: #fff;
        }

        .payment-control select:focus,
        .payment-control input:focus {
            outline: none;
            border-color: #2c5282;
            box-shadow: 0 0 0 3px rgba(44, 82, 130, 0.1);
        }

        .payment-control button {
            width: 100%;
            padding: 14px;
            background: #2c5282;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(44, 82, 130, 0.2);
        }

        .payment-control button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(44, 82, 130, 0.3);
            background: #1e3a5f;
        }

        .payment-control label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 13px;
            color: #4a5568;
        }

        .payment-control small {
            display: block;
            margin-top: -10px;
            margin-bottom: 14px;
            color: #718096;
            font-size: 12px;
        }

        .invoice {
            flex: 1;
            background: #fff;
            padding: 50px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
            border-radius: 12px;
        }

        /* Header professionnel */
        .header {
            border-bottom: 3px solid #1a237e;
            padding-bottom: 20px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
        }

        .header-left {
            display: grid;
            grid-template-columns: 120px 1fr;
            gap: 20px;
            align-items: start;
            flex: 1;
        }

        .logo-section {
            width: 120px;
            height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            font-weight: bold;
            color: #1a237e;
            font-size: 14px;
            text-align: center;
        }

        .logo-section img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .company-info {
            flex: 1;
        }

        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #1a237e;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .company-details {
            font-size: 12px;
            color: #333;
            line-height: 1.8;
        }

        .company-details div {
            margin-bottom: 3px;
        }

        /* Informations facture */
        .invoice-header {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 30px;
            margin-bottom: 30px;
            align-items: start;
        }

        .invoice-info {
            background: #f8f9fa;
            border: 2px solid #1a237e;
            padding: 20px;
        }

        .invoice-info h2 {
            font-size: 20px;
            color: #1a237e;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .invoice-info p {
            margin: 6px 0;
            color: #333;
            font-size: 13px;
        }

        .status-badge {
            display: inline-block;
            padding: 10px 22px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            margin-top: 10px;
        }

        .status-paid { 
            background: #48bb78;
            color: #fff;
        }
        .status-pending { 
            background: #ed8936;
            color: #fff;
        }
        .status-unpaid { 
            background: #e53e3e;
            color: #fff;
        }

        /* Informations parties */
        .property-section {
            background: #f8f9fa;
            border: 2px solid #1a237e;
            padding: 20px;
            margin-bottom: 20px;
        }

        .party-title {
            font-size: 14px;
            font-weight: bold;
            color: white;
            background: #1a237e;
            padding: 8px 12px;
            margin: -20px -20px 15px -20px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .party-info, .property-details {
            font-size: 12px;
            line-height: 1.8;
            color: #333;
        }

        .party-info div, .property-details div {
            margin-bottom: 5px;
        }

        .party-info strong, .property-details strong {
            color: #1a237e;
        }

        /* Tableau des montants */
        .amounts-table {
            margin: 30px 0;
            border-collapse: separate;
            border-spacing: 0;
            width: 100%;
            overflow: hidden;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .amounts-table thead {
            background: #1a237e;
            color: white;
        }

        .amounts-table th {
            padding: 12px;
            text-align: left;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .amounts-table th:last-child,
        .amounts-table td:last-child {
            text-align: right;
        }

        .amounts-table tbody tr {
            border-bottom: 1px solid #e0e0e0;
        }

        .amounts-table tbody tr:hover {
            background: #f8f9fa;
        }

        .amounts-table td {
            padding: 12px;
            font-size: 12px;
            color: #333;
            background: #fff;
        }

        .subtotal-row {
            background: #f8f9fa !important;
            font-weight: bold;
        }

        .total-row {
            background: #1a237e !important;
            color: white;
            font-size: 16px;
            font-weight: bold;
        }

        .total-row td {
            color: white;
            padding: 15px 12px;
            border-bottom: none;
        }

        .right {
            text-align: right;
        }

        .section-title {
            color: #1a237e;
            font-size: 16px;
            margin: 30px 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 3px solid #1a237e;
            font-weight: 700;
        }

        /* Footer */
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #1a237e;
            text-align: center;
            font-size: 10px;
            color: #666;
            line-height: 1.6;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }
            .print-btn, .payment-control, .print-section {
                display: none;
            }
            .container {
                display: block;
            }
            .invoice {
                box-shadow: none;
                margin: 0;
                border-radius: 0;
            }
        }

        @media (max-width: 1200px) {
            .container {
                flex-direction: column;
            }
            .payment-control {
                flex: 1;
                width: 100%;
                position: static;
            }
        }

        @media (max-width: 768px) {
            .invoice {
                padding: 20px;
            }
            .header {
                flex-direction: column;
            }
            .header-left {
                grid-template-columns: 1fr;
            }
            .invoice-header {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <div class="container">

        <div class="payment-control">
            <h3>💳 Statut de Paiement</h3>
            <p style="margin-bottom: 15px; font-size: 14px; color: #666; padding: 12px; background: #f7fafc; border-radius: 8px;">
                <strong style="color: #2c5282;">Montant total:</strong><br>
                <span style="font-size: 20px; color: #2c5282; font-weight: 700;"><?= number_format($montantTTC_val, 2, '.', ' ') ?> MAD</span>
            </p>
            <form method="post">
                 <label>TVA (%):</label>
    <input type="number" 
           name="tva" 
           id="tva" 
           value="<?= isset($reservation['tva']) ? htmlspecialchars($reservation['tva']) : 20 ?>"
           min="0" 
           max="100" 
           step="0.01"
           style="margin-bottom: 14px;"
           oninput="updateTVADisplay()">
    <small style="margin-top: -10px; margin-bottom: 14px; display: block; color: #718096;">Taux de TVA applicable à cette réservation</small>

                <label>Statut:</label>
                <select name="payment_status" id="payment_status" onchange="togglePaymentFields()">
                    <option value="non_payee" <?= $paymentStatus === 'non_payee' ? 'selected' : '' ?>>Non Payée</option>
                    <option value="partiel" <?= $paymentStatus === 'partiel' ? 'selected' : '' ?>>Partiellement Payée</option>
                    <option value="payee" <?= $paymentStatus === 'payee' ? 'selected' : '' ?>>Payée</option>
                </select>
                
                <div id="payment_method_div" style="<?= $paymentStatus === 'non_payee' ? 'display:none;' : '' ?>">
                    <label>Mode de paiement:</label>
                    <select name="mode_paiement">
                        <option value="">Sélectionner...</option>
                        <option value="Espèces" <?= ($reservation['mode_paiement'] ?? '') === 'Espèces' ? 'selected' : '' ?>>Espèces</option>
                        <option value="Carte bancaire" <?= ($reservation['mode_paiement'] ?? '') === 'Carte bancaire' ? 'selected' : '' ?>>Carte bancaire</option>
                        <option value="Virement" <?= ($reservation['mode_paiement'] ?? '') === 'Virement' ? 'selected' : '' ?>>Virement</option>
                        <option value="Chèque" <?= ($reservation['mode_paiement'] ?? '') === 'Chèque' ? 'selected' : '' ?>>Chèque</option>
                    </select>
                </div>
                
                <div id="montant_paye_div" style="<?= $paymentStatus !== 'partiel' ? 'display:none;' : '' ?>">
                    <label>Montant payé (MAD):</label>
                    <input type="number" 
                           name="montant_paye" 
                           id="montant_paye_input"
                           step="0.01" 
                           min="0.01" 
                           max="<?= $montantTTC_val ?>"
                           value="<?= $montantPaye > 0 ? $montantPaye : '' ?>"
                           placeholder="Ex: <?= number_format($montantTTC_val / 2, 2) ?>"
                           oninput="calculateRemaining()">
                    <small>Max: <?= number_format($montantTTC_val, 2, '.', ' ') ?> MAD</small>
                    
                    <div id="remaining_amount" style="padding: 10px; background: #fffaf0; border-radius: 8px; margin-top: -5px; display: <?= $montantPaye > 0 ? 'block' : 'none' ?>;">
                        <small style="color: #c53030; font-weight: 600;">Restant: <span id="remaining_value"><?= number_format($montantRestant, 2, '.', ' ') ?></span> MAD</small>
                    </div>
                </div>
                
                <button type="submit" name="update_payment">✓ Mettre à jour</button>
            </form>
        </div>

        <div class="invoice" id="invoice-content">
            <!-- Header avec logo et informations société -->
            <div class="header">
                <div class="header-left">
                    <div class="logo-section">
                        <?php if ($companyLogo): ?>
                            <img src="<?= htmlspecialchars($companyLogo) ?>" alt="<?= htmlspecialchars($companyName) ?>">
                        <?php else: ?>
                            <div style="color:#1a237e; font-size: 12px;"><?= htmlspecialchars($companyName) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="company-info">
                        <div class="company-name"><?= htmlspecialchars($companyName) ?></div>
                        <div class="company-details">
                            <div><strong>Adresse :</strong> <?= htmlspecialchars($companyAddress) ?></div>
                            <div><strong>Téléphone :</strong> <?= htmlspecialchars($companyPhone) ?></div>
                            <div><strong>Email :</strong> <?= htmlspecialchars($companyEmail) ?></div>
                            <div><strong>RC :</strong> <?= htmlspecialchars($companyRC) ?> - <strong>IF :</strong> <?= htmlspecialchars($companyIF) ?></div>
                        </div>
                    </div>
                </div>
                
                <!-- Badge de statut dans le header -->
                <div class="status-badge <?php 
                    if ($paymentStatus === 'payee') echo 'status-paid';
                    elseif ($paymentStatus === 'partiel') echo 'status-pending';
                    else echo 'status-unpaid';
                ?>">
                    <?php 
                        if ($paymentStatus === 'payee') echo 'PAYÉE';
                        elseif ($paymentStatus === 'partiel') echo 'PAIEMENT PARTIEL';
                        else echo 'NON PAYÉE';
                    ?>
                </div>
            </div>

            <!-- Informations facture -->
            <div class="invoice-header">
                <div class="invoice-info">
                    <h2>Facture #<?= htmlspecialchars($invoiceNumber) ?></h2>
                    <p><strong>Date de facturation :</strong> <?= htmlspecialchars($facture['generated_at'] ?? '') ?></p>
                    <p><strong>Date d'échéance :</strong> <?= htmlspecialchars($dateEcheance) ?></p>
                </div>
            </div>

            <!-- Informations Locataire -->
            <div class="property-section">
                <div class="party-title">Locataire</div>
                <div class="party-info">
                    <div><strong>Nom :</strong> <?= htmlspecialchars($client['prenom'] ?? '') ?> <?= htmlspecialchars($client['nom'] ?? '') ?></div>
                    <div><strong>CIN :</strong> <?= htmlspecialchars($client['cin'] ?? '') ?></div>
                    <div><strong>Adresse :</strong> <?= htmlspecialchars($client['adresse'] ?? '') ?></div>
                    <div><strong>Téléphone :</strong> <?= htmlspecialchars($client['telephone'] ?? '') ?></div>
                    <div><strong>Email :</strong> <?= htmlspecialchars($client['email'] ?? '') ?></div>
                </div>
            </div>

            <!-- Informations du bien loué -->
            <div class="property-section">
                <div class="party-title">Bien Loué</div>
                <div class="property-details">
                    <div><strong>Nom :</strong> <?= htmlspecialchars($logement['nom'] ?? '') ?></div>
                    <div><strong>Adresse :</strong> <?= htmlspecialchars($logement['adresse'] ?? '') ?></div>
                    <div><strong>Surface :</strong> <?= htmlspecialchars($logement['surface'] ?? '') ?> m²</div>
                    <div><strong>Type :</strong> Chambres: <?= htmlspecialchars($logement['chambres'] ?? '') ?>, Salons: <?= htmlspecialchars($logement['salons'] ?? '') ?></div>
                </div>
            </div>

            <!-- Tableau des montants -->
            <table class="amounts-table">
                <thead>
                    <tr>
                        <th>Désignation</th>
                        <th>Période</th>
                        <th>Quantité</th>
                        <th>Prix Unitaire</th>
                        <th>Montant (MAD)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?= htmlspecialchars($logement['nom'] ?? '') ?></td>
                        <td><?= htmlspecialchars($reservation['date_depart'] ?? '') ?> - <?= htmlspecialchars($reservation['date_sortie'] ?? '') ?></td>
                        <td><?= htmlspecialchars($days) ?> jours</td>
                        <td><?= htmlspecialchars($logement['prix_nuit'] ?? '') ?> MAD</td>
                        <td><?= htmlspecialchars($montantHT) ?> MAD</td>
                    </tr>
                    
                    <tr class="subtotal-row">
                        <td colspan="4">SOUS-TOTAL HT</td>
                        <td><?= htmlspecialchars($montantHT) ?></td>
                    </tr>
                    <tr>
                        <td colspan="4">TVA (<?= htmlspecialchars($reservation['tva'] ?? '') ?>%)</td>
                        <td><?= htmlspecialchars($tva) ?></td>
                    </tr>
                    <tr class="subtotal-row">
                        <td colspan="4">TOTAL TTC</td>
                        <td><?= htmlspecialchars($montantTTC) ?></td>
                    </tr>
                </tbody>
            </table>

            <!-- Tableau des paiements -->
            <h3 class="section-title">Informations de Paiement</h3>
            <table class="amounts-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Mode de paiement</th>
                        <th>Statut</th>
                        <th style="text-align: right;">Montant</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($paymentStatus === 'payee'): ?>
                    <tr>
                        <td><?= htmlspecialchars($dateFacture) ?></td>
                        <td><?= htmlspecialchars($reservation['mode_paiement'] ?? 'Non spécifié') ?></td>
                        <td><span style="color: #48bb78; font-weight: 600;">✓ Payé</span></td>
                        <td class="right"><?= number_format($montantTTC_val, 2, '.', ' ') ?> MAD</td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="3" class="right"><strong>Solde</strong></td>
                        <td class="right"><strong style="color: #48bb78;">0.00 MAD</strong></td>
                    </tr>
                    
                    <?php elseif ($paymentStatus === 'partiel'): ?>
                    <tr>
                        <td><?= htmlspecialchars($dateFacture) ?></td>
                        <td><?= htmlspecialchars($reservation['mode_paiement'] ?? 'Non spécifié') ?></td>
                        <td><span style="color: #ed8936; font-weight: 600;">⚠ Partiel</span></td>
                        <td class="right"><?= number_format($montantPaye, 2, '.', ' ') ?> MAD</td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="3" class="right"><strong>Montant restant dû</strong></td>
                        <td class="right"><strong style="color: #ed8936;"><?= number_format($montantRestant, 2, '.', ' ') ?> MAD</strong></td>
                    </tr>
                    
                    <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #e53e3e; font-weight: 600; padding: 20px;">
                            ✗ Aucun paiement enregistré
                        </td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="3" class="right"><strong>Montant total dû</strong></td>
                        <td class="right"><strong style="color: #e53e3e;"><?= number_format($montantTTC_val, 2, '.', ' ') ?> MAD</strong></td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Footer -->
            <div class="footer">
                <strong>Document généré le <?= date('d/m/Y') ?> - Contrat conforme à la législation marocaine en vigueur</strong>
            </div>

            <!-- Bouton d'impression en bas de la facture -->
            <div class="print-section">
                <button class="print-btn" onclick="window.print()">🖨️ Imprimer / Télécharger PDF</button>
            </div>
        </div>

    </div>

   <script>
function togglePaymentFields() {
  const status = document.getElementById('payment_status').value;
  const methodDiv = document.getElementById('payment_method_div');
  const montantDiv = document.getElementById('montant_paye_div');
  
  if (status === 'non_payee') {
    methodDiv.style.display = 'none';
    montantDiv.style.display = 'none';
  } else if (status === 'partiel') {
    methodDiv.style.display = 'block';
    montantDiv.style.display = 'block';
  } else { // payee
    methodDiv.style.display = 'block';
    montantDiv.style.display = 'none';
  }
}

function calculateRemaining() {
  // ✅ CORRECTION : Utiliser la bonne variable PHP
  const total = <?= $montantTTC_val ?>;
  const paid = parseFloat(document.getElementById('montant_paye_input').value) || 0;
  const remaining = total - paid;
  
  const remainingDiv = document.getElementById('remaining_amount');
  const remainingValue = document.getElementById('remaining_value');
  
  if (paid > 0 && paid < total) {
    remainingDiv.style.display = 'block';
    remainingValue.textContent = remaining.toFixed(2).replace(/\d(?=(\d{3})+\.)/g, '$& ');
  } else {
    remainingDiv.style.display = 'none';
  }
}
</script>


</body>
</html>
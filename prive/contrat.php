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
function getContractNumber($conn, $reservationId) {
    // Check if this reservation already has a contract number
    $stmt = $conn->prepare("SELECT document_number FROM document_numbers WHERE reservation_id = ? AND document_type = 'contrat' LIMIT 1");
    $stmt->execute([$reservationId]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        return $existing['document_number'];
    }
    
    // Get the starting number and prefix from company settings
    $companyStmt = $conn->prepare("SELECT contrat_number_start, contrat_prefix FROM config LIMIT 1");
    $companyStmt->execute();
    $company = $companyStmt->fetch(PDO::FETCH_ASSOC);
    $startNumber = $company['contrat_number_start'] ?? 1;
    $prefix = $company['contrat_prefix'] ?? '';
    
    // Find the highest existing contract number (extract just the numeric part)
    $maxStmt = $conn->prepare("SELECT MAX(CAST(SUBSTRING_INDEX(document_number, '/', -1) AS UNSIGNED)) as max_num FROM document_numbers WHERE document_type = 'contrat'");
    $maxStmt->execute();
    $maxResult = $maxStmt->fetch(PDO::FETCH_ASSOC);
    $maxNum = $maxResult['max_num'] ?? 0;
    
    // Use the higher of: (max existing number + 1) or (start number)
    $nextNumber = max($maxNum + 1, $startNumber);
    
    // Format with optional prefix: PREFIX-YYYY/NNNN (e.g., CT-2025/0001 or 2025/0001)
    $contractNumber = '';
    if (!empty($prefix)) {
        $contractNumber = strtoupper($prefix) . '-';
    }
    $contractNumber .=   str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    
    // Save this contract number
    $insertStmt = $conn->prepare("INSERT INTO document_numbers (reservation_id, document_type, document_number) VALUES (?, 'contrat', ?)");
    $insertStmt->execute([$reservationId, $contractNumber]);
    
    return $contractNumber;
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
$sotmt = $conn->prepare("
    SELECT * 
    FROM societe 
    WHERE id_reservation = ? 
    LIMIT 1
");
$sotmt->execute([$id]);
$my_societe = $sotmt->fetch(PDO::FETCH_ASSOC);
// fetch reservation
$resStmt = $conn->prepare("SELECT * FROM reservation WHERE id = ? LIMIT 1");
$resStmt->execute([$id]);
$reservation = $resStmt->fetch(PDO::FETCH_ASSOC);
if (!$reservation) die("Réservation introuvable.");

$contractNumber = getContractNumber($conn, $id);

// fetch client
$client = null;
if (!empty($reservation['client_id'])) {
    $cStmt = $conn->prepare("SELECT * FROM client WHERE id = ? LIMIT 1");
    $cStmt->execute([$reservation['client_id']]);
    $client = $cStmt->fetch(PDO::FETCH_ASSOC);
}

$logement = null;
if (!empty($reservation['logement_id'])) {
    $lStmt = $conn->prepare("SELECT * FROM logement WHERE id = ? LIMIT 1");
    $lStmt->execute([$reservation['logement_id']]);
    $logement = $lStmt->fetch(PDO::FETCH_ASSOC);
}
// fetch societe (prefer reservation.id_societe then client's)
$societe = null;
$socId = $reservation['id_societe'] ?? ($client['id_societe'] ?? null);
if ($socId) {
    $sStmt = $conn->prepare("SELECT * FROM societe WHERE id = ? LIMIT 1");
    $sStmt->execute([$socId]);
    $societe = $sStmt->fetch(PDO::FETCH_ASSOC);
}

$voiture = null;
if (!empty($reservation['voiture_id'])) {
    $vStmt = $conn->prepare("SELECT * FROM societe WHERE id = ? LIMIT 1
");
    $vStmt->execute([$reservation['voiture_id']]);
    $voiture = $vStmt->fetch(PDO::FETCH_ASSOC);
}
// fetch voiture & module / price
$voiture = null;
if (!empty($reservation['voiture_id'])) {
    $vStmt = $conn->prepare("
        SELECT v.*, m.prix as module_prix, m.module_name, m.marque
        FROM voiture v
        LEFT JOIN module m ON v.module_id = m.id
        WHERE v.id = ? LIMIT 1
    ");
    $vStmt->execute([$reservation['voiture_id']]);
    $voiture = $vStmt->fetch(PDO::FETCH_ASSOC);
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
$unitPrice = '-';
if (!empty($voiture['module_prix'])) $unitPrice = number_format((float)$voiture['module_prix'], 2, '.', ' ');
elseif (!empty($reservation['prix'])) $unitPrice = number_format((float)$reservation['prix'], 2, '.', ' ');

$tvaRate = !empty($companyInfo['tva_rate']) ? (float)$companyInfo['tva_rate'] / 100 : 0.20;
$penaliteRetard = !empty($companyInfo['penalite_retard']) ? $companyInfo['penalite_retard'] : 200;

$montantHT = $tva = $montantTTC = '-';
if ($unitPrice !== '-' && is_numeric($unitPrice) && is_numeric($days)) {
    $montantHT_val = (float)$unitPrice * (int)$days;
    $tva_val = $montantHT_val * $tvaRate;
    $montantTTC_val = $montantHT_val + $tva_val;
    $montantHT  = number_format($montantHT_val, 2, '.', ' ');
    $tva        = number_format($tva_val, 2, '.', ' ');
    $montantTTC = number_format($montantTTC_val, 2, '.', ' ');
}

// status
$status = $reservation['status'] ?? 'en_attente';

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
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contrat de Location d'Appartement</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Times New Roman', Times, serif;
            background: #f5f5f5;
            padding: 20px;
        }

        .page-wrapper {
            max-width: 210mm;
            margin: 0 auto;
            background: white;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }

        .contract {
            background: white;
            padding: 40px;
        }

        /* Header professionnel */
        .header {
            border-bottom: 3px solid #1a237e;
            padding-bottom: 20px;
            margin-bottom: 30px;
            display: grid;
            grid-template-columns: 120px 1fr;
            gap: 20px;
            align-items: start;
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

        /* Titre du contrat */
        .contract-title {
            text-align: center;
            margin: 40px 0 30px 0;
            padding: 20px;
            background: #1a237e;
            color: white;
        }

        .contract-title h1 {
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .contract-number {
            text-align: right;
            font-size: 13px;
            color: #666;
            margin-bottom: 20px;
            font-weight: bold;
        }

        /* Sections du contrat */
        .section {
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: white;
            background: #1a237e;
            padding: 10px 15px;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px 30px;
            padding: 15px;
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            margin-bottom: 15px;
        }

        .info-item {
            font-size: 12px;
            line-height: 1.8;
        }

        .info-label {
            font-weight: bold;
            color: #1a237e;
            display: inline-block;
            min-width: 140px;
        }

        .info-value {
            color: #333;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        /* Articles du contrat */
        .articles {
            margin: 30px 0;
        }

        .article {
            margin-bottom: 20px;
            text-align: justify;
            line-height: 1.8;
            font-size: 12px;
        }

        .article-title {
            font-weight: bold;
            color: #1a237e;
            margin-bottom: 8px;
            font-size: 13px;
        }

        .article-content {
            color: #333;
            text-indent: 30px;
        }

        /* Signatures */
        .signatures {
            margin-top: 60px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
        }

        .signature-block {
            text-align: center;
        }

        .signature-title {
            font-weight: bold;
            color: #1a237e;
            margin-bottom: 10px;
            font-size: 13px;
            text-transform: uppercase;
        }

        .signature-info {
            font-size: 11px;
            color: #666;
            margin-bottom: 60px;
            line-height: 1.6;
        }

        .signature-line {
            border-top: 2px solid #333;
            padding-top: 8px;
            font-size: 11px;
            color: #666;
            font-style: italic;
        }

        /* Footer */
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #1a237e;
            text-align: center;
            font-size: 10px;
            color: #666;
        }

        /* Bouton de téléchargement */
        .download-section {
            text-align: center;
            padding: 30px;
            background: #f8f9fa;
        }

        .btn-download {
            background: #1a237e;
            color: white;
            border: none;
            padding: 15px 50px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-download:hover {
            background: #0d1654;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(26, 35, 126, 0.3);
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }
            .download-section {
                display: none;
            }
            .page-wrapper {
                box-shadow: none;
            }
        }

        @media (max-width: 768px) {
            .contract {
                padding: 20px;
            }
            .header {
                grid-template-columns: 1fr;
            }
            .info-grid,
            .signatures {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <div class="contract" id="contract-content">
            <!-- Header avec logo et informations société -->
            <div class="header">
                <div class="logo-section">
                   <?php if ($companyLogo): ?>
                <img src="<?= htmlspecialchars($companyLogo) ?>" alt="<?= htmlspecialchars($companyName) ?>" class="logo-section">
            <?php else: ?>
                <h2 style="color:#003366"><?= htmlspecialchars($companyName) ?></h2>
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

            <div class="contract-number">
                Contrat N° : <?= htmlspecialchars($contractNumber) ?>
            </div>

            <div class="contract-title">
                <h1>Contrat de Location d'Appartement</h1>
            </div>

            
         <?php if (isset($reservation['avec_societe']) && $reservation['avec_societe'] == 1): ?>
             <div class="section">
                <div class="section-title">Le Locataire</div>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Nom  :</span>
                        <span class="info-value"><?= htmlspecialchars($my_societe['nom_societe'] ?? '') ?> </span>
                    </div>
                    
                    <div class="info-item full-width">
                        <span class="info-label">Adresse actuelle :</span>
                        <span class="info-value"><?= htmlspecialchars($my_societe['adresse'] ?? '') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Téléphone :</span>
                        <span class="info-value"><?= htmlspecialchars($my_societe['telephone'] ?? '') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email :</span>
                        <span class="info-value"><?= htmlspecialchars($my_societe['email'] ?? '') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">RC :</span>
                        <span class="info-value"><?= htmlspecialchars($my_societe['rc'] ?? '') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">FI :</span>
                        <span class="info-value"><?= htmlspecialchars($my_societe['if_fiscal'] ?? '') ?></span>
                    </div>
                    
                </div>
            </div>
              <?php else: ?>
    <!-- Locataire = Société -->
            <!-- Informations du Locataire -->
            <div class="section">
                <div class="section-title">Le Locataire</div>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Nom complet :</span>
                        <span class="info-value"><?= htmlspecialchars($client['prenom'] ?? '') ?> <?= htmlspecialchars($client['nom'] ?? '') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">CIN :</span>
                        <span class="info-value"><?= htmlspecialchars($client['cin'] ?? '') ?></span>
                    </div>
                    <div class="info-item full-width">
                        <span class="info-label">Adresse actuelle :</span>
                        <span class="info-value"><?= htmlspecialchars($client['adresse'] ?? '') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Téléphone :</span>
                        <span class="info-value"><?= htmlspecialchars($client['telephone'] ?? '') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Email :</span>
                        <span class="info-value"><?= htmlspecialchars($client['email'] ?? '') ?></span>
                    </div>
                    
                </div>
            </div>
<?php endif; ?>
            <!-- Informations de l'Appartement -->
            <div class="section">
                <div class="section-title">Désignation de l'Appartement</div>
                <div class="info-grid">
                    <div class="info-item full-width">
                        <span class="info-label">Adresse :</span>
                        <span class="info-value"><?= htmlspecialchars($logement['adresse'] ?? '') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Numéro d'appartement :</span>
                        <span class="info-value"><?= htmlspecialchars($logement['id'] ?? '') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Étage :</span>
                        <span class="info-value"><?= htmlspecialchars($logement['etage'] ?? '0') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Surface habitable :</span>
                        <span class="info-value"><?= htmlspecialchars($logement['surface'] ?? '') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Nombre de pièces :</span>
                        <span class="info-value">Chambres: <?= htmlspecialchars($logement['chambres'] ?? '') ?>, salons: <?= htmlspecialchars($logement['salons'] ?? '') ?></span>
                    </div>
                    <div class="info-item full-width">
                        <span class="info-label">Équipements :</span>
                        <span class="info-value"><?= htmlspecialchars($logement['equipements'] ?? '') ?></span>
                    </div>
                   
                </div>
            </div>

            <!-- Conditions Financières -->
            

            <!-- Durée du Bail -->
            <div class="section">
                <div class="section-title">Durée du Bail</div>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Date de début :</span>
                        <span class="info-value"><?= htmlspecialchars($reservation['date_depart'] ?? '') ?> - <?= htmlspecialchars($reservation['date_sortie'] ?? '') ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Date de fin :</span>
                        <span class="info-value"><?= htmlspecialchars($reservation['date_sortie'] ?? '') ?></span>
                    </div>
                    <div class="info-item full-width">
                        <span class="info-label">Durée :</span>
                        <span class="info-value"><?= htmlspecialchars($days) ?> jours </span>
                    </div>
                </div>
            </div>

            <!-- Articles du Contrat -->
            

            <!-- Signatures -->
            <div class="signatures">
                <div class="signature-block">
                    <div class="signature-title">l’agent</div>
                    <div class="signature-info">
                        <?= htmlspecialchars($companyName) ?><br>
                        Fait à <?= htmlspecialchars($logement['ville'] ?? '') ?>
                    </div>
                    <div class="signature-line">Signature et cachet</div>
                </div>
                <div class="signature-block">
                    <div class="signature-title">Le Locataire</div>

                    <div class="signature-info">
                         <?php if (isset($reservation['avec_societe']) && $reservation['avec_societe'] == 1): ?>
                            <?= htmlspecialchars($my_societe['nom_societe'] ?? '') ?><br>
                           <?php else: ?> 
                        <?= htmlspecialchars($client['prenom'] ?? '') ?> <?= htmlspecialchars($client['nom'] ?? '') ?><br>
                        <?php endif; ?>
                       Fait à <?= htmlspecialchars($logement['ville'] ?? '') ?>
                    </div>
                    <div class="signature-line">Lu et approuvé, signature</div>
                </div>
            </div>

            <div class="footer">
                <strong>Document généré le <?= date('d/m/Y') ?> - Contrat conforme à la législation marocaine en vigueur</strong>
            </div>
        </div>

        <div class="download-section">
            <button class="btn-download" onclick="window.print()">
                🖨️ Imprimer / Télécharger PDF
            </button>
        </div>
    </div>

    <script>
        function downloadPDF() {
            const element = document.getElementById('contract-content');
            const btn = document.querySelector('.btn-download');
            
            btn.textContent = '⏳ Génération en cours...';
            btn.disabled = true;
            
            const opt = {
                margin: [10, 10, 10, 10],
                filename: 'Contrat_Location_2025-001.pdf',
                image: { type: 'jpeg', quality: 0.98 },
                html2canvas: { scale: 2, useCORS: true },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };
            
            html2pdf().set(opt).from(element).save().then(() => {
                btn.textContent = '✅ PDF Téléchargé avec succès !';
                setTimeout(() => {
                    btn.textContent = '📄 Télécharger le Contrat en PDF';
                    btn.disabled = false;
                }, 3000);
            }).catch(err => {
                console.error('Erreur:', err);
                btn.textContent = '❌ Erreur - Réessayer';
                btn.disabled = false;
            });
        }
    </script>
</body>
</html>
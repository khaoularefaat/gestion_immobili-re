<?php
session_start();
include '../backend/db.php';

// Only admin or sup_admin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin'])) {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    die("ID de paie invalide.");
}

// Récupérer les données de salaire
$salaireStmt = $conn->prepare("SELECT * FROM salaire WHERE id = ? LIMIT 1");
$salaireStmt->execute([$id]);
$salaire = $salaireStmt->fetch(PDO::FETCH_ASSOC);

if (!$salaire) {
    die("Salaire non trouvé.");
}

// Récupérer les données de l'employé
$employee = null;
if (!empty($salaire['employee_id'])) {
    $employeeStmt = $conn->prepare("SELECT * FROM employee WHERE id = ? LIMIT 1");
    $employeeStmt->execute([$salaire['employee_id']]);
    $employee = $employeeStmt->fetch(PDO::FETCH_ASSOC);
}

// Récupérer les taux de taxe
$taxeStmt = $conn->prepare("SELECT * FROM taxe WHERE id_salaire = ? LIMIT 1");
$taxeStmt->execute([$id]);
$taxe = $taxeStmt->fetch(PDO::FETCH_ASSOC);

// Calculs
$salaire_jour = floatval($salaire['salaire_jour']);
$prime = floatval($salaire['prime']);
$avantage_nature = floatval($salaire['avantage_nature']);
$avance = floatval($salaire['avance']);
$pret = floatval($salaire['pret']);



// Récupérer les taux
$taux_cnss = $taxe ? floatval($taxe['taux_cnss']) : 4.48;
$taux_prime_ancienete = $taxe ? floatval($taxe['taux_prime_ancienete']) : 0;
$taux_retraite_cimr = $taxe ? floatval($taxe['taux_retraite_cimr']) : 0;
$taux_amo = $taxe ? floatval($taxe['taux_amo']) : 2.26;
$taux_igr = $taxe ? floatval($taxe['taux_prelevement_igr']) : 10.00;


// Nombre de jours travaillés (à ajuster selon vos besoins, ici 26 jours par défaut)
$nb_jours = $salaire['jours_travailles'];
$salaire_base = $salaire_jour * $nb_jours;
$salaire_base_total = ($salaire_jour * $nb_jours) + $taux_prime_ancienete;



// Salaire brut
$salaire_brut = $salaire_base_total + $prime;
// Calcul des retenues
$cotisation_cnss = $salaire_brut * ($taux_cnss / 100);
$retraite_cimr = $salaire_brut * ($taux_retraite_cimr / 100);
$amo = $salaire_brut * ($taux_amo / 100);

// Calcul du revenu imposable (salaire brut - cotisations sociales)
$revenu_imposable = $salaire_brut - $cotisation_cnss - $retraite_cimr - $amo;
$prelevement_igr = $revenu_imposable * ($taux_igr / 100);

// Total des retenues
$total_retenues = $cotisation_cnss + $retraite_cimr + $amo + $prelevement_igr + $avantage_nature + $avance + $pret;

// Net à payer
$net_a_payer = $salaire_brut - $total_retenues;

// Formater les nombres
function formatMontant($montant) {
    return number_format($montant, 2, ',', ' ');
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
     <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700&display=swap" rel="stylesheet">
   
    <title>Bulletin de Paie</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            background-color: #f5f5f5;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background-color: white;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        table:first-of-type {
            margin-bottom: 5px;
        }

        th, td {
            border: 1px solid #333;
            padding: 6px;
            text-align: left;
            font-size: 13px;
        }

        th {
            background-color: #fff;
            font-weight: bold;
            text-align: center;
        }

        .header-row th {
            background-color: #fff;
            font-weight: bold;
        }

        .data-cell {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .label-cell {
            padding-left: 15px;
        }

        .total-row {
            font-weight: bold;
        }

        .net-payer {
            text-align: right;
            font-weight: bold;
            padding-right: 10px;
        }

        .amount {
            text-align: right;
            font-weight: bold;
            font-size: 1.1em;
        }

        .print-button {
            margin: 20px 0;
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            cursor: pointer;
            font-size: 16px;
        }

        @media print {
            .print-button {
                display: none;
            }
            body {
                padding: 0;
                background-color: white;
            }
        }
        .btn-secondary {
            background: #11698E;
            color: white;
        }

        .btn-secondary:hover {
            background: #19456B;
        }
         .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }
    </style>
</head>
<body>
    <div class="container">
        <div style="height: 50px;">

        <a href="salaire.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
        <button  onclick="window.print()" class="btn btn-secondary" style="background: #16C79A;"> <i class="fas fa-print"></i>Imprimer</button>
    </div>
        <table>
            <thead>
                <tr class="header-row">
                    <th colspan="2">NOM-PRENOM</th>
                    <th colspan="4">QUALIFICATION</th>
                    <th colspan="2">MENS/HORAIRE</th>
                    <th colspan="2">MATRICULE</th>
                </tr>
                <tr class="header-row">
                    <th colspan="2"><?= htmlspecialchars($employee['nom'] ?? 'N/A') ?></th>
                    <th colspan="4"><?= htmlspecialchars($employee['poste'] ?? '') ?></th>
                    <th colspan="2"></th>
                    <th colspan="2"><?= htmlspecialchars($employee['matricule'] ?? 'N/A') ?></th>
                </tr>
                <tr>
                    <th>DATE EMBAUCHE</th>
                    <th>N°CIMR</th>
                    <th>N°CNSS</th>
                    <th>NAISSANCE</th>
                    <th>SF</th>
                    <th>DEDUCT</th>
                    <th>SALAIRE/JOUR</th>
                    <th colspan="4">PERIODE DE PAIE</th>
                </tr>
                <tr>
                    <td class="center"><?= htmlspecialchars($employee['date_embauche'] ?? 'N/A') ?></td>
                    <td class="center"><?= htmlspecialchars($employee['n_cirm'] ?? 'N/A') ?></td>
                    <td class="center"><?= htmlspecialchars($employee['matricule'] ?? 'N/A') ?></td>
                    <td class="center"><?= htmlspecialchars($employee['date_naissance'] ?? 'N/A') ?></td>
                    <td class="center"><?= htmlspecialchars($employee['sf'] ?? '0') ?></td>
                    <td class="center">0</td>
                    <td class="data-cell"><?= formatMontant($salaire_jour) ?></td>
                    <td class="center" colspan="4"><?= htmlspecialchars($salaire['date_salaire']) ?></td>
                </tr>
            </thead>
        </table>

        <table>
            <thead>
                <tr class="header-row">
                    <th>C.PAIE</th>
                    <th>LIBELLE</th>
                    <th>BASE/NOMBRE</th>
                    <th>TAUX</th>
                    <th>A PAYER</th>
                    <th>A RETENIR</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td></td>
                    <td class="label-cell">SALAIRE DE BASE</td>
                    <td class="data-cell"><?= formatMontant($salaire_jour) ?></td>
                    <td class="data-cell"></td>
                    
                    <td class="data-cell"><?= formatMontant($salaire_base) ?></td>
                    <td></td>
                </tr>
                <tr>
                    <td></td>
                    <td class="label-cell">PRIME D'ANCIENETE</td>
                    <td class="data-cell"><?= formatMontant($salaire_base) ?></td>
                    <td class="data-cell"><?= formatMontant($taux_prime_ancienete) ?>%</td>
                    <td class="data-cell"><?= formatMontant($salaire_base_total) ?></td>
                    <td></td>
                </tr>
                <tr>
                    <td></td>
                    <td class="label-cell">PRIME</td>
                    <td></td>
                    <td></td>
                    <td class="data-cell"><?= $prime > 0 ? formatMontant($prime) : '-' ?></td>
                    <td></td>
                </tr>
                <tr>
                    <td></td>
                    <td class="label-cell"><strong>SALAIRE BRUT</strong></td>
                    <td></td>
                    <td></td>
                    <td class="data-cell"><strong><?= formatMontant($salaire_brut) ?></strong></td>
                    <td></td>
                </tr>
                <tr>
                    <td></td>
                    <td class="label-cell">COTISATION CNSS</td>
                    <td class="data-cell"><?= formatMontant($salaire_brut) ?></td>
                    <td class="data-cell"><?= formatMontant($taux_cnss) ?>%</td>
                    <td></td>
                    <td class="data-cell"><?= formatMontant($cotisation_cnss) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td class="label-cell">RETRAITE CIMR</td>
                    <td class="data-cell"><?= formatMontant($salaire_brut) ?></td>
                    <td class="data-cell"><?= $taux_retraite_cimr > 0 ? formatMontant($taux_retraite_cimr) . '%' : '-' ?></td>
                    <td></td>
                    <td class="data-cell"><?= $retraite_cimr > 0 ? formatMontant($retraite_cimr) : '-' ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td class="label-cell">AMO</td>
                    <td class="data-cell"><?= formatMontant($salaire_brut) ?></td>
                    <td class="data-cell"><?= formatMontant($taux_amo) ?>%</td>
                    <td></td>
                    <td class="data-cell"><?= formatMontant($amo) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td class="label-cell">PRELEVEMENT IGR</td>
                    <td class="data-cell"><?= formatMontant($revenu_imposable) ?></td>
                    <td class="data-cell"><?= formatMontant($taux_igr) ?>%</td>
                    <td></td>
                    <td class="data-cell"><?= formatMontant($prelevement_igr) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td class="label-cell">AVANTAGE EN NATURE</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td class="data-cell"><?= $avantage_nature > 0 ? formatMontant($avantage_nature) : '-' ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td class="label-cell">AVANCE</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td class="data-cell"><?= $avance > 0 ? formatMontant($avance) : '-' ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td class="label-cell">PRÊT</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td class="data-cell"><?= $pret > 0 ? formatMontant($pret) : '-' ?></td>
                </tr>
                <tr>
                    <td colspan="6" style="height: 20px;"></td>
                </tr>
                
                <tr>
                    <td colspan="6" style="height: 20px;"></td>
                </tr>
                <tr>
                    <td colspan="4"></td>
                    <td class="net-payer">NET A PAYER</td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="4"></td>
                    <td class="amount"><?= formatMontant($net_a_payer) ?></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
</body>
</html>
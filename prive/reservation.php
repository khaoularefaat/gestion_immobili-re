<?php
session_start();
include '../backend/db.php';

// Only allow logged-in users with one of the roles
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], [ 'admin', 'commercial'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'];
// Gestion des actions sur les réservations
if (isset($_GET['action']) && isset($_GET['id'])) {
    $reservation_id = $_GET['id'];
    $action = $_GET['action'];
    
    if ($action === 'confirmer') {
        $stmt = $conn->prepare("UPDATE reservation SET statut='confirmee' WHERE id=?");
        $stmt->execute([$reservation_id]);
    } elseif ($action === 'annuler') {
        $stmt = $conn->prepare("UPDATE reservation SET statut='annulee' WHERE id=?");
        $stmt->execute([$reservation_id]);
    }
    
    header("Location: reservation.php");
    exit;
}

// Récupération des paramètres de recherche
$search_nom = isset($_GET['search_nom']) ? $_GET['search_nom'] : '';
$search_pour = isset($_GET['search_pour']) ? $_GET['search_pour'] : '';
$search_logement = isset($_GET['search_logement']) ? $_GET['search_logement'] : '';

// Construction de la requête SQL avec filtres et jointure avec société
$sql = "SELECT 
    r.id,
    r.date_depart,
    r.date_sortie,
    r.statut,
    r.n_adultes,
    r.n_enfants,
    r.avec_societe,
    CONCAT(c.nom, ' ', c.prenom) as nom_complet,
    c.cin,
    c.telephone,
    l.nom as nom_logement,
    l.prix_nuit,
    DATEDIFF(r.date_sortie, r.date_depart) AS nb_nuits,
    (DATEDIFF(r.date_sortie, r.date_depart) * l.prix_nuit) AS total,
    s.nom_societe,
    s.rc,
    s.ice,
    s.if_fiscal
FROM reservation r
INNER JOIN client c ON r.client_id = c.id
INNER JOIN logement l ON r.logement_id = l.id
LEFT JOIN societe s ON r.id = s.id_reservation
WHERE 1=1";

// Ajout des conditions de recherche
if (!empty($search_nom)) {
    $sql .= " AND CONCAT(c.nom, ' ', c.prenom) LIKE :search_nom";
}

if (!empty($search_logement)) {
    $sql .= " AND l.nom LIKE :search_logement";
}

$sql .= " ORDER BY r.id DESC";

$stmt = $conn->prepare($sql);

// Binding des paramètres
if (!empty($search_nom)) {
    $stmt->bindValue(':search_nom', '%' . $search_nom . '%', PDO::PARAM_STR);
}
if (!empty($search_logement)) {
    $stmt->bindValue(':search_logement', '%' . $search_logement . '%', PDO::PARAM_STR);
}

$stmt->execute();
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion Réservations</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="style2.css">
    <style>
        .search-section {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .search-section h3 {
            margin: 0 0 20px 0;
            color: #2c3e50;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .search-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .search-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .search-group label {
            font-weight: 600;
            color: #555;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .search-group input,
        .search-group select {
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .search-group input:focus,
        .search-group select:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }
        
        .search-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        .btn-search,
        .btn-reset {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        
        .btn-search {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
        }
        
        .btn-search:hover {
            background: linear-gradient(135deg, #2980b9 0%, #21618c 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }
        
        .btn-reset {
            background: #ecf0f1;
            color: #555;
        }
        
        .btn-reset:hover {
            background: #bdc3c7;
        }
        
        .results-info {
            padding: 15px;
            background: #e8f4f8;
            border-left: 4px solid #3498db;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .results-info p {
            margin: 0;
            color: #2c3e50;
            font-weight: 600;
        }
        
        .btn-doc {
            padding: 8px 16px;
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 0.9rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-doc:hover {
            background: linear-gradient(135deg, #2980b9 0%, #21618c 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
        }

        .btn-doc i {
            font-size: 1rem;
        }
    </style>
</head>

<body>

<header>
    <div class="header-top">
        <div class="logo-section">
            <div class="logo-icon">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="logo-text">
                <h1>Gestion Réservations</h1>
                <p>Système de gestion des réservations</p>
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
    <!-- Section de recherche -->
    <div class="search-section">
        <h3>
            <i class="fas fa-search"></i>
            Rechercher des réservations
        </h3>
        
        <form method="GET" action="reservation.php">
            <div class="search-grid">
                <div class="search-group">
                    <label>
                        <i class="fas fa-user"></i>
                        Nom Complet du Client
                    </label>
                    <input type="text" 
                           name="search_nom" 
                           placeholder="Ex: Ahmed Alami"
                           value="<?= htmlspecialchars($search_nom) ?>">
                </div>
                
                <div class="search-group">
                    <label>
                        <i class="fas fa-home"></i>
                        Nom du Logement
                    </label>
                    <input type="text" 
                           name="search_logement" 
                           placeholder="Ex: Villa Marina"
                           value="<?= htmlspecialchars($search_logement) ?>">
                </div>
            </div>
            
            <div class="search-buttons">
                <button type="button" class="btn-reset" onclick="window.location.href='reservation.php'">
                    <i class="fas fa-redo"></i>
                    Réinitialiser
                </button>
                <button type="submit" class="btn-search">
                    <i class="fas fa-search"></i>
                    Rechercher
                </button>
            </div>
        </form>
    </div>

    <?php if (!empty($search_nom) || !empty($search_pour) || !empty($search_logement)): ?>
    <div class="results-info">
        <p>
            <i class="fas fa-info-circle"></i>
            <?= count($reservations) ?> résultat(s) trouvé(s)
        </p>
    </div>
    <?php endif; ?>

    <!-- Tableau des réservations -->
    <div class="table-card">
        <h2>
            <i class="fas fa-clipboard-list"></i>
            Liste des Réservations
        </h2>
        
        <?php if (empty($reservations)): ?>
            <div style="padding: 40px; text-align: center; color: #777;">
                <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.3;"></i>
                <p style="font-size: 1.1rem;">Aucune réservation trouvée</p>
            </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th><i class="fas fa-hashtag"></i> ID</th>
                    <th><i class="fas fa-user"></i> Nom Complet</th>
                    <th><i class="fas fa-id-card"></i> CIN</th>
                    <th><i class="fas fa-phone"></i> Téléphone</th>
                    <th><i class="fas fa-home"></i> Nom Logement</th>
                    <th><i class="fas fa-building"></i> Nom Société</th>
                    <th><i class="fas fa-file-alt"></i> IF</th>
                    <th><i class="fas fa-registered"></i> RC</th>
                    <th><i class="fas fa-barcode"></i> ICE</th>
                    <th><i class="fas fa-calendar-alt"></i> Date Départ</th>
                    <th><i class="fas fa-calendar-alt"></i> Date Sortie</th>
                    <th><i class="fas fa-money-bill"></i> Prix par nuit</th>
                    <th><i class="fas fa-users"></i> Adultes</th>
                    <th><i class="fas fa-child"></i> Enfants</th>
                    <th><i class="fas fa-dollar-sign"></i> Total</th>
                    <th><i class="fas fa-info-circle"></i> Statut</th>
                    <th><i class="fas fa-wrench"></i> Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $r): ?>
                <tr>
                    <td><strong>#<?= $r['id'] ?></strong></td>
                    <td><?= htmlspecialchars($r['nom_complet']) ?></td>
                    <td><?= htmlspecialchars($r['cin']) ?></td>
                    <td><?= htmlspecialchars($r['telephone']) ?></td>
                    <td><?= htmlspecialchars($r['nom_logement']) ?></td>
                    <td><?= $r['avec_societe'] == 1 && !empty($r['nom_societe']) ? htmlspecialchars($r['nom_societe']) : '-' ?></td>
                    <td><?= $r['avec_societe'] == 1 && !empty($r['if_fiscal']) ? htmlspecialchars($r['if_fiscal']) : '-' ?></td>
                    <td><?= $r['avec_societe'] == 1 && !empty($r['rc']) ? htmlspecialchars($r['rc']) : '-' ?></td>
                    <td><?= $r['avec_societe'] == 1 && !empty($r['ice']) ? htmlspecialchars($r['ice']) : '-' ?></td>
                    <td><?= $r['date_depart'] ? date('d/m/Y', strtotime($r['date_depart'])) : '-' ?></td>
                    <td><?= $r['date_sortie'] ? date('d/m/Y', strtotime($r['date_sortie'])) : '-' ?></td>
                    <td><?= htmlspecialchars($r['prix_nuit']) ?></td>
                    <td><?= $r['n_adultes'] ?? '-' ?></td>
                    <td><?= $r['n_enfants'] ?? '-' ?></td>
                    <td><strong><?= number_format($r['total'], 2) ?> DH</strong></td>
                    <td>
                        <?php if ($r['statut'] === 'confirmee'): ?>
                            <span class="status status-en_cours">
                                <i class="fas fa-check-circle"></i> Confirmée
                            </span>
                        <?php elseif ($r['statut'] === 'en_attente'): ?>
                            <span class="status status-en_attente">
                                <i class="fas fa-clock"></i> En attente
                            </span>
                        <?php else: ?>
                            <span class="status status-annulee">
                                <i class="fas fa-times-circle"></i> Annulée
                            </span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($r['statut'] === 'en_attente'): ?>
                            <div class="actions">
                                <a href="reservation.php?action=confirmer&id=<?= $r['id'] ?>" 
                                   class="btn-icon btn-edit" 
                                   title="Accepter"
                                   onclick="return confirm('Voulez-vous confirmer cette réservation ?')">
                                    <i class="fas fa-check"></i>
                                </a>
                                <a href="reservation.php?action=annuler&id=<?= $r['id'] ?>" 
                                   class="btn-icon btn-delete" 
                                   title="Annuler"
                                   onclick="return confirm('Voulez-vous annuler cette réservation ?')">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                        <?php elseif ($r['statut'] === 'confirmee'): ?>
                            <div class="actions">
                                <a href="facture.php?id=<?= $r['id'] ?>" 
                                   class="btn-doc" 
                                   title="Voir la facture"
                                   target="_blank">
                                    <i class="fas fa-file-invoice"></i> Facture
                                </a>
                                <a href="contrat.php?id=<?= $r['id'] ?>" 
                                   class="btn-doc" 
                                   title="Voir le contrat"
                                   target="_blank">
                                    <i class="fas fa-file-contract"></i> Contrat
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="actions">
                                -
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
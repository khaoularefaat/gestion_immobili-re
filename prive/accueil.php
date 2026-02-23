<?php
session_start();
include '../backend/db.php';

$allowedRoles = ['sup_admin', 'admin', 'commercial', 'maintenance'];

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || !in_array($_SESSION['role'], $allowedRoles)) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'];
$username = htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8');


function getStatCount($conn, $query) {
    try {
        $stmt = $conn->prepare($query);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Erreur statistique : " . $e->getMessage());
        return 0;
    }
}

/**
 * Calcule le chiffre d'affaires avec gestion des erreurs
 */
function getRevenue($conn, $whereClause = '') {
    try {
        $sql = "
            SELECT COALESCE(SUM(DATEDIFF(r.date_sortie, r.date_depart) * l.prix_nuit), 0) 
            FROM reservation r 
            INNER JOIN logement l ON r.logement_id = l.id 
            WHERE r.statut = :statut
        ";
        
        if ($whereClause) {
            $sql .= " AND " . $whereClause;
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->bindValue(':statut', 'confirmee', PDO::PARAM_STR);
        $stmt->execute();
        return (float) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Erreur calcul CA : " . $e->getMessage());
        return 0.0;
    }
}

/**
 * Calcule les dépenses totales (depense + salaires)
 */
function getTotalExpenses($conn, $whereClause = '') {
    try {
        // Calcul des salaires
        $sqlSalaire = "
            SELECT COALESCE(SUM(
                (s.salaire_jour * s.jours_travailles) 
                + s.prime 
                + s.avantage_nature 
                
            ), 0) 
            FROM salaire s 
            LEFT JOIN taxe t ON s.id = t.id_salaire
            WHERE 1=1
        ";
        
        if ($whereClause) {
            $sqlSalaire .= " AND " . str_replace('date_depense', 's.date_salaire', $whereClause);
        }
        
        $stmtSalaire = $conn->prepare($sqlSalaire);
        $stmtSalaire->execute();
        $totalSalaires = (float) $stmtSalaire->fetchColumn();
        
        // Calcul des autres dépenses (si table depense existe)
        $sqlDepense = "SELECT COALESCE(SUM(montant), 0) FROM depense WHERE 1=1";
        
        if ($whereClause) {
            $sqlDepense .= " AND " . $whereClause;
        }
        
        try {
            $stmtDepense = $conn->prepare($sqlDepense);
            $stmtDepense->execute();
            $totalDepenses = (float) $stmtDepense->fetchColumn();
        } catch (PDOException $e) {
            // Si la table depense n'existe pas, on ignore
            $totalDepenses = 0;
        }
        
        return $totalSalaires + $totalDepenses;
        
    } catch (PDOException $e) {
        error_log("Erreur calcul dépenses : " . $e->getMessage());
        return 0.0;
    }
}

// ============================================================================
// RÉCUPÉRATION DES STATISTIQUES
// ============================================================================

// Statistiques de base
$totalClients = getStatCount($conn, "SELECT COUNT(*) FROM client");
$totalApp = getStatCount($conn, "SELECT COUNT(*) FROM logement");
$AppDisponible = getStatCount($conn, "SELECT COUNT(*) FROM logement WHERE status='disponible'");
$AppLouee = getStatCount($conn, "SELECT COUNT(*) FROM logement WHERE status='louee'");
$AppMaintenance = getStatCount($conn, "SELECT COUNT(*) FROM logement WHERE status='maintenance'");
$activeReservations = getStatCount($conn, "SELECT COUNT(*) FROM reservation WHERE statut='confirmee'");
$pendingReservations = getStatCount($conn, "SELECT COUNT(*) FROM reservation WHERE statut='en_attente'");

// Dates pour les calculs
$currentYear = date('Y');
$currentMonth = date('Y-m');

// Chiffres d'affaires
$yearRevenue = getRevenue($conn, "YEAR(r.date_depart) = " . $conn->quote($currentYear));
$monthRevenue = getRevenue($conn, "DATE_FORMAT(r.date_depart, '%Y-%m') = " . $conn->quote($currentMonth));

// Dépenses
$yearExpenses = getTotalExpenses($conn, "YEAR(date_depense) = " . $conn->quote($currentYear) . " OR YEAR(s.date_salaire) = " . $conn->quote($currentYear));
$monthExpenses = getTotalExpenses($conn, "DATE_FORMAT(date_depense, '%Y-%m') = " . $conn->quote($currentMonth) . " OR DATE_FORMAT(s.date_salaire, '%Y-%m') = " . $conn->quote($currentMonth));

// Formatage de la date du mois en français
setlocale(LC_TIME, 'fr_FR.UTF-8', 'fra');
$monthLabel = strftime('%B %Y', strtotime($currentMonth . '-01'));
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@300;400;600;700&family=Cormorant+Garamond:wght@600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --sand: #F5E7C6;
        --burnt-orange: #FF6D1F;
        --deep-charcoal: #1a1a1a;
        --warm-gray: #4a4a4a;
        --cream: #FFF8F0;
        --gold-accent: #D4A574;
        --soft-shadow: rgba(0, 0, 0, 0.08);
        --hover-shadow: rgba(255, 109, 31, 0.15);
    }
    
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body {
        font-family: 'Urbanist', sans-serif;
        background: linear-gradient(135deg, var(--sand) 0%, #efe0bf 100%);
        min-height: 100vh;
        padding: 0;
        position: relative;
        overflow-x: hidden;
    }
    
    body::before {
        content: '';
        position: fixed;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle at 30% 50%, rgba(255, 109, 31, 0.05) 0%, transparent 50%),
                    radial-gradient(circle at 70% 80%, rgba(212, 165, 116, 0.08) 0%, transparent 50%);
        pointer-events: none;
        animation: float 30s ease-in-out infinite;
    }
    
    @keyframes float {
        0%, 100% { transform: translate(0, 0) rotate(0deg); }
        33% { transform: translate(30px, -30px) rotate(1deg); }
        66% { transform: translate(-20px, 20px) rotate(-1deg); }
    }
    
    .container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 40px 60px;
        position: relative;
        z-index: 1;
    }
    
    /* Header */
    .header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 60px;
        animation: slideDown 0.6s ease-out;
    }
    
    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .header-content h1 {
        font-family: 'Cormorant Garamond', serif;
        font-size: 48px;
        font-weight: 700;
        color: var(--deep-charcoal);
        line-height: 1.2;
        margin-bottom: 8px;
        letter-spacing: -0.5px;
    }
    
    .header-content .role-badge {
        display: inline-block;
        padding: 6px 16px;
        background: var(--burnt-orange);
        color: white;
        font-size: 13px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 1px;
        border-radius: 20px;
        margin-top: 8px;
    }
    
    .logout-btn {
        background: var(--deep-charcoal);
        color: white;
        padding: 14px 32px;
        border-radius: 12px;
        text-decoration: none;
        font-weight: 600;
        font-size: 15px;
        letter-spacing: 0.3px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: 2px solid transparent;
        position: relative;
        overflow: hidden;
    }
    
    .logout-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: var(--burnt-orange);
        transition: left 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: -1;
    }
    
    .logout-btn:hover::before {
        left: 0;
    }
    
    .logout-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px var(--hover-shadow);
    }

    /* Section Financière */
    .financial-section {
        margin-bottom: 60px;
    }

    .section-title {
        font-family: 'Cormorant Garamond', serif;
        font-size: 32px;
        font-weight: 700;
        color: var(--deep-charcoal);
        margin-bottom: 30px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .revenue-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 24px;
        margin-bottom: 60px;
    }

    .revenue-card {
        background: var(--cream);
        padding: 32px;
        border-radius: 20px;
        position: relative;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid rgba(255, 109, 31, 0.1);
        animation: fadeInUp 0.6s ease-out backwards;
    }

    .revenue-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 4px;
        transform: scaleX(0);
        transform-origin: left;
        transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .revenue-card.year-revenue::before {
        background: linear-gradient(90deg, #667eea, #764ba2);
    }

    .revenue-card.month-revenue::before {
        background: linear-gradient(90deg, #f093fb, #f5576c);
    }

    .revenue-card.year-expenses::before {
        background: linear-gradient(90deg, #fa709a, #fee140);
    }

    .revenue-card.month-expenses::before {
        background: linear-gradient(90deg, #30cfd0, #330867);
    }

    .revenue-card:hover::before {
        transform: scaleX(1);
    }

    .revenue-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px var(--hover-shadow);
        border-color: var(--burnt-orange);
    }

    .revenue-icon {
        font-size: 48px;
        margin-bottom: 16px;
        display: block;
        filter: drop-shadow(0 2px 4px rgba(0,0,0,0.1));
    }

    .revenue-label {
        font-size: 14px;
        font-weight: 600;
        color: var(--warm-gray);
        text-transform: uppercase;
        letter-spacing: 1.2px;
        margin-bottom: 12px;
    }

    .revenue-amount {
        font-size: 36px;
        font-weight: 700;
        color: var(--burnt-orange);
        line-height: 1;
        margin-bottom: 8px;
    }

    .revenue-sublabel {
        font-size: 13px;
        color: var(--warm-gray);
        font-weight: 500;
    }
    
    /* Stats Grid */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 24px;
        margin-bottom: 60px;
    }
    
    .stat-card {
        background: var(--cream);
        padding: 32px;
        border-radius: 20px;
        position: relative;
        overflow: hidden;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid rgba(255, 109, 31, 0.1);
        animation: fadeInUp 0.6s ease-out backwards;
    }
    
    .stat-card:nth-child(1) { animation-delay: 0.1s; }
    .stat-card:nth-child(2) { animation-delay: 0.2s; }
    .stat-card:nth-child(3) { animation-delay: 0.3s; }
    .stat-card:nth-child(4) { animation-delay: 0.4s; }
    .stat-card:nth-child(5) { animation-delay: 0.5s; }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: linear-gradient(180deg, var(--burnt-orange), var(--gold-accent));
        transform: scaleY(0);
        transform-origin: bottom;
        transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .stat-card:hover::before {
        transform: scaleY(1);
        transform-origin: top;
    }
    
    .stat-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px var(--hover-shadow);
        border-color: var(--burnt-orange);
    }
    
    .stat-number {
        font-size: 56px;
        font-weight: 700;
        color: var(--burnt-orange);
        line-height: 1;
        margin-bottom: 12px;
        font-family: 'Urbanist', sans-serif;
    }
    
    .stat-label {
        font-size: 15px;
        font-weight: 600;
        color: var(--warm-gray);
        text-transform: uppercase;
        letter-spacing: 1.2px;
    }
    
    /* Action Buttons */
    .action-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 24px;
        animation: fadeInUp 0.6s ease-out 0.6s backwards;
    }
    
    .action-btn {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 32px;
        border-radius: 20px;
        text-decoration: none;
        font-weight: 600;
        font-size: 18px;
        color: white;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
        letter-spacing: 0.5px;
        box-shadow: 0 4px 15px var(--soft-shadow);
    }
    
    .action-btn::after {
        content: '→';
        position: absolute;
        right: 32px;
        font-size: 24px;
        opacity: 0;
        transform: translateX(-10px);
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .action-btn:hover::after {
        opacity: 1;
        transform: translateX(0);
    }
    
    .action-btn:hover {
        transform: translateX(8px) translateY(-4px);
        box-shadow: 0 12px 30px rgba(0, 0, 0, 0.15);
    }
    
    .btn-logements {
        background: linear-gradient(135deg, var(--burnt-orange) 0%, #ff8947 100%);
    }
    
    .btn-clients {
        background: linear-gradient(135deg, var(--deep-charcoal) 0%, #2d2d2d 100%);
    }
    
    .btn-reservations {
        background: linear-gradient(135deg, #FFB347 0%, #ffcc77 100%);
        color: var(--deep-charcoal);
    }
    
    .btn-maintenance {
        background: linear-gradient(135deg, #6A0572 0%, #8b1a91 100%);
    }

    /* Badge de notification */
    .notification-badge {
        position: absolute;
        top: 15px;
        right: 15px;
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: white;
        font-size: 16px;
        font-weight: 700;
        min-width: 32px;
        height: 32px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 0 8px;
        box-shadow: 0 6px 16px rgba(239, 68, 68, 0.6), 0 0 0 4px rgba(239, 68, 68, 0.2);
        animation: pulse-badge 2s ease-in-out infinite;
        z-index: 10;
        border: 3px solid white;
    }

    @keyframes pulse-badge {
        0%, 100% { 
            transform: scale(1);
            box-shadow: 0 6px 16px rgba(239, 68, 68, 0.6), 0 0 0 4px rgba(239, 68, 68, 0.2);
        }
        50% { 
            transform: scale(1.15);
            box-shadow: 0 8px 20px rgba(239, 68, 68, 0.8), 0 0 0 6px rgba(239, 68, 68, 0.3);
        }
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .container {
            padding: 30px 24px;
        }
        
        .header {
            flex-direction: column;
            gap: 24px;
        }
        
        .header-content h1 {
            font-size: 36px;
        }

        .revenue-cards {
            grid-template-columns: 1fr;
        }

        .revenue-amount {
            font-size: 28px;
        }
        
        .stats-grid {
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 16px;
        }
        
        .stat-card {
            padding: 24px;
        }
        
        .stat-number {
            font-size: 42px;
        }
        
        .action-grid {
            grid-template-columns: 1fr;
            gap: 16px;
        }
    }
</style>
</head>
<body>

<div class="container">
    <div class="header">
        <div class="header-content">
            <h1>Bienvenue, <?= htmlspecialchars($username) ?></h1>
            <span class="role-badge"><?= htmlspecialchars($role) ?></span>
        </div>
        <?php if ($role === 'admin' || $role === 'sup_admin'): ?>
        <a href="configuration.php" class="logout-btn">⚙️ Configuration</a>
        <?php endif; ?>
        <a href="logout.php" class="logout-btn">Se Déconnecter</a>
    </div>
<?php if(in_array($role, ['admin'])): ?>
    <?php if($role != 'maintenance'): ?>
    <div class="financial-section">
        <h2 class="section-title">💰 Situation Financière</h2>
        <div class="revenue-cards">
            <div class="revenue-card year-revenue">
                <span class="revenue-icon" aria-hidden="true">💎</span>
                <div class="revenue-label">Chiffre d'Affaires</div>
                <div class="revenue-amount"><?= number_format($yearRevenue, 0, ',', ' ') ?> DH</div>
                <div class="revenue-sublabel">Année <?= $currentYear ?></div>
            </div>
            
            <div class="revenue-card month-revenue">
                <span class="revenue-icon" aria-hidden="true">📈</span>
                <div class="revenue-label">Chiffre d'Affaires</div>
                <div class="revenue-amount"><?= number_format($monthRevenue, 0, ',', ' ') ?> DH</div>
                <div class="revenue-sublabel"><?= $monthLabel ?></div>
            </div>
            
            <div class="revenue-card year-expenses">
                <span class="revenue-icon" aria-hidden="true">💸</span>
                <div class="revenue-label">Dépenses Totales</div>
                <div class="revenue-amount"><?= number_format($yearExpenses, 0, ',', ' ') ?> DH</div>
                <div class="revenue-sublabel">Année <?= $currentYear ?></div>
            </div>
            
            <div class="revenue-card month-expenses">
                <span class="revenue-icon" aria-hidden="true">💳</span>
                <div class="revenue-label">Dépenses Totales</div>
                <div class="revenue-amount"><?= number_format($monthExpenses, 0, ',', ' ') ?> DH</div>
                <div class="revenue-sublabel"><?= $monthLabel ?></div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <h2 class="section-title">📊 Statistiques</h2>
    <div class="stats-grid">
        <?php if($role != 'maintenance'): ?>
            <div class="stat-card">
                <div class="stat-number"><?= $totalClients ?></div>
                <div class="stat-label">Clients</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $totalApp ?></div>
                <div class="stat-label">Appartements</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $AppDisponible ?></div>
                <div class="stat-label">Disponibles</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $AppLouee ?></div>
                <div class="stat-label">Louées</div>
            </div>
        <?php endif; ?>
        <div class="stat-card">
            <div class="stat-number"><?= $AppMaintenance ?></div>
            <div class="stat-label">Maintenance</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?= $activeReservations ?></div>
            <div class="stat-label">Réservations</div>
        </div>
    </div>
<?php endif; ?>
    <div class="action-grid">
        <?php if(in_array($role, ['admin','commercial'])): ?>
            <a href="logement.php" class="action-btn btn-logements">Logements</a>
            <a href="client.php" class="action-btn btn-clients">Clients</a>
            <a href="reservation.php" class="action-btn btn-reservations" style="position: relative;">
                <?php if ($pendingReservations > 0): ?>
                    <span class="notification-badge"><?= $pendingReservations ?></span>
                <?php endif; ?>
                Réservations
            </a>
        <?php endif; ?>
        <?php if(in_array($role, ['admin','maintenance'])): ?>
            <a href="maintenance.php" class="action-btn btn-maintenance">Maintenance</a>
        <?php endif; ?>
        <?php if(in_array($role, ['admin'])): ?>
            <a href="employeur.php" class="action-btn btn-maintenance">Employeurs</a>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
<?php include '../backend/db.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Nos Logements</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<!-- FILTER FORM -->
<section class="filter-section">
    <div class="container">
        <form action="logement.php" method="GET" class="filter-form">

            <!-- Ville filter dynamically fetched from DB -->
            <select name="ville">
                <option value="">Ville</option>
                <?php
                $villesStmt = $conn->query("SELECT DISTINCT ville FROM logement ORDER BY ville ASC");
                $villes = $villesStmt->fetchAll(PDO::FETCH_COLUMN);
                foreach($villes as $villeOption):
                    $selected = (isset($_GET['ville']) && $_GET['ville'] == $villeOption) ? 'selected' : '';
                    echo "<option value=\"" . htmlspecialchars($villeOption) . "\" $selected>" . htmlspecialchars($villeOption) . "</option>";
                endforeach;
                ?>
            </select>

            <!-- Price filter -->
            <input type="number" name="price_min" placeholder="Prix min" value="<?= htmlspecialchars($_GET['price_min'] ?? '') ?>" min="0">
            <input type="number" name="price_max" placeholder="Prix max" value="<?= htmlspecialchars($_GET['price_max'] ?? '') ?>" min="0">

            <!-- Date filters -->
            <input type="date" name="date_depart" placeholder="Date départ" value="<?= htmlspecialchars($_GET['date_depart'] ?? '') ?>">
            <input type="date" name="date_sortie" placeholder="Date sortie" value="<?= htmlspecialchars($_GET['date_sortie'] ?? '') ?>">

            <button type="submit" class="btn">Rechercher</button>
        </form>
    </div>
</section>

<!-- LOGEMENTS PREVIEW -->
<section class="logements-preview">
    <h2>Nos Logements</h2>
    <div class="logements-grid">
        <?php
        $conditions = [];
        $params = [];

        // Ville filter
        if(!empty($_GET['ville'])) {
            $conditions[] = 'ville LIKE ?';
            $params[] = '%' . $_GET['ville'] . '%';
        }

        // Price filter - CORRIGÉ
        if(!empty($_GET['price_min'])) {
            $conditions[] = 'prix_nuit >= ?';
            $params[] = floatval($_GET['price_min']);
        }
        
        if(!empty($_GET['price_max'])) {
            $conditions[] = 'prix_nuit <= ?';
            $params[] = floatval($_GET['price_max']);
        }

        $sql = "SELECT * FROM logement";
        if($conditions) {
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }
        $sql .= " ORDER BY id DESC";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $logements = $stmt->fetchAll();

        // Date filter: check reservations if both dates are set
        $date_depart = $_GET['date_depart'] ?? null;
        $date_sortie = $_GET['date_sortie'] ?? null;

        foreach($logements as $logement):
            // Check availability if dates selected
            $available = true;
            if($date_depart && $date_sortie ) {
                $resStmt = $conn->prepare("SELECT COUNT(*) FROM reservation WHERE logement_id = ? AND statut='confirmee' AND NOT (date_sortie < ? OR date_depart > ?)");
                $resStmt->execute([$logement['id'], $date_depart, $date_sortie]);
                $count = $resStmt->fetchColumn();
                if($count > 0) $available = false;
            }

            if(!$available) continue;

            // Fetch main photo for slider
            $photoStmt = $conn->prepare("SELECT photo_path FROM photo_logement WHERE id_logement = ?");
            $photoStmt->execute([$logement['id']]);
            $photos = $photoStmt->fetchAll(PDO::FETCH_COLUMN);
            if(!$photos) $photos = ['logements/placeholder.jpg'];
        ?>
        <div class="logement-card" data-aos="fade-up">
            <div class="slider">
                <?php foreach($photos as $p): ?>
                    <img src="../prive/<?= $p ?>" alt="<?= htmlspecialchars($logement['nom']); ?>">
                <?php endforeach; ?>
            </div>
            <div class="logement-info">
                <h3><?= htmlspecialchars($logement['nom']); ?></h3>
                <p><?= htmlspecialchars($logement['ville']); ?></p>
                <p>Prix / nuit: <?= number_format($logement['prix_nuit'], 2, ',', ' '); ?> MAD</p>
                
                <a href="logement_details.php?id=<?= $logement['id']; ?>" class="btn">Voir détails</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<script src="../assets/js/main.js"></script>
<script>
    AOS.init();

    // Simple slider for multiple images
    document.querySelectorAll('.slider').forEach(slider => {
        let images = slider.querySelectorAll('img');
        let index = 0;
        images.forEach((img, i) => { if(i!==0) img.style.display='none'; });
        setInterval(() => {
            images[index].style.display='none';
            index = (index +1) % images.length;
            images[index].style.display='block';
        }, 3000);
    });
</script>
</body>
</html>
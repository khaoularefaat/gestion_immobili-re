<?php
include '../backend/db.php';

if(!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Logement introuvable");
}

$id = $_GET['id'];

// Fetch logement details
$stmt = $conn->prepare("SELECT * FROM logement WHERE id = ?");
$stmt->execute([$id]);
$logement = $stmt->fetch();

if(!$logement) {
    die("Logement introuvable");
}

// Fetch all photos for slider
$photoStmt = $conn->prepare("SELECT photo_path FROM photo_logement WHERE id_logement = ?");
$photoStmt->execute([$id]);
$photos = $photoStmt->fetchAll(PDO::FETCH_COLUMN);
if(!$photos) $photos = ['logements/placeholder.jpg'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($logement['nom']); ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
       /* Luxury Color Palette */
:root {
    --cream-light: #FAF3E1;
    --cream-dark: #F5E7C6;
    --orange: #FF6D1F;
    --dark: #222222;
    --gold-accent: #D4AF37;
}

/* Global Styles */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
       
    font-family: 'Garamond', 'Georgia', serif;
    background-color: #F5E7C6;
    color: var(--dark);
    line-height: 1.8;
    letter-spacing: 0.3px;
}

/* Property Details Container */
.property-details {
    max-width: 1400px;
    margin: 30px auto;
    padding: 40px 60px;
    background: var(--cream-light);
    box-shadow: 0 0 100px rgba(0, 0, 0, 0.3);
}

.property-details h1 {
    font-size: 2.5rem;
    color: var(--dark);
    margin-bottom: 10px;
    font-weight: 300;
    letter-spacing: 2px;
    text-transform: uppercase;
    border-bottom: 1px solid var(--orange);
    padding-bottom: 15px;
}

.property-details > p:first-of-type {
    font-size: 0.95rem;
    color: var(--dark);
    margin-bottom: 25px;
    text-transform: uppercase;
    letter-spacing: 3px;
    font-weight: 300;
    opacity: 0.7;
}

/* Slider Styles */
.slider {
    position: relative;
    overflow: hidden;
    width: 100%;
    height: 380px;
    margin-bottom: 30px;
    background: var(--dark);
}

.slides {
    display: flex;
    transition: transform 0.8s cubic-bezier(0.645, 0.045, 0.355, 1);
    height: 100%;
}

.slides img {
    width: 100%;
    height: 100%;
    flex-shrink: 0;
    object-fit: cover;
    filter: brightness(0.95) contrast(1.05);
}

.slider-nav {
    position: absolute;
    top: 50%;
    width: 100%;
    display: flex;
    justify-content: space-between;
    transform: translateY(-50%);
    padding: 0 40px;
    z-index: 10;
}

.slider-nav button {
    background-color: rgba(34, 34, 34, 0.6);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 109, 31, 0.3);
    color: var(--cream-light);
    width: 60px;
    height: 60px;
    cursor: pointer;
    font-size: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.4s ease;
}

.slider-nav button:hover {
    background-color: var(--orange);
    border-color: var(--orange);
    color: white;
}

/* Description Text */
.property-details > p {
    font-size: 1rem;
    line-height: 1.7;
    color: var(--dark);
    margin-bottom: 30px;
    padding: 0;
    font-weight: 300;
    text-align: justify;
    opacity: 0.85;
}

/* Property Details List */
.property-details ul {
    list-style: none;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1px;
    margin-bottom: 30px;
    background: var(--dark);
    border: 1px solid var(--dark);
}

.property-details ul li {
    background: white;
    padding: 18px 25px;
    font-size: 0.95rem;
    font-weight: 300;
    color: var(--dark);
    transition: all 0.3s ease;
    letter-spacing: 0.5px;
    border-left: 3px solid transparent;
}

.property-details ul li:hover {
    background: var(--cream-light);
    border-left-color: var(--orange);
}

.property-details ul li::before {
    display: none;
}

/* Reserve Button */
.btn {
    display: inline-block;
    background: var(--dark);
    color: var(--cream-light);
    padding: 20px 80px;
    text-decoration: none;
    font-size: 0.95rem;
    font-weight: 300;
    text-align: center;
    transition: all 0.4s ease;
    border: 2px solid var(--dark);
    cursor: pointer;
    text-transform: uppercase;
    letter-spacing: 3px;
    font-family: 'Garamond', 'Georgia', serif;
}

.btn:hover {
    background: transparent;
    color: var(--dark);
    border-color: var(--orange);
}

/* Responsive Design */
@media (max-width: 1200px) {
    .property-details {
        padding: 60px 60px;
    }

    .property-details ul {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 768px) {
    .property-details {
        margin: 30px 20px;
        padding: 40px 30px;
    }

    .property-details h1 {
        font-size: 2.5rem;
        letter-spacing: 1px;
    }

    .slider {
        height: 400px;
    }

    .slider-nav button {
        width: 50px;
        height: 50px;
        font-size: 20px;
    }

    .slider-nav {
        padding: 0 20px;
    }

    .property-details ul {
        grid-template-columns: 1fr;
        gap: 0;
    }

    .btn {
        width: 100%;
        padding: 18px 40px;
    }
}

@media (max-width: 480px) {
    .property-details {
        margin: 20px 10px;
        padding: 30px 20px;
    }

    .property-details h1 {
        font-size: 2rem;
    }

    .slider {
        height: 300px;
    }

    .slider-nav button {
        width: 45px;
        height: 45px;
    }
}
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="property-details">
    <h1><?= htmlspecialchars($logement['nom']); ?></h1>
    <p><?= htmlspecialchars($logement['adresse']); ?> </p>

    <!-- Slider -->
    <div class="slider" id="slider-<?= $logement['id']; ?>">
        <div class="slides">
            <?php foreach($photos as $photo): ?>
                <img src="../prive/<?= $photo ?>" alt="<?= htmlspecialchars($logement['nom']); ?>">
            <?php endforeach; ?>
        </div>
        <div class="slider-nav">
            <button class="prev" onclick="prevSlide('slider-<?= $logement['id']; ?>')">&#10094;</button>
            <button class="next" onclick="nextSlide('slider-<?= $logement['id']; ?>')">&#10095;</button>
        </div>
    </div>

    <p><?= nl2br(htmlspecialchars($logement['description'])); ?></p>

    <ul>
        <li>Surface: <?= $logement['surface']; ?> m²</li>
        <li>Chambres: <?= $logement['chambres']; ?></li>
        <li>Salles de bain: <?= $logement['salle_bain']; ?></li>
        <li>Étages: <?= $logement['etage']; ?></li>
        <li>Salons: <?= $logement['salons']; ?></li>
        <li>Prix / nuit: <?= number_format($logement['prix_nuit'],2,',',' '); ?> MAD</li>
        
        <li>Equipements: <?= $logement['equipements']; ?></li>
    </ul>

    <a href="reserve.php?logement_id=<?= $logement['id']; ?>" class="btn">Réserver</a>
</div>

<script>
    const sliders = {};

    function nextSlide(sliderId){
        const slider = document.getElementById(sliderId);
        const slides = slider.querySelector('.slides');
        if(!sliders[sliderId]) sliders[sliderId] = 0;
        sliders[sliderId]++;
        if(sliders[sliderId] >= slides.children.length) sliders[sliderId] = 0;
        slides.style.transform = `translateX(-${sliders[sliderId]*100}%)`;
    }

    function prevSlide(sliderId){
        const slider = document.getElementById(sliderId);
        const slides = slider.querySelector('.slides');
        if(!sliders[sliderId]) sliders[sliderId] = 0;
        sliders[sliderId]--;
        if(sliders[sliderId] < 0) sliders[sliderId] = slides.children.length - 1;
        slides.style.transform = `translateX(-${sliders[sliderId]*100}%)`;
    }
</script>

</body>
</html>

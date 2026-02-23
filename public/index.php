<?php include '../backend/db.php' ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Real Estate</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:ital,wght@0,300;0,400;0,700;0,900;1,300;1,400;1,700;1,900&family=Merriweather:ital,opsz,wght@0,18..144,300..900;1,18..144,300..900&display=swap" rel="stylesheet">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

    <!-- CSS -->
    <link rel="stylesheet" href="../assets/css/main.css">

    <style>
        /* Slider styles for property card */
        .slider {
            position: relative;
            overflow: hidden;
            width: 100%;
            height: 200px;
            border-radius: 10px;
        }

        .slides {
            display: flex;
            transition: transform 0.5s ease-in-out;
        }

        .slides img {
            width: 100%;
            flex-shrink: 0;
            object-fit: cover;
        }

        .slider-nav {
            position: absolute;
            top: 50%;
            width: 100%;
            display: flex;
            justify-content: space-between;
            transform: translateY(-50%);
        }

        .slider-nav button {
            background-color: rgba(0,0,0,0.4);
            border: none;
            color: white;
            padding: 5px 10px;
            cursor: pointer;
            border-radius: 5px;
        }
    </style>
</head>
<body>

    <!-- NAVBAR INCLUDE -->
    <?php include '../includes/navbar.php'; ?>

    <!-- HERO SECTION -->
    <section class="hero">
      <div class="hero-content">
        <h1>
        <span class="typing-text"></span>
        </h1>
        <p>Achetez, louez ou réservez facilement des propriétés de vacances de luxe.</p>
        <a href="logement.php" class="btn">Explorer les propriétés</a>

        <!-- FILTER SECTION -->
        <section class="filter-section">
            <form action="logement.php" method="GET" class="filter-form">
                <input type="date" name="date_depart" placeholder="Date départ" required>
                <input type="date" name="date_sortie" placeholder="Date sortie" required>
                <input type="text" name="ville" placeholder="Ville">
                <button type="submit" class="btn">Rechercher</button>
            </form>
        </section>
      </div>
    </section>

<!-- LOGEMENTS PREVIEW -->
<section class="logements-preview">
    <h2>Nos Logements</h2> <a href="logement.php" class="btn" style="margin:10px">voir plus</a>
    <div class="logements-grid">
        <?php
        // Fetch 6 latest logements
        $stmt = $conn->query("SELECT * FROM logement ORDER BY id DESC LIMIT 6");
        $logements = $stmt->fetchAll();

        foreach ($logements as $logement):
            // Fetch all photos for slider
            $photoStmt = $conn->prepare("SELECT photo_path FROM photo_logement WHERE id_logement = ?");
            $photoStmt->execute([$logement['id']]);
            $photos = $photoStmt->fetchAll(PDO::FETCH_COLUMN);
            if(!$photos) $photos = ['logements/placeholder.jpg'];
        ?>
        <div class="logement-card" data-aos="fade-up">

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

            <div class="logement-info">
                <h3><?= htmlspecialchars($logement['nom']); ?></h3>
                

   
    <p>Prix / nuit: <?= number_format($logement['prix_nuit'], 2, ',', ' '); ?> MAD</p>

                <a href="logement_details.php?id=<?= $logement['id']; ?>" class="btn">Voir détails</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>

</body>
<script src="../assets/js/main.js"></script>
<script>
  AOS.init();

  // Slider functionality per card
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
</html>

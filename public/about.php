   <?php include '../includes/navbar.php'; ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>À propos - Real Estate</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700;900&family=Merriweather:wght@300;400;700;900&display=swap" rel="stylesheet">
</head>
<style>
    /* About Page Luxury Styles */

/* Hero Section */
.about-hero {
    background: var(--dark);
    padding: 80px 0;
    text-align: center;
    border-bottom: 1px solid var(--orange);
}

.about-hero h1 {
    font-size: 3rem;
    color: var(--cream-light);
    font-weight: 300;
    letter-spacing: 4px;
    text-transform: uppercase;
    margin-bottom: 20px;
}

.about-hero p {
    font-size: 1.1rem;
    color: var(--cream-dark);
    font-weight: 300;
    letter-spacing: 1px;
    opacity: 0.9;
}

/* Mission Section */
.about-mission {
    background: var(--cream-light);
    padding: 60px 0;
}

.about-mission h2 {
    font-size: 2rem;
    color: var(--dark);
    font-weight: 300;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 25px;
    border-bottom: 1px solid var(--orange);
    padding-bottom: 15px;
    display: inline-block;
}

.about-mission p {
    font-size: 1.1rem;
    line-height: 1.9;
    color: var(--dark);
    font-weight: 300;
    opacity: 0.85;
    max-width: 900px;
}

/* Vision Section */
.about-vision {
    background: white;
    padding: 60px 0;
}

.about-vision h2 {
    font-size: 2rem;
    color: var(--dark);
    font-weight: 300;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 25px;
    border-bottom: 1px solid var(--orange);
    padding-bottom: 15px;
    display: inline-block;
}

.about-vision p {
    font-size: 1.1rem;
    line-height: 1.9;
    color: var(--dark);
    font-weight: 300;
    opacity: 0.85;
    max-width: 900px;
}

/* Team Section */
.about-team {
    background: var(--cream-light);
    padding: 60px 0;
}

.about-team h2 {
    font-size: 2rem;
    color: var(--dark);
    font-weight: 300;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 40px;
    border-bottom: 1px solid var(--orange);
    padding-bottom: 15px;
    display: inline-block;
}

.team-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 40px;
    margin-top: 40px;
}

.team-member {
    background: white;
    text-align: center;
    transition: all 0.3s ease;
    border: 1px solid rgba(34, 34, 34, 0.1);
}

.team-member:hover {
    border-color: var(--orange);
    transform: translateY(-5px);
}

.team-member img {
    width: 100%;
    height: 350px;
    object-fit: cover;
    filter: grayscale(20%);
    transition: all 0.3s ease;
}

.team-member:hover img {
    filter: grayscale(0%);
}

.team-member h3 {
    font-size: 1.3rem;
    color: var(--dark);
    font-weight: 300;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin: 20px 0 10px 0;
    padding: 0 20px;
}

.team-member p {
    font-size: 0.95rem;
    color: var(--orange);
    font-weight: 300;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    padding: 0 20px 20px 20px;
    opacity: 0.8;
}

/* Contact Section */
.about-contact {
    background: var(--dark);
    padding: 60px 0;
    color: var(--cream-light);
}

.about-contact h2 {
    font-size: 2rem;
    color: var(--cream-light);
    font-weight: 300;
    letter-spacing: 3px;
    text-transform: uppercase;
    margin-bottom: 25px;
    border-bottom: 1px solid var(--orange);
    padding-bottom: 15px;
    display: inline-block;
}

.about-contact p {
    font-size: 1.05rem;
    line-height: 1.8;
    color: var(--cream-dark);
    font-weight: 300;
    margin-bottom: 30px;
    opacity: 0.9;
}

.about-contact ul {
    list-style: none;
    padding: 0;
}

.about-contact ul li {
    font-size: 1rem;
    color: var(--cream-light);
    font-weight: 300;
    letter-spacing: 1px;
    margin-bottom: 15px;
    padding-left: 25px;
    position: relative;
}

.about-contact ul li::before {
    content: "—";
    position: absolute;
    left: 0;
    color: var(--orange);
}

/* Container */
.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 60px;
}

/* Responsive Design */
@media (max-width: 1024px) {
    .team-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 30px;
    }
}

@media (max-width: 768px) {
    .container {
        padding: 0 30px;
    }

    .about-hero {
        padding: 60px 0;
    }

    .about-hero h1 {
        font-size: 2.2rem;
    }

    .about-mission,
    .about-vision,
    .about-team,
    .about-contact {
        padding: 40px 0;
    }

    .team-grid {
        grid-template-columns: 1fr;
        gap: 25px;
    }

    .team-member img {
        height: 300px;
    }
}

@media (max-width: 480px) {
    .container {
        padding: 0 20px;
    }

    .about-hero h1 {
        font-size: 1.8rem;
        letter-spacing: 2px;
    }

    .about-hero p {
        font-size: 1rem;
    }

    .about-mission h2,
    .about-vision h2,
    .about-team h2,
    .about-contact h2 {
        font-size: 1.6rem;
    }

    .team-member img {
        height: 250px;
    }
}
</style>
<body>

<section class="about-hero">
    <div class="container">
        <h1>À propos de nous</h1>
        <p>Découvrez notre mission, notre vision et l'équipe qui rend tout cela possible.</p>
    </div>
</section>

<section class="about-mission">
    <div class="container">
        <h2>Notre Mission</h2>
        <p>Nous facilitons l’achat, la location et la réservation de logements pour nos clients, avec transparence et professionnalisme. Notre objectif est de rendre le processus immobilier simple et sécurisé.</p>
    </div>
</section>

<section class="about-vision">
    <div class="container">
        <h2>Notre Vision</h2>
        <p>Devenir la référence dans le secteur immobilier au Maroc, en offrant un service fiable et des logements de qualité pour tous types de besoins : vente, location et vacances.</p>
    </div>
</section>

<section class="about-team">
    <div class="container">
        <h2>Notre Équipe</h2>
        <div class="team-grid">
            <div class="team-member">
                <img src="../assets/images/team1.jpg" alt="Membre de l'équipe">
                <h3>MR MR </h3>
                <p>Fondateur & CEO</p>
            </div>
            <div class="team-member">
                <img src="../assets/images/team2.jpg" alt="Membre de l'équipe">
                <h3>Nom Membre 2</h3>
                <p>Responsable Commercial</p>
            </div>
            <div class="team-member">
                <img src="../assets/images/team3.jpg" alt="Membre de l'équipe">
                <h3>Nom Membre 3</h3>
                <p>Responsable Technique</p>
            </div>
        </div>
    </div>
</section>

<section class="about-contact">
    <div class="container">
        <h2>Contactez-nous</h2>
        <p>Pour toute question ou demande de logement, contactez notre équipe :</p>
        <ul>
            <li>Email: info@realestate.com</li>
            <li>Téléphone: +212 6X XXX XXXX</li>
            <li>Adresse: Casablanca, Maroc</li>
        </ul>
    </div>
</section>


</body>
</html>

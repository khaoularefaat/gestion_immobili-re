

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Contact - Real Estate</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700;900&family=Merriweather:wght@300;400;700;900&display=swap" rel="stylesheet">
</head>
<style>
    /* Contact Page Luxury Styles */

/* Contact Hero Section */
.contact-hero {
    background: var(--dark);
    padding: 100px 0;
    text-align: center;
    border-bottom: 1px solid var(--orange);
}

.contact-hero h1 {
    font-size: 3rem;
    color: var(--cream-light);
    font-weight: 300;
    letter-spacing: 4px;
    text-transform: uppercase;
    margin-bottom: 25px;
}

.contact-hero p {
    font-size: 1.1rem;
    color: var(--cream-dark);
    font-weight: 300;
    letter-spacing: 1px;
    opacity: 0.9;
    margin-bottom: 40px;
    max-width: 700px;
    margin-left: auto;
    margin-right: auto;
}

/* WhatsApp Button */
.whatsapp-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: transparent;
    color: var(--cream-light);
    padding: 18px 50px;
    text-decoration: none;
    font-size: 0.95rem;
    font-weight: 300;
    text-align: center;
    transition: all 0.4s ease;
    border: 2px solid var(--cream-light);
    cursor: pointer;
    text-transform: uppercase;
    letter-spacing: 2px;
    font-family: 'Garamond', 'Georgia', serif;
}

.whatsapp-btn:hover {
    background: var(--cream-light);
    color: var(--dark);
    border-color: var(--orange);
}

.whatsapp-btn img {
    filter: brightness(0) invert(1);
    transition: filter 0.4s ease;
}

.whatsapp-btn:hover img {
    filter: none;
}

/* Contact Info Section */
.contact-info {
    background: var(--cream-light);
    padding: 80px 0;
}

.contact-info h2 {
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

.contact-info ul {
    list-style: none;
    padding: 0;
    max-width: 600px;
}

.contact-info ul li {
    font-size: 1.1rem;
    color: var(--dark);
    font-weight: 300;
    letter-spacing: 1px;
    margin-bottom: 20px;
    padding: 20px 25px;
    background: white;
    border-left: 3px solid transparent;
    transition: all 0.3s ease;
}

.contact-info ul li:hover {
    border-left-color: var(--orange);
    background: var(--cream-dark);
}

/* Container */
.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 60px;
}

/* Responsive Design */
@media (max-width: 768px) {
    .container {
        padding: 0 30px;
    }

    .contact-hero {
        padding: 70px 0;
    }

    .contact-hero h1 {
        font-size: 2.2rem;
        letter-spacing: 2px;
    }

    .contact-hero p {
        font-size: 1rem;
    }

    .whatsapp-btn {
        padding: 16px 40px;
        font-size: 0.9rem;
    }

    .contact-info {
        padding: 60px 0;
    }

    .contact-info h2 {
        font-size: 1.8rem;
    }

    .contact-info ul li {
        font-size: 1rem;
        padding: 18px 20px;
    }
}

@media (max-width: 480px) {
    .container {
        padding: 0 20px;
    }

    .contact-hero h1 {
        font-size: 1.8rem;
    }

    .contact-hero p {
        font-size: 0.95rem;
    }

    .whatsapp-btn {
        width: 100%;
        padding: 15px 30px;
        font-size: 0.85rem;
    }

    .contact-info h2 {
        font-size: 1.6rem;
    }
}
</style>
<body>
   <?php include '../includes/navbar.php'; ?>

<section class="contact-hero">
    <div class="container">
        <h1>Contactez-nous</h1>
        <p>Pour toute question ou demande de logement, contactez-nous directement sur WhatsApp.</p>
        <a href="https://wa.me/2126XXXXXXXX?text=Bonjour%20!%20Je%20souhaite%20avoir%20des%20informations%20sur%20vos%20logements." target="_blank" class="btn whatsapp-btn">
            <img src="../assets/images/whatsapp-icon.png" alt="WhatsApp" style="width:24px; margin-right:10px;"> Contacter sur WhatsApp
        </a>
    </div>
</section>

<section class="contact-info">
    <div class="container">
        <h2>Nos Coordonnées</h2>
        <ul>
            <li>Email: info@realestate.com</li>
            <li>Téléphone: +212 6X XXX XXXX</li>
            <li>Adresse: Casablanca, Maroc</li>
        </ul>
    </div>
</section>



</body>
</html>

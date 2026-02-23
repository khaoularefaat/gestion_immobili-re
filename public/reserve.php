<?php
include '../backend/db.php';

if(!isset($_GET['logement_id']) || !is_numeric($_GET['logement_id'])) {
    die("Logement introuvable.");
}

$logement_id = $_GET['logement_id'];

// Fetch logement info
$stmt = $conn->prepare("SELECT * FROM logement WHERE id = ?");
$stmt->execute([$logement_id]);
$logement = $stmt->fetch();

if(!$logement) die("Logement introuvable.");

// Handle form submission
$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $client_id = $_POST['client_id'] ?? null;
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $cin = $_POST['cin'];
    $email = $_POST['email'];
    $telephone = $_POST['telephone'];
    $adresse = $_POST['adresse'];

    $date_depart = $_POST['date_depart'] ?? null;
    $date_sortie = $_POST['date_sortie'] ?? null;
    $n_adultes = (int)($_POST['n_adultes'] ?? 0);
    $n_enfants = (int)($_POST['n_enfants'] ?? 0);

    // Check if it's a company reservation
    $is_societe = isset($_POST['is_societe']) && $_POST['is_societe'] == '1';

    // Handle CIN files upload
    $recto_cin = null;
    $verso_cin = null;

    if(isset($_FILES['recto_cin']) && $_FILES['recto_cin']['error'] == 0) {
        $recto_cin = 'uploads/' . time() . '_recto_' . $_FILES['recto_cin']['name'];
        move_uploaded_file($_FILES['recto_cin']['tmp_name'], '../' . $recto_cin);
    }

    if(isset($_FILES['verso_cin']) && $_FILES['verso_cin']['error'] == 0) {
        $verso_cin = 'uploads/' . time() . '_verso_' . $_FILES['verso_cin']['name'];
        move_uploaded_file($_FILES['verso_cin']['tmp_name'], '../' . $verso_cin);
    }

    try {
        // Check if client exists by CIN
        if(empty($client_id)) {
            $checkClient = $conn->prepare("SELECT id FROM client WHERE cin = ?");
            $checkClient->execute([$cin]);
            $existing = $checkClient->fetchColumn();

            if($existing) {
                $client_id = $existing;
            } else {
                $insertClient = $conn->prepare("INSERT INTO client (nom, prenom, cin, recto_cin, verso_cin, email, telephone, adresse) VALUES (?,?,?,?,?,?,?,?)");
                $insertClient->execute([$nom, $prenom, $cin, $recto_cin, $verso_cin, $email, $telephone, $adresse]);
                $client_id = $conn->lastInsertId();
            }
        }

        // Insert reservation
        // Insert reservation
$insertRes = $conn->prepare("
    INSERT INTO reservation 
    (client_id, logement_id, date_depart, date_sortie, n_adultes, n_enfants, statut, avec_societe) 
    VALUES (?, ?, ?, ?, ?, ?, 'en_attente', ?)
");

        // Validate numbers
        if($n_adultes > $logement['n_adultes'] || $n_enfants > $logement['n_enfants']) {
            throw new Exception("Le nombre d'adultes ou d'enfants dépasse la capacité maximale de ce logement.");
        }
        $insertRes->execute([$client_id, $logement_id, $date_depart, $date_sortie, $n_adultes, $n_enfants, $is_societe ? 1 : 0]);
        $reservation_id = $conn->lastInsertId();

        // If company reservation, insert company data
        if($is_societe) {
            $nom_societe = $_POST['nom_societe'];
            $tel_societe = $_POST['telephone_societe'];
            $email_societe = $_POST['email_societe'];
            $adresse_societe = $_POST['adresse_societe'];
            $rc = $_POST['rc'];
            $ice = $_POST['ice'];
            $if_fiscal = $_POST['if_fiscal'];
            $tp = $_POST['tp'];
            $cnss = $_POST['cnss'];

            $insertSociete = $conn->prepare("
                INSERT INTO societe 
                (nom_societe, telephone, email, adresse, rc, ice, if_fiscal, tp, cnss, id_reservation) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $insertSociete->execute([
                $nom_societe, $tel_societe, $email_societe, $adresse_societe, 
                $rc, $ice, $if_fiscal, $tp, $cnss, $reservation_id
            ]);
        }

        $success = "Votre réservation a été envoyée avec succès !";

    } catch(Exception $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Réserver <?= htmlspecialchars($logement['nom']); ?></title>
    <link rel="stylesheet" href="../assets/css/main.css">
</head>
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

/* Reservation Form Styles */
.reservation-form-container {
    max-width: 900px;
    margin: 30px auto;
    padding: 40px 60px;
    background: var(--cream-light);
    box-shadow: rgba(0, 0, 0, 0.16) 0px 1px 4px;
    margin-top: 100px;
    border: 1px solid black;
}

.reservation-form-container h1 {
    font-size: 2.5rem;
    color: var(--dark);
    margin-bottom: 10px;
    font-weight: 300;
    letter-spacing: 2px;
    text-transform: uppercase;
    border-bottom: 1px solid var(--orange);
    padding-bottom: 15px;
}

.reservation-form-container > p {
    font-size: 0.95rem;
    color: var(--dark);
    margin-bottom: 30px;
    text-transform: uppercase;
    letter-spacing: 3px;
    font-weight: 300;
    opacity: 0.7;
}

.success {
    background: rgba(76, 175, 80, 0.1);
    border-left: 3px solid #4CAF50;
    color: #2e7d32;
    padding: 15px 20px;
    margin-bottom: 25px;
    font-size: 0.95rem;
    letter-spacing: 0.5px;
}

.error {
    background: rgba(244, 67, 54, 0.1);
    border-left: 3px solid #f44336;
    color: #c62828;
    padding: 15px 20px;
    margin-bottom: 25px;
    font-size: 0.95rem;
    letter-spacing: 0.5px;
}

.reservation-form h3 {
    font-size: 1.3rem;
    color: var(--dark);
    margin: 30px 0 20px 0;
    font-weight: 300;
    text-transform: uppercase;
    letter-spacing: 2px;
    border-bottom: 1px solid rgba(34, 34, 34, 0.2);
    padding-bottom: 10px;
}

.reservation-form input[type="text"],
.reservation-form input[type="email"],
.reservation-form input[type="date"],
.reservation-form input[type="number"],
.reservation-form input[type="file"] {
    width: 100%;
    padding: 15px 20px;
    margin-bottom: 15px;
    border: 1px solid rgba(34, 34, 34, 0.2);
    background: white;
    font-size: 0.95rem;
    font-family: 'Garamond', 'Georgia', serif;
    color: var(--dark);
    transition: all 0.3s ease;
    letter-spacing: 0.5px;
}

.reservation-form input[type="text"]:focus,
.reservation-form input[type="email"]:focus,
.reservation-form input[type="date"]:focus,
.reservation-form input[type="number"]:focus {
    outline: none;
    border-color: var(--orange);
    background: var(--cream-light);
}

.reservation-form input::placeholder {
    color: rgba(34, 34, 34, 0.4);
    font-weight: 300;
    letter-spacing: 1px;
}

.reservation-form label {
    display: block;
    margin-bottom: 8px;
    margin-top: 10px;
    font-size: 0.9rem;
    color: var(--dark);
    text-transform: uppercase;
    letter-spacing: 1.5px;
    font-weight: 300;
    opacity: 0.8;
}

.reservation-form input[type="file"] {
    padding: 12px 20px;
    cursor: pointer;
    border-style: dashed;
}

.reservation-form input[type="file"]::-webkit-file-upload-button {
    background: var(--dark);
    color: var(--cream-light);
    border: none;
    padding: 8px 20px;
    cursor: pointer;
    font-size: 0.85rem;
    text-transform: uppercase;
    letter-spacing: 2px;
    font-family: 'Garamond', 'Georgia', serif;
    transition: all 0.3s ease;
}

.reservation-form input[type="file"]::-webkit-file-upload-button:hover {
    background: var(--orange);
}

.reservation-form button[type="submit"] {
    width: 100%;
    margin-top: 25px;
}

/* Checkbox Container */
.checkbox-container {
    display: flex;
    align-items: center;
    margin: 20px 0;
    padding: 15px;
    background: white;
    border: 1px solid rgba(34, 34, 34, 0.2);
    cursor: pointer;
    transition: all 0.3s ease;
}

.checkbox-container:hover {
    background: var(--cream-light);
    border-color: var(--orange);
}

.checkbox-container input[type="checkbox"] {
    width: 20px;
    height: 20px;
    margin-right: 15px;
    cursor: pointer;
    accent-color: var(--orange);
}

.checkbox-container label {
    margin: 0;
    cursor: pointer;
    font-size: 1rem;
    letter-spacing: 1px;
}

/* Company Section */
.company-section {
    display: none;
    margin-top: 20px;
    padding: 25px;
    background: rgba(255, 109, 31, 0.05);
    border: 1px solid var(--orange);
}

.company-section.active {
    display: block;
}

@media (max-width: 768px) {
    .reservation-form-container {
        margin: 20px;
        padding: 30px 25px;
    }

    .reservation-form-container h1 {
        font-size: 2rem;
    }
}

@media (max-width: 480px) {
    .reservation-form-container {
        margin: 10px;
        padding: 25px 20px;
    }

    .reservation-form-container h1 {
        font-size: 1.6rem;
    }

    .reservation-form h3 {
        font-size: 1.1rem;
    }
}
</style>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="reservation-form-container">
    <h1>Réserver : <?= htmlspecialchars($logement['nom']); ?></h1>
    <p><?= htmlspecialchars($logement['adresse']); ?> </p>

    <?php if($success): ?>
        <div class="success"><?= $success; ?></div>
    <?php elseif($error): ?>
        <div class="error"><?= $error; ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="reservation-form">
        <input type="hidden" name="client_id" value="">
        <!-- Company Checkbox -->
        <div class="checkbox-container" onclick="toggleCompanySection()">
            <input type="checkbox" id="is_societe" name="is_societe" value="1">
            <label for="is_societe">✓ Réservation pour une société</label>
        </div>

        <!-- Company Information Section -->
        <div id="company-section" class="company-section">
            <h3>Informations Société</h3>
            <input type="text" name="nom_societe" placeholder="Nom de la société">
            <input type="text" name="telephone_societe" placeholder="Téléphone société">
            <input type="email" name="email_societe" placeholder="Email société">
            <input type="text" name="adresse_societe" placeholder="Adresse société">
            
            <label>RC (Registre de Commerce) :</label>
            <input type="text" name="rc" placeholder="RC">
            
            <label>ICE (Identifiant Commun de l'Entreprise) :</label>
            <input type="text" name="ice" placeholder="ICE">
            
            <label>IF (Identifiant Fiscal) :</label>
            <input type="text" name="if_fiscal" placeholder="IF">
            
            <label>TP (Taxe Professionnelle) :</label>
            <input type="text" name="tp" placeholder="TP">
            
            <label>CNSS :</label>
            <input type="text" name="cnss" placeholder="CNSS">
        </div>
        <h3>Informations Client</h3>
        <input type="text" name="nom" placeholder="Nom" required>
        <input type="text" name="prenom" placeholder="Prénom" required>
        <input type="text" name="cin" placeholder="CIN" required>
        <label>Recto CIN :</label>
        <input type="file" name="recto_cin" accept="image/*" required>
        <label>Verso CIN :</label>
        <input type="file" name="verso_cin" accept="image/*" required>
        <input type="email" name="email" placeholder="Email">
        <input type="text" name="telephone" placeholder="Téléphone">
        <input type="text" name="adresse" placeholder="Adresse">

        

        <h3>Détails de la réservation</h3>
        <label>Date début :</label>
        <input type="date" name="date_depart" required>
        <label>Date fin :</label>
        <input type="date" name="date_sortie" required>

        <label>Nombre d'adultes (max <?= $logement['n_adultes']; ?>) :</label>
        <input type="number" name="n_adultes" min="1" max="<?= $logement['n_adultes']; ?>" value="1" required>
        <label>Nombre d'enfants (max <?= $logement['n_enfants']; ?>) :</label>
        <input type="number" name="n_enfants" min="0" max="<?= $logement['n_enfants']; ?>" value="0">

        <button type="submit" class="btn">Réserver</button>
    </form>
</div>

<script>
function toggleCompanySection() {
    const checkbox = document.getElementById('is_societe');
    const companySection = document.getElementById('company-section');
    
    // Toggle checkbox state
    checkbox.checked = !checkbox.checked;
    
    // Toggle company section visibility
    if(checkbox.checked) {
        companySection.classList.add('active');
        // Make company fields required
        companySection.querySelectorAll('input[type="text"], input[type="email"]').forEach(input => {
            if(input.name === 'nom_societe' || input.name === 'rc' || input.name === 'ice') {
                input.setAttribute('required', 'required');
            }
        });
    } else {
        companySection.classList.remove('active');
        // Remove required attribute from company fields
        companySection.querySelectorAll('input').forEach(input => {
            input.removeAttribute('required');
        });
    }
}

// Prevent default checkbox behavior when clicking on the container
document.querySelector('.checkbox-container').addEventListener('click', function(e) {
    e.preventDefault();
});
</script>

</body>
</html>
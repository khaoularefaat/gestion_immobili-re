<?php
session_start();
include '../backend/db.php';

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'];
if (!in_array($role, ['admin'])) {
    echo "<h2>Accès refusé</h2>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'] ?? '';
    $adresse = $_POST['adresse'] ?? '';
    $ville = $_POST['ville'] ?? '';
    $code_postal = $_POST['code_postal'] ?? '';
    $pays = $_POST['pays'] ?? 'Maroc';
    $telephone = $_POST['telephone'] ?? '';
    $email = $_POST['email'] ?? '';
    $ice = $_POST['ice'] ?? '';
    $rc = $_POST['rc'] ?? '';
    $patente = $_POST['patente'] ?? '';
    $cnss = $_POST['cnss'] ?? '';
    $if_number = $_POST['if_number'] ?? '';
    $description = $_POST['description'] ?? '';
    $site_web = $_POST['site_web'] ?? '';
    
    $logo = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/uploads/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    
    $fileName = uniqid() . '_' . basename($_FILES['logo']['name']);
    $targetPath = $uploadDir . $fileName;
    
    if (move_uploaded_file($_FILES['logo']['tmp_name'], $targetPath)) {
        $logo = 'uploads/' . $fileName;
    }
}

    
    try {
        $checkStmt = $conn->prepare("SELECT id FROM config LIMIT 1");
        $checkStmt->execute();
        $exists = $checkStmt->fetch();
        
        if ($exists) {
            $sql = "UPDATE config SET 
                    nom = ?, adresse = ?, ville = ?, code_postal = ?, pays = ?,
                    telephone = ?, email = ?, ice = ?, rc = ?, patente = ?, cnss = ?,
                    if_number = ?, description = ?, site_web = ?";
            
            $params = [$nom, $adresse, $ville, $code_postal, $pays, $telephone, 
                       $email, $ice, $rc, $patente, $cnss, $if_number, $description, $site_web];
            
            if ($logo) {
                $sql .= ", logo = ?";
                $params[] = $logo;
            }
            
            $sql .= " WHERE id = ?";
            $params[] = $exists['id'];
            
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
        } else {
            $stmt = $conn->prepare("INSERT INTO config 
                (nom, adresse, ville, code_postal, pays, telephone, email, ice, rc, 
                 patente, cnss, if_number, logo, description, site_web) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([$nom, $adresse, $ville, $code_postal, $pays, $telephone, 
                            $email, $ice, $rc, $patente, $cnss, $if_number, $logo, $description, $site_web]);
        }
        
        $_SESSION['success_message'] = "Informations de la clinique enregistrées avec succès!";
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } catch(PDOException $e) {
        $_SESSION['error_message'] = "Erreur lors de l'enregistrement : " . $e->getMessage();
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';

unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

$stmt = $conn->prepare("SELECT * FROM config LIMIT 1");
$stmt->execute();
$config = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #ffffff;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .header {
            background: #E8744F;
            color: white;
            padding: 30px;
            border-radius: 12px 12px 0 0;
            box-shadow: 0 2px 8px rgba(232, 116, 79, 0.15);
        }

        .header h1 {
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 28px;
            font-weight: 600;
        }

        .btn-back {
            background: white;
            color: #E8744F;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            text-decoration: none;
            margin-top: 15px;
            font-weight: 500;
        }

        .btn-back:hover {
            background: #f5f5f5;
            transform: translateX(-3px);
        }

        .form-container {
            background: white;
            padding: 40px;
            border-radius: 0 0 12px 12px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            border: 1px solid #f0f0f0;
        }

        .alert {
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success {
            background: #fff4f0;
            color: #E8744F;
            border-left: 4px solid #E8744F;
        }

        .alert-error {
            background: #fff0f0;
            color: #dc3545;
            border-left: 4px solid #dc3545;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        .form-group label {
            color: #2d2d2d;
            font-weight: 500;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .form-group label i {
            color: #E8744F;
            font-size: 16px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            padding: 12px 14px;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            font-size: 15px;
            transition: all 0.3s ease;
            font-family: inherit;
            background: white;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #E8744F;
            box-shadow: 0 0 0 3px rgba(232, 116, 79, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group input[type="file"] {
            padding: 10px;
            cursor: pointer;
            border: 2px dashed #e0e0e0;
        }

        .form-group input[type="file"]:hover {
            border-color: #E8744F;
        }

        .logo-preview {
            margin-top: 12px;
            max-width: 200px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .section-title {
            color: #E8744F;
            font-size: 18px;
            font-weight: 600;
            margin: 30px 0 20px 0;
            padding-bottom: 12px;
            border-bottom: 2px solid #E8744F;
            grid-column: span 2;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title:first-child {
            margin-top: 0;
        }

        .btn-submit {
            background: #E8744F;
            color: white;
            border: none;
            padding: 14px 35px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            margin-top: 20px;
        }

        .btn-submit:hover {
            background: #d66543;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(232, 116, 79, 0.3);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full-width,
            .section-title {
                grid-column: span 1;
            }

            .header h1 {
                font-size: 22px;
            }

            .form-container {
                padding: 25px;
            }
        }
    </style>
</head>
<body>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    alert.style.transition = 'opacity 0.5s ease';
                    alert.style.opacity = '0';
                    setTimeout(function() {
                        alert.style.display = 'none';
                    }, 500);
                }, 4000);
            });
        });
    </script>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-hospital"></i>
                Configuration
            </h1>
            <a href="accueil.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                Retour au tableau de bord
            </a>
        </div>

        <div class="form-container">
            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success_message) ?>
                </div>
            <?php endif; ?>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="section-title">
                        <i class="fas fa-info-circle"></i>
                        Informations Générales
                    </div>

                    <div class="form-group full-width">
                        <label>
                            <i class="fas fa-hospital-alt"></i>
                            Nom *
                        </label>
                        <input type="text" name="nom" required 
                               value="<?= htmlspecialchars($config['nom'] ?? '') ?>">
                    </div>
                    <div class="form-group full-width">
                        <label>
                            <i class="fas fa-align-left"></i>
                            Description
                        </label>
                        <textarea name="description" rows="4"><?= htmlspecialchars($config['description'] ?? '') ?></textarea>
                    </div>
                    <div class="form-group full-width">
                        <label>
                            <i class="fas fa-upload"></i>
                            Logo de la Clinique
                        </label>
                        <input type="file" name="logo" accept="image/*">
                        <?php if (!empty($config['logo'])): ?>
                            <img src="<?= htmlspecialchars($config['logo']) ?>" 
                                 alt="Logo actuel" class="logo-preview">
                        <?php endif; ?>
                    </div>

                    <div class="section-title">
                        <i class="fas fa-map-marker-alt"></i>
                         Coordonnées
                    </div>
                    <div class="form-group full-width">
                        <label>
                            <i class="fas fa-map-marker-alt"></i>
                            Adresse
                        </label>
                        <input type="text" name="adresse" 
                               value="<?= htmlspecialchars($config['adresse'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-city"></i>
                            Ville
                        </label>
                        <input type="text" name="ville" 
                               value="<?= htmlspecialchars($config['ville'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-mail-bulk"></i>
                            Code Postal
                        </label>
                        <input type="text" name="code_postal" 
                               value="<?= htmlspecialchars($config['code_postal'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-flag"></i>
                            Pays
                        </label>
                        <input type="text" name="pays" 
                               value="<?= htmlspecialchars($config['pays'] ?? 'Maroc') ?>">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-phone"></i>
                            Téléphone
                        </label>
                        <input type="tel" name="telephone" 
                               value="<?= htmlspecialchars($config['telephone'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-envelope"></i>
                            Email
                        </label>
                        <input type="email" name="email" 
                               value="<?= htmlspecialchars($config['email'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>
                            <i class="fas fa-globe"></i>
                            Site Web
                        </label>
                        <input type="text" name="site_web" 
                               value="<?= htmlspecialchars($config['site_web'] ?? '') ?>">
                    </div>

                    <div class="section-title">
                        <i class="fas fa-file-contract"></i>
                        Informations Légales
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-id-card"></i>
                            ICE
                        </label>
                        <input type="text" name="ice" 
                               value="<?= htmlspecialchars($config['ice'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-registered"></i>
                            RC
                        </label>
                        <input type="text" name="rc" 
                               value="<?= htmlspecialchars($config['rc'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-certificate"></i>
                            Patente
                        </label>
                        <input type="text" name="patente" 
                               value="<?= htmlspecialchars($config['patente'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-users"></i>
                            CNSS
                        </label>
                        <input type="text" name="cnss" 
                               value="<?= htmlspecialchars($config['cnss'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-hashtag"></i>
                            Numéro IF
                        </label>
                        <input type="text" name="if_number" 
                               value="<?= htmlspecialchars($config['if_number'] ?? '') ?>">
                    </div>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i>
                    Enregistrer les Informations
                </button>
            </form>
        </div>
    </div>
</body>
</html>
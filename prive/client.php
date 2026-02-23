<?php
session_start();
include '../backend/db.php';

if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'];
if (!in_array($role, ['admin', 'commercial'])) {
    echo "<h2>Accès refusé</h2>";
    exit;
}

$message = "";

/* ================= DELETE CLIENT ================= */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // Check if client has reservations
    $check = $conn->prepare("SELECT COUNT(*) FROM reservation WHERE client_id = ?");
    $check->execute([$id]);
    $hasReservation = $check->fetchColumn();

    if ($hasReservation > 0) {
        $message = "❌ Ce client a des réservations, suppression impossible.";
    } else {
        $stmt = $conn->prepare("DELETE FROM client WHERE id = ?");
        $stmt->execute([$id]);
        header('Location: client.php');
        exit;
    }
}

/* ================= SEARCH FILTER ================= */
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM client";
$params = [];

if (!empty($search)) {
    $sql .= " WHERE nom LIKE ? 
              OR prenom LIKE ? 
              OR cin LIKE ? 
              OR email LIKE ? 
              OR telephone LIKE ?";
    $params = array_fill(0, 5, "%$search%");
}

$sql .= " ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$clients = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Clients</title>
<link href="https://fonts.googleapis.com/css2?family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<style>
    body{
        padding: 25px;
        
    }
    img {
    max-width:90px;
    border-radius:5px;
}
/* body {
    font-family: 'Lato', sans-serif;
    background: #F5E7C6;
    padding: 20px;
}
h1 { color:#222; }

.alert {
    background:#ffdddd;
    color:#900;
    padding:10px;
    border-radius:8px;
    margin-bottom:15px;
    font-weight:bold;
}

.search-box {
    margin-bottom:15px;
}
.search-box input {
    padding:10px;
    width:300px;
    border-radius:8px;
    border:1px solid #ccc;
}

table {
    width:100%;
    border-collapse:collapse;
    background:#fff;
    border-radius:10px;
    overflow:hidden;
    box-shadow:0 10px 20px rgba(0,0,0,0.1);
}
th, td {
    padding:12px;
    border-bottom:1px solid #ddd;
}
th {
    background:#FF6D1F;
    color:white;
}
tr:hover {
    background:#FAF3E1;
}

.btn-delete {
    background:#6A0572;
    color:white;
    padding:6px 12px;
    border-radius:6px;
    text-decoration:none;
}
.btn-delete:hover {
    opacity:0.8;
} */
 .btn-delete {
    background: linear-gradient(135deg, #ff6b6b, #ee5a6f);
    color: white;
    padding: 8px 16px;
    border-radius: 8px;
    text-decoration: none;
    border: none;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-delete:hover {
    background: linear-gradient(135deg, #ee5a6f, #ff6b6b);
    transform: scale(1.05);
    box-shadow: 0 5px 15px rgba(238, 90, 111, 0.4);
}
</style>
</head>

<body>

<h1>Liste des Clients</h1>

           <div class="header-buttons">
                  <a href="accueil.php" style="text-decoration: none;">
                       <button class="btn-dashboard">
                    <i class="fas fa-chart-line"></i>
                    Dashboard
                </button>
                  </a>
               
            </div>

<?php if ($message): ?>
    <div class="alert"><?= $message ?></div>
<?php endif; ?>

<!-- SEARCH -->
<form method="GET" class="search-box">
    <input type="text" name="search" placeholder="Rechercher client..." value="<?= htmlspecialchars($search) ?>">
</form>

<table>
<thead>
<tr>
    <th>ID</th>
    <th>Nom</th>
    <th>Prénom</th>
    <th>CIN</th>
    <th>Recto CIN</th>
    <th>Verso CIN</th>
    <th>Email</th>
    <th>Téléphone</th>
    <th>Adresse</th>
    <th>Action</th>
</tr>
</thead>

<tbody>
<?php foreach ($clients as $client): ?>
<tr>
    <td><?= $client['id'] ?></td>
    <td><?= htmlspecialchars($client['nom']) ?></td>
    <td><?= htmlspecialchars($client['prenom']) ?></td>
    <td><?= htmlspecialchars($client['cin']) ?></td>
    <td>
        <?php if ($client['recto_cin']): ?>
            <img src="../<?= $client['recto_cin'] ?>">
        <?php endif; ?>
    </td>
    <td>
        <?php if ($client['verso_cin']): ?>
            <img src="../<?= $client['verso_cin'] ?>">
        <?php endif; ?>
    </td>
    <td><?= htmlspecialchars($client['email']) ?></td>
    <td><?= htmlspecialchars($client['telephone']) ?></td>
    <td><?= htmlspecialchars($client['adresse']) ?></td>
    <td>
        <a class="btn-delete" href="?delete=<?= $client['id'] ?>" onclick="return confirm('Supprimer ce client ?')">
    🗑️ Supprimer
</a>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</body>
</html>

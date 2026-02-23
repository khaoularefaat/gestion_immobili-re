<?php
session_start();
include '../backend/db.php';

// Check if user is logged in and is super_admin
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'super_admin'){
    header('Location: login.php');
    exit;
}

// Handle form submission (Add or Update user)
if(isset($_POST['save_user'])){
    $username = $_POST['username'];
    $password = $_POST['password']; // plain password for now
    $role = $_POST['role'];

    if(!empty($_POST['user_id'])) {
        // Update existing user
        $stmt = $conn->prepare("UPDATE authentification SET username = ?, password = ?, role = ? WHERE id = ?");
        $stmt->execute([$username, $password, $role, $_POST['user_id']]);
    } else {
        // Add new user
        $stmt = $conn->prepare("INSERT INTO authentification (username, password, role) VALUES (?, ?, ?)");
        $stmt->execute([$username, $password, $role]);
    }
    header('Location: dashboard_superadmin.php');
    exit;
}

// If editing a user
$edit_user = null;
if(isset($_GET['edit_id'])){
    $stmt = $conn->prepare("SELECT * FROM authentification WHERE id = ?");
    $stmt->execute([$_GET['edit_id']]);
    $edit_user = $stmt->fetch();
}

// Fetch all users
$users = $conn->query("SELECT * FROM authentification ORDER BY id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Super Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        body { font-family:Lato,sans-serif; background:#FAF3E1; padding:20px; }
        table { border-collapse: collapse; width:100%; background:#fff; }
        table, th, td { border:1px solid #ccc; }
        th, td { padding:10px; text-align:left; }
        th { background:#FF6D1F; color:#fff; }
        .btn { padding:5px 10px; background:#FF6D1F; color:#fff; border:none; border-radius:5px; cursor:pointer; text-decoration:none; }
        form { background:#fff; padding:15px; margin-bottom:20px; border-radius:10px; }
        input, select { padding:8px; width:100%; margin:5px 0; border-radius:5px; border:1px solid #ccc; }
    </style>
</head>
<body>
    <h1>Super Admin Dashboard</h1>
<div style="text-align:right; margin-bottom:20px;">
    <a href="logout.php" class="btn" style="background:#222222;">Se Déconnecter</a>
</div>

    <!-- Add / Edit User Form -->
    <form method="POST">
        <h2><?= $edit_user ? "Modifier l'utilisateur" : "Ajouter un nouvel utilisateur" ?></h2>
        <input type="hidden" name="user_id" value="<?= $edit_user['id'] ?? '' ?>">
        <label>Nom d'utilisateur</label>
        <input type="text" name="username" value="<?= $edit_user['username'] ?? '' ?>" required>
        <label>Mot de passe</label>
        <input type="text" name="password" value="<?= $edit_user['password'] ?? '' ?>" required>
        <label>Role</label>
        <select name="role" required>
            <option value="">--Choisir le role--</option>
            <option value="super_admin" <?= ($edit_user['role'] ?? '')=='super_admin' ? 'selected' : '' ?>>Super Admin</option>
            <option value="admin" <?= ($edit_user['role'] ?? '')=='admin' ? 'selected' : '' ?>>Admin</option>
            <option value="commercial" <?= ($edit_user['role'] ?? '')=='commercial' ? 'selected' : '' ?>>Commercial</option>
            <option value="maintenance" <?= ($edit_user['role'] ?? '')=='maintenance' ? 'selected' : '' ?>>Maintenance</option>
        </select>
        <button type="submit" name="save_user" class="btn">Enregistrer</button>
        <?php if($edit_user): ?>
            <a href="dashboard_superadmin.php" class="btn" style="background:#777;">Annuler</a>
        <?php endif; ?>
    </form>

    <!-- Users Table -->
    <table>
        <tr>
            <th>ID</th>
            <th>Nom d'utilisateur</th>
            <th>Role</th>
            <th>Actions</th>
        </tr>
        <?php foreach($users as $user): ?>
        <tr>
            <td><?= $user['id'] ?></td>
            <td><?= htmlspecialchars($user['username']) ?></td>
            <td><?= $user['role'] ?></td>
            <td>
                <a href="?edit_id=<?= $user['id'] ?>" class="btn">Modifier</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>

<?php
session_start();
include '../backend/db.php';

$error = '';

if(isset($_POST['login'])){
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM authentification WHERE username = ? AND password = ?");
    $stmt->execute([$username, $password]);
    $user = $stmt->fetch();

    if($user){
        // Store user info in session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        // Redirect based on role
        if($user['role'] == 'super_admin'){
            header('Location: dashboard_superadmin.php');
        } else {
            header('Location: accueil.php');
        }
        exit;
    } else {
        $error = "Nom d'utilisateur ou mot de passe incorrect";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Login</title>
    <link rel="stylesheet" href="../assets/css/main.css">
    <style>
        body { display:flex; justify-content:center; align-items:center; height:100vh; background:#FAF3E1; font-family:Lato,sans-serif;}
        .login-box { background:#fff; padding:30px; border-radius:10px; box-shadow:0 0 10px rgba(0,0,0,0.1); width:300px;}
        .login-box h2 { text-align:center; margin-bottom:20px; font-family:Merriweather,serif; }
        .login-box input { width:100%; padding:10px; margin:10px 0; border:1px solid #ccc; border-radius:5px;}
        .login-box button { width:100%; padding:10px; background:#FF6D1F; color:#fff; border:none; border-radius:5px; cursor:pointer; font-weight:bold;}
        .error { color:red; text-align:center; }
        /* ../assets/css/login.css */
body {
    font-family: 'Lato', sans-serif;
    background-color: #FAF3E1;
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    margin: 0;
}

.login-container {
    background-color: #fff;
    padding: 40px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.2);
    width: 350px;
    text-align: center;
}

.login-container h2 {
    margin-bottom: 20px;
    color: #FF6D1F;
}

.login-container label {
    display: block;
    text-align: left;
    margin-bottom: 5px;
    font-weight: bold;
}

.login-container input {
    width: 100%;
    padding: 10px;
    margin-bottom: 15px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

.login-container button {
    width: 100%;
    padding: 10px;
    background-color: #FF6D1F;
    color: #fff;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    cursor: pointer;
}

.login-container button:hover {
    background-color: #e65c10;
}

.error {
    background-color: #f8d7da;
    color: #721c24;
    padding: 10px;
    margin-bottom: 15px;
    border-radius: 5px;
    font-size: 14px;
}

    </style>
</head>
<body>
    <div class="login-box">
        <h2>Connexion</h2>
        <?php if($error) echo "<p class='error'>$error</p>"; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Nom d'utilisateur" required>
            <input type="password" name="password" placeholder="Mot de passe" required>
            <button type="submit" name="login">Se connecter</button>
        </form>
    </div>
</body>
</html>

<?php include("database.php"); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>MediCare — Login</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="login-page">
    <div class="login-box">
        <div class="login-logo">
            <img src="logo.avif" style="height:50px">
            <h2>Medi<span>Care</span></h2>
            <p>Pharmacy Management System</p>
        </div>
        <?php
        if(isset($_POST['login'])){
            $u = mysqli_real_escape_string($conn, $_POST['user']);
            $p = mysqli_real_escape_string($conn, $_POST['pass']);
            $res = mysqli_query($conn,"SELECT * FROM users WHERE username='$u' AND password='$p'");
            if(mysqli_num_rows($res)){
                $row = mysqli_fetch_assoc($res);
                $_SESSION['id']       = $row['id'];
                $_SESSION['role']     = $row['role'];
                $_SESSION['username'] = $row['username'];
                header("Location: index.php"); exit;
            } else {
                echo '<div class="login-error">❌ Wrong username or password</div>';
            }
        }
        ?>
        <form method="POST">
            <label>Username</label>
            <input name="user" placeholder="Enter username" autofocus>
            <label>Password</label>
            <input name="pass" type="password" placeholder="••••••••">
            <button type="submit" name="login" class="btn-login">Login →</button>
        </form>
    </div>
</div>
</body>
</html>

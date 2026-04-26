<?php if(!isset($_SESSION['role'])){ header("Location: login.php"); exit; } ?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>MediCare</title>
<link rel="stylesheet" href="<?= $css ?? '' ?>style.css">
</head>
<body>
<div class="topbar">
    <div class="logo">
        <img src="logo.avif" style="height:38px">
        MediCare
    </div>
    <div class="topbar-right">
        <span class="user-info">
            👤 <?= $_SESSION['username'] ?> &nbsp;|&nbsp;
            <?= $_SESSION['role'] === 'admin' ? '👑 Admin' : '🏪 Seller' ?>
        </span>
        <button class="theme-btn" onclick="toggleTheme()" id="themeBtn">☀️ Light</button>
        <a class="logout" href="logout.php">Logout ✕</a>
    </div>
</div>
<script>
if(localStorage.getItem('theme') === 'light'){
    document.body.classList.add('light');
    document.getElementById('themeBtn').textContent = '🌙 Dark';
}
function toggleTheme(){
    document.body.classList.toggle('light');
    const isLight = document.body.classList.contains('light');
    localStorage.setItem('theme', isLight ? 'light' : 'dark');
    document.getElementById('themeBtn').textContent = isLight ? '🌙 Dark' : '☀️ Light';
}
</script>

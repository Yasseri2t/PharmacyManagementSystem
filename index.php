<?php include("database.php"); include("topbar.php"); ?>
<?php if($_SESSION['role'] === 'seller'){ header("Location: seller_dashboard.php"); exit; } ?>
<?php if($_SESSION['role'] === 'admin'){ header("Location: admin_dashboard.php"); exit; } ?>

<div class="wrapper">

<?php if($_SESSION['role'] === 'admin'): ?>

<?php
$tot_today = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(vi.total),0) as t FROM ventes v
     JOIN vente_items vi ON vi.vente_id=v.id WHERE v.date=CURDATE()"))['t'];

$tot_month = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(vi.total),0) as t FROM ventes v
     JOIN vente_items vi ON vi.vente_id=v.id
     WHERE MONTH(v.date)=MONTH(CURDATE()) AND YEAR(v.date)=YEAR(CURDATE())"))['t'];

$low_stock  = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM medicaments WHERE stock<=stock_min"))['n'];

$nb_sellers = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as n FROM users WHERE role='seller'"))['n'];
?>

<div class="page-title">📊 Admin Dashboard</div>

<div class="stat-cards">
    <div class="stat-card">
        <div class="num"><?= number_format($tot_today,2) ?> DA</div>
        <div class="lbl">Sales Today</div>
    </div>
    <div class="stat-card blue">
        <div class="num"><?= number_format($tot_month,2) ?> DA</div>
        <div class="lbl">Sales This Month</div>
    </div>
    <div class="stat-card <?= $low_stock>0 ? 'red' : '' ?>">
        <div class="num"><?= $low_stock ?></div>
        <div class="lbl">Low Stock Alerts</div>
    </div>
    <div class="stat-card orange">
        <div class="num"><?= $nb_sellers ?></div>
        <div class="lbl">Sellers</div>
    </div>
</div>

<div class="cards">
    <a class="card cyan"   href="stock.php">    <div class="icon">💊</div><div>Stock</div></a>
    <a class="card blue"   href="report.php">   <div class="icon">📈</div><div>Sales Report</div></a>
    <a class="card orange" href="addseller.php"><div class="icon">👤</div><div>Add Seller</div></a>
    <a class="card teal"   href="sellers.php">  <div class="icon">👥</div><div>Sellers</div></a>
</div>

<?php elseif($_SESSION['role'] === 'seller'): ?>

<?php
$my = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(vi.total),0) as t, COUNT(DISTINCT v.id) as nb
     FROM ventes v JOIN vente_items vi ON vi.vente_id=v.id
     WHERE v.user_id={$_SESSION['id']} AND v.date=CURDATE()"));
?>

<div class="page-title">🏪 Seller Dashboard</div>

<div class="stat-cards">
    <div class="stat-card">
        <div class="num"><?= $my['nb'] ?></div>
        <div class="lbl">My Sales Today</div>
    </div>
    <div class="stat-card blue">
        <div class="num"><?= number_format($my['t'],2) ?> DA</div>
        <div class="lbl">My Revenue Today</div>
    </div>
</div>

<div class="cards">
    <a class="card cyan" href="seller_dashboard.php"><div class="icon">🏪</div><div>My Dashboard</div></a>
</div>

<?php endif; ?>

</div></body></html>

<?php include("database.php"); include("topbar.php");
if($_SESSION['role'] !== 'admin'){ header("Location: index.php"); exit; }

$msg = '';

// Archive and clear
if(isset($_POST['clear_sales'])){
    mysqli_query($conn,"INSERT INTO ventes_archive (id,user_id,date) SELECT id,user_id,date FROM ventes");
    mysqli_query($conn,"INSERT INTO vente_items_archive (id,vente_id,med_id,quantite,prix_unitaire,total) SELECT id,vente_id,med_id,quantite,prix_unitaire,total FROM vente_items");
    mysqli_query($conn,"DELETE FROM vente_items");
    mysqli_query($conn,"DELETE FROM ventes");
    $msg = '<div class="alert alert-success">✅ All sales archived and cleared!</div>';
}

// Quick filters
if(isset($_GET['q'])){
    $from = $to = date('Y-m-d');
    if($_GET['q']==='week')  $from = date('Y-m-d',strtotime('monday this week'));
    if($_GET['q']==='month') $from = date('Y-m-01');
    header("Location: report.php?from=$from&to=$to"); exit;
}

$from = $_GET['from'] ?? date('Y-m-01');
$to   = $_GET['to']   ?? date('Y-m-d');

$grand = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(vi.total),0) as t, COUNT(DISTINCT v.id) as nb
     FROM ventes v JOIN vente_items vi ON vi.vente_id=v.id
     WHERE v.date BETWEEN '$from' AND '$to'"));
?>

<div class="wrapper">
<a class="back" href="index.php">← Back</a>
<div class="page-title">📈 Sales Report</div>

<?= $msg ?>

<!-- Filter -->
<div class="box">
    <div class="box-title">🔍 Filter by Date</div>
    <form class="simple" method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;padding:16px 20px">
        <div><label>From</label><input type="date" name="from" value="<?= $from ?>" style="width:160px"></div>
        <div><label>To</label><input type="date" name="to" value="<?= $to ?>" style="width:160px"></div>
        <button type="submit" class="btn btn-cyan" style="margin-top:18px">Filter</button>
        <a href="report.php?q=today" class="btn btn-gray" style="margin-top:18px">Today</a>
        <a href="report.php?q=week"  class="btn btn-gray" style="margin-top:18px">This Week</a>
        <a href="report.php?q=month" class="btn btn-gray" style="margin-top:18px">This Month</a>
    </form>
</div>

<!-- Stats -->
<div class="stat-cards">
    <div class="stat-card">
        <div class="num"><?= number_format($grand['t'],2) ?> DA</div>
        <div class="lbl">Total Revenue</div>
    </div>
    <div class="stat-card blue">
        <div class="num"><?= $grand['nb'] ?></div>
        <div class="lbl">Total Sales</div>
    </div>
</div>

<!-- Daily totals -->
<div class="box">
    <div class="box-title">📅 Daily Totals</div>
    <table class="tbl">
        <tr><th>Date</th><th>Sales</th><th>Revenue</th></tr>
        <?php
        $daily = mysqli_query($conn,"SELECT v.date,COUNT(DISTINCT v.id) as nb,SUM(vi.total) as t
            FROM ventes v JOIN vente_items vi ON vi.vente_id=v.id
            WHERE v.date BETWEEN '$from' AND '$to'
            GROUP BY v.date ORDER BY v.date DESC");
        while($d = mysqli_fetch_assoc($daily)):
        ?>
        <tr>
            <td><?= date('D d/m/Y',strtotime($d['date'])) ?></td>
            <td><?= $d['nb'] ?> sales</td>
            <td><strong style="color:#00bcd4"><?= number_format($d['t'],2) ?> DA</strong></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<!-- Sales detail -->
<div class="box">
    <div class="box-title">🧾 Sales Detail</div>
    <table class="tbl">
        <tr><th>#</th><th>Date</th><th>Seller</th><th>Items</th><th>Total</th></tr>
        <?php
        $sales = mysqli_query($conn,"SELECT v.id,v.date,u.username,
            GROUP_CONCAT(CONCAT(m.nom,' x',vi.quantite) SEPARATOR ', ') as items,
            SUM(vi.total) as total
            FROM ventes v
            JOIN users u ON u.id=v.user_id
            JOIN vente_items vi ON vi.vente_id=v.id
            JOIN medicaments m ON m.id=vi.med_id
            WHERE v.date BETWEEN '$from' AND '$to'
            GROUP BY v.id ORDER BY v.date DESC,v.id DESC");
        while($s = mysqli_fetch_assoc($sales)):
        ?>
        <tr>
            <td style="color:#64748b">#<?= $s['id'] ?></td>
            <td><?= date('d/m/Y',strtotime($s['date'])) ?></td>
            <td><?= $s['username'] ?></td>
            <td style="color:#94a3b8;font-size:.83rem"><?= $s['items'] ?></td>
            <td><strong><?= number_format($s['total'],2) ?> DA</strong></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<!-- Top medicines -->
<div class="box">
    <div class="box-title">🏆 Top Medicines</div>
    <table class="tbl">
        <tr><th>Medicine</th><th>Qty Sold</th><th>Revenue</th></tr>
        <?php
        $top = mysqli_query($conn,"SELECT m.nom,SUM(vi.quantite) as q,SUM(vi.total) as t
            FROM vente_items vi
            JOIN ventes v ON v.id=vi.vente_id
            JOIN medicaments m ON m.id=vi.med_id
            WHERE v.date BETWEEN '$from' AND '$to'
            GROUP BY vi.med_id ORDER BY q DESC");
        while($r = mysqli_fetch_assoc($top)):
        ?>
        <tr>
            <td><?= $r['nom'] ?></td>
            <td><?= $r['q'] ?> units</td>
            <td><strong style="color:#00bcd4"><?= number_format($r['t'],2) ?> DA</strong></td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

<!-- Danger zone -->
<div class="box" style="border-color:#7f1d1d">
    <div class="box-title" style="color:#f87171;background:#1a0505;border-color:#7f1d1d">⚠️ Danger Zone</div>
    <div style="padding:16px 20px;display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <span style="font-size:.88rem;color:#94a3b8">
            Archives all sales to a backup table then clears the report.
            Data is <strong style="color:#6ee7b7">never deleted</strong>.
        </span>
        <form method="POST" onsubmit="return confirm('Archive and clear ALL sales?')">
            <button type="submit" name="clear_sales" class="btn btn-red">🗑️ Archive & Clear</button>
        </form>
    </div>
</div>
<a href="archives.php" class="btn btn-cyan">🗄️ View Archives</a>
</div></body></html>

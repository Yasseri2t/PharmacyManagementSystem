<?php include("database.php"); include("topbar.php");
if($_SESSION['role'] !== 'admin'){ header("Location: index.php"); exit; }

$total_archive = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COALESCE(SUM(via.total),0) as t, COUNT(DISTINCT va.id) as nb
     FROM ventes_archive va JOIN vente_items_archive via ON via.vente_id=va.id"))
?>
<style>
.ar-wrap { max-width:1100px; margin:24px auto; padding:0 20px; }
.ar-stats { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:20px; }
.ar-stat { background:#0d1a2e; border:1px solid #1a3050; border-radius:12px; padding:16px 20px; }
.ar-stat .av { font-size:1.6rem; font-weight:900; color:#00c9e0; }
.ar-stat .al { font-size:.72rem; color:#4a6585; text-transform:uppercase; letter-spacing:.06em; margin-top:4px; }
.ar-table { width:100%; border-collapse:collapse; font-size:.85rem; }
.ar-table th { padding:10px 14px; text-align:left; color:#4a6585; font-size:.7rem; text-transform:uppercase; letter-spacing:.06em; border-bottom:1px solid #1a3050; }
.ar-table td { padding:11px 14px; border-bottom:1px solid rgba(26,48,80,.5); color:#dce8f8; vertical-align:top; }
.ar-table tr:last-child td { border-bottom:none; }
.ar-table tr:hover td { background:rgba(14,30,53,.6); }
.ar-id { color:#4a6585; font-weight:700; }
.ar-seller { display:inline-block; background:rgba(79,142,247,.1); color:#4f8ef7; border-radius:20px; padding:2px 10px; font-size:.75rem; font-weight:700; }
.ar-items { color:#94a3b8; font-size:.8rem; line-height:1.6; }
.ar-total { color:#22d97a; font-weight:800; white-space:nowrap; }
.ar-date { color:#dce8f8; white-space:nowrap; }
.ar-empty { text-align:center; padding:40px; color:#4a6585; }
</style>

<div class="ar-wrap">
<a class="back" href="report.php">← Back</a>
<div class="page-title">🗄️ Sales Archive</div>

<div class="ar-stats">
    <div class="ar-stat">
        <div class="av"><?= number_format($total_archive['t'],2) ?> DA</div>
        <div class="al">Total Archived Revenue</div>
    </div>
    <div class="ar-stat">
        <div class="av"><?= $total_archive['nb'] ?></div>
        <div class="al">Total Archived Sales</div>
    </div>
</div>

<div class="box">
    <div class="box-title">🧾 Archived Sales</div>
    <table class="ar-table">
        <tr><th>#</th><th>Date</th><th>Seller</th><th>Items</th><th>Total</th></tr>
        <?php
        $q = mysqli_query($conn,
            "SELECT va.id, va.date, u.username,
             GROUP_CONCAT(CONCAT(m.nom,' x',via.quantite) ORDER BY m.nom SEPARATOR '||') as items,
             SUM(via.total) as total
             FROM ventes_archive va
             JOIN users u ON u.id=va.user_id
             JOIN vente_items_archive via ON via.vente_id=va.id
             JOIN medicaments m ON m.id=via.med_id
             GROUP BY va.id ORDER BY va.date DESC, va.id DESC");
        $found = false;
        while($r = mysqli_fetch_assoc($q)):
        $found = true;
        $items = array_map('trim', explode('||', $r['items']));
        ?>
        <tr>
            <td class="ar-id">#<?= $r['id'] ?></td>
            <td class="ar-date"><?= date('d/m/Y', strtotime($r['date'])) ?></td>
            <td><span class="ar-seller"><?= htmlspecialchars($r['username']) ?></span></td>
            <td class="ar-items">
                <?php foreach($items as $item): ?>
                <span style="display:inline-block;background:rgba(0,201,224,.07);border:1px solid rgba(0,201,224,.15);border-radius:5px;padding:1px 8px;margin:2px 2px 2px 0;font-size:.78rem;color:#a0c4d8">
                    <?= htmlspecialchars($item) ?>
                </span>
                <?php endforeach; ?>
            </td>
            <td class="ar-total"><?= number_format($r['total'],2) ?> DA</td>
        </tr>
        <?php endwhile; ?>
        <?php if(!$found): ?>
        <tr><td colspan="5" class="ar-empty">No archived sales found.</td></tr>
        <?php endif; ?>
    </table>
</div>
</div></body></html>
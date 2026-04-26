<?php include("database.php"); include("topbar.php");
if($_SESSION['role'] !== 'admin'){ header("Location: index.php"); exit; }

$id  = (int)$_GET['id'];
$med = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM medicaments WHERE id=$id"));
if(!$med){ header("Location: stock.php"); exit; }

$msg = '';

// Save name/price/min
if(isset($_POST['save'])){
    $nom  = mysqli_real_escape_string($conn, $_POST['nom']);
    $prix = (float)$_POST['prix'];
    $min  = (int)$_POST['stock_min'];
    mysqli_query($conn,"UPDATE medicaments SET nom='$nom',prix=$prix,stock_min=$min WHERE id=$id");
    $msg = '<div class="alert alert-success">✅ Updated!</div>';
    $med = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM medicaments WHERE id=$id"));
}

// Add new stock batch
if(isset($_POST['add_stock'])){
    $qty = (int)$_POST['qty'];
    $exp = $_POST['date_expiration'] ?: null;
    $ev  = $exp ? "'$exp'" : "NULL";
    if($qty > 0){
        mysqli_query($conn,"INSERT INTO stocks (med_id,quantite,date_expiration,date_ajout) VALUES ($id,$qty,$ev,CURDATE())");
        mysqli_query($conn,"UPDATE medicaments SET stock=stock+$qty WHERE id=$id");
        $msg = '<div class="alert alert-success">✅ Stock batch added!</div>';
        $med = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM medicaments WHERE id=$id"));
    }
}

// Dismiss expired batch
if(isset($_GET['dismiss_batch'])){
    $bid = (int)$_GET['dismiss_batch'];
    $b   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM stocks WHERE id=$bid AND med_id=$id"));
    if($b){
        mysqli_query($conn,"UPDATE medicaments SET stock=stock-{$b['quantite']} WHERE id=$id AND stock>0");
        mysqli_query($conn,"DELETE FROM stocks WHERE id=$bid");
        $msg = '<div class="alert alert-success">✅ Expired batch dismissed.</div>';
        $med = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM medicaments WHERE id=$id"));
    }
}
?>

<div class="wrapper">
<a class="back" href="stock.php">← Back to Stock</a>
<div class="page-title">✏️ Edit — <?= htmlspecialchars($med['nom']) ?></div>
<?= $msg ?>

<!-- Settings -->
<div class="box">
    <div class="box-title">⚙️ Settings</div>
    <form class="simple" method="POST">
        <div class="row2">
            <div><label>Name *</label><input name="nom" value="<?= htmlspecialchars($med['nom']) ?>" required></div>
            <div><label>Price (DA) *</label><input name="prix" type="number" step="0.01" value="<?= $med['prix'] ?>" required></div>
        </div>
        <div><label>Min Stock Alert</label><input name="stock_min" type="number" min="0" value="<?= $med['stock_min'] ?>" style="max-width:160px"></div>
        <div class="submit-row">
            <button type="submit" name="save" class="btn btn-cyan">💾 Save</button>
            <a href="stock.php" class="btn btn-gray">Cancel</a>
        </div>
    </form>
</div>

<!-- Add stock batch -->
<div class="box">
    <div class="box-title">
        📦 Add New Stock Batch
        <span style="font-size:.78rem;color:#64748b;font-weight:normal">
            total: <strong style="color:#00bcd4"><?= $med['stock'] ?> units</strong>
        </span>
    </div>
    <form class="simple" method="POST">
        <div class="row2">
            <div><label>Quantity *</label><input name="qty" type="number" min="1" placeholder="e.g. 100" required></div>
            <div><label>Expiration Date</label><input name="date_expiration" type="date"></div>
        </div>
        <div class="submit-row">
            <button type="submit" name="add_stock" class="btn btn-cyan">+ Add Stock</button>
        </div>
    </form>
</div>

<!-- Batches list -->
<div class="box">
    <div class="box-title">📋 Stock Batches — sold closest to expiry first</div>
    <table class="tbl">
        <tr><th>#</th><th>Qty</th><th>Date Added</th><th>Expiry</th><th>Priority</th><th>Action</th></tr>
        <?php
        $bs = mysqli_query($conn,"SELECT * FROM stocks WHERE med_id=$id AND quantite>0 ORDER BY date_expiration ASC, date_ajout ASC");
        $p = 1; $has = false;
        while($b = mysqli_fetch_assoc($bs)):
            $has = true;
            $d = $b['date_expiration'] ? (strtotime($b['date_expiration'])-time())/86400 : 9999;
            $is_expired = $b['date_expiration'] && $d < 0;

            if($is_expired)                            $pc = '<span class="badge badge-low">EXPIRED</span>';
            elseif($b['date_expiration'] && $d < 90)  $pc = '<span class="badge badge-warn">URGENT ⚠️</span>';
            elseif($p === 1)                           $pc = '<span class="badge badge-ok">NEXT TO SELL</span>';
            else                                       $pc = '—';
        ?>
        <tr style="<?= $is_expired ? 'opacity:.6' : '' ?>">
            <td style="color:#64748b"><?= $p ?></td>
            <td><strong><?= $b['quantite'] ?></strong></td>
            <td><?= date('d/m/Y',strtotime($b['date_ajout'])) ?></td>
            <td style="color:<?= $is_expired ? '#f87171' : ($d<90 ? '#fcd34d' : '#6ee7b7') ?>">
                <?= $b['date_expiration'] ? date('d/m/Y',strtotime($b['date_expiration'])) : '—' ?>
            </td>
            <td><?= $pc ?></td>
            <td>
                <?php if($is_expired): ?>
                <a href="editmed.php?id=<?= $id ?>&dismiss_batch=<?= $b['id'] ?>"
                   onclick="return confirm('Dismiss this expired batch of <?= $b['quantite'] ?> units?')"
                   class="btn btn-red" style="font-size:.78rem;padding:5px 12px">
                    🗑️ Dismiss
                </a>
                <?php else: ?>
                <span style="color:#334155;font-size:.78rem">—</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php $p++; endwhile; ?>
        <?php if(!$has): ?>
        <tr><td colspan="6" style="text-align:center;color:#64748b;padding:20px">No batches yet.</td></tr>
        <?php endif; ?>
    </table>
</div>

</div></body></html>

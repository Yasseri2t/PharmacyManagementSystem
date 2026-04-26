<?php include("database.php"); include("topbar.php");
if($_SESSION['role'] !== 'admin'){ header("Location: index.php"); exit; }

$msg = '';

// Add new medicine
if(isset($_POST['add_medicine'])){
    $nom  = mysqli_real_escape_string($conn, $_POST['nom']);
    $prix = (float)$_POST['prix'];
    $min  = (int)$_POST['stock_min'];
    $qty  = (int)$_POST['stock'];
    $exp  = $_POST['date_expiration'] ?: null;
    $ev   = $exp ? "'$exp'" : "NULL";
    mysqli_query($conn,"INSERT INTO medicaments (nom,prix,stock,stock_min,date_expiration) VALUES ('$nom',$prix,$qty,$min,$ev)");
    $mid = mysqli_insert_id($conn);
    mysqli_query($conn,"INSERT INTO stocks (med_id,quantite,date_expiration,date_ajout) VALUES ($mid,$qty,$ev,CURDATE())");
    $msg = '<div class="alert alert-success">✅ Medicine added!</div>';
}

// Delete medicine
if(isset($_GET['delete'])){
    $did = (int)$_GET['delete'];
    mysqli_query($conn,"DELETE FROM stocks WHERE med_id=$did");
    mysqli_query($conn,"DELETE FROM medicaments WHERE id=$did");
    header("Location: stock.php"); exit;
}

// Dismiss expired batch
if(isset($_GET['dismiss_batch'])){
    $bid = (int)$_GET['dismiss_batch'];
    $mid = (int)$_GET['med_id'];
    // Get batch quantity to subtract from total stock
    $b = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM stocks WHERE id=$bid"));
    if($b){
        mysqli_query($conn,"UPDATE medicaments SET stock=stock-{$b['quantite']} WHERE id=$mid AND stock>0");
        mysqli_query($conn,"DELETE FROM stocks WHERE id=$bid");
        $msg = '<div class="alert alert-success">✅ Expired batch dismissed.</div>';
    }
}

echo $msg;

// Search
$search = trim($_GET['search'] ?? '');
$where  = $search ? "WHERE nom LIKE '%" . mysqli_real_escape_string($conn,$search) . "%'" : "";
?>

<div class="wrapper">
<a class="back" href="index.php">← Back</a>
<div class="page-title">💊 Stock Management</div>

<!-- Add Medicine -->
<div class="box">
    <div class="box-title">➕ Add New Medicine</div>
    <form class="simple" method="POST">
        <div class="row2">
            <div><label>Name *</label><input name="nom" placeholder="e.g. Paracetamol 500mg" required></div>
            <div><label>Price (DA) *</label><input name="prix" type="number" step="0.01" min="0" required></div>
        </div>
        <div class="row2">
            <div><label>Initial Quantity *</label><input name="stock" type="number" min="1" required></div>
            <div><label>Min Stock Alert</label><input name="stock_min" type="number" min="0" value="10"></div>
        </div>
        <div><label>Expiration Date</label><input name="date_expiration" type="date" style="max-width:200px"></div>
        <div class="submit-row">
            <button type="submit" name="add_medicine" class="btn btn-cyan">✅ Add Medicine</button>
        </div>
    </form>
</div>

<!-- Stock Table -->
<div class="box">
    <div class="box-title">
        📦 Current Stock
        <span style="font-size:.76rem;color:#64748b;font-weight:normal">— click row to see batches</span>
    </div>

    <!-- Search bar -->
    <div style="padding:12px 18px;border-bottom:1px solid #1e3a5f">
        <form method="GET" style="display:flex;gap:10px;align-items:center">
            <input type="text" name="search" placeholder="🔍 Search medicine..."
                   value="<?= htmlspecialchars($search) ?>"
                   style="flex:1;max-width:320px;padding:8px 14px;border:1.5px solid #1e3a5f;
                          border-radius:7px;background:#0d1117;color:#e2e8f0;font-size:.9rem">
            <button type="submit" class="btn btn-cyan" style="padding:8px 18px">Search</button>
            <?php if($search): ?>
            <a href="stock.php" class="btn btn-gray" style="padding:8px 14px">✕ Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <table class="tbl">
        <tr><th>Medicine</th><th>Price</th><th>Stock</th><th>Status</th><th>Next Expiry</th><th>Actions</th></tr>
        <?php
        $res = mysqli_query($conn,"SELECT m.*,
            (SELECT MIN(s.date_expiration) FROM stocks s WHERE s.med_id=m.id AND s.quantite>0) as next_exp
            FROM medicaments m $where ORDER BY m.nom");

        if(mysqli_num_rows($res) === 0):
        ?>
        <tr><td colspan="6" style="text-align:center;padding:24px;color:#64748b">
            No medicines found<?= $search ? ' for "<strong style="color:#00bcd4">'.htmlspecialchars($search).'</strong>"' : '' ?>.
        </td></tr>
        <?php else: while($r = mysqli_fetch_assoc($res)):
            if($r['stock'] <= 0)                      $badge = '<span class="badge badge-low">OUT</span>';
            elseif($r['stock'] <= $r['stock_min'])    $badge = '<span class="badge badge-low">LOW</span>';
            elseif($r['stock'] <= $r['stock_min']*2)  $badge = '<span class="badge badge-warn">WARN</span>';
            else                                       $badge = '<span class="badge badge-ok">OK</span>';

            $exp_badge = '—';
            if($r['next_exp']){
                $days = (strtotime($r['next_exp'])-time())/86400;
                if($days < 0)    $exp_badge = '<span class="badge badge-low">EXPIRED</span>';
                elseif($days<90) $exp_badge = '<span class="badge badge-warn">'.date('d/m/Y',strtotime($r['next_exp'])).' ⚠️</span>';
                else             $exp_badge = '<span class="badge badge-ok-exp">'.date('d/m/Y',strtotime($r['next_exp'])).'</span>';
            }
        ?>
        <!-- Main row -->
        <tr class="clickable" onclick="toggle(<?= $r['id'] ?>)">
            <td><strong><?= $r['nom'] ?></strong></td>
            <td><?= number_format($r['prix'],2) ?> DA</td>
            <td><strong><?= $r['stock'] ?></strong></td>
            <td><?= $badge ?></td>
            <td><?= $exp_badge ?></td>
            <td onclick="event.stopPropagation()">
                <a href="editmed.php?id=<?= $r['id'] ?>" class="btn btn-blue" style="font-size:.78rem;padding:5px 10px">Edit</a>
                <a href="stock.php?delete=<?= $r['id'] ?>&search=<?= urlencode($search) ?>"
                   onclick="return confirm('Delete <?= addslashes($r['nom']) ?>?')"
                   class="btn btn-red" style="font-size:.78rem;padding:5px 10px">Del</a>
            </td>
        </tr>

        <!-- Batches row (hidden) -->
        <tr id="b<?= $r['id'] ?>" style="display:none">
            <td colspan="6" style="padding:0 16px 14px;background:#081629">
                <div style="font-size:.8rem;color:#00bcd4;font-weight:bold;padding:10px 0 6px">
                    📋 Stock Batches — sold closest to expiry first
                </div>
                <table class="tbl" style="font-size:.82rem">
                    <tr><th>#</th><th>Qty</th><th>Date Added</th><th>Expiry</th><th>Priority</th><th>Action</th></tr>
                    <?php
                    $bs = mysqli_query($conn,"SELECT * FROM stocks WHERE med_id={$r['id']} AND quantite>0 ORDER BY date_expiration ASC, date_ajout ASC");
                    $p = 1; $has = false;
                    while($b = mysqli_fetch_assoc($bs)):
                        $has = true;
                        $d = $b['date_expiration'] ? (strtotime($b['date_expiration'])-time())/86400 : 9999;
                        $is_expired = $b['date_expiration'] && $d < 0;

                        if($is_expired)              $pc = '<span class="badge badge-low">EXPIRED</span>';
                        elseif($b['date_expiration'] && $d<90) $pc = '<span class="badge badge-warn">URGENT</span>';
                        elseif($p===1)               $pc = '<span class="badge badge-ok">NEXT</span>';
                        else                         $pc = '—';
                    ?>
                    <tr style="<?= $is_expired ? 'opacity:.6' : '' ?>">
                        <td style="color:#64748b"><?= $p ?></td>
                        <td><strong><?= $b['quantite'] ?></strong></td>
                        <td><?= date('d/m/Y',strtotime($b['date_ajout'])) ?></td>
                        <td><?= $b['date_expiration'] ? date('d/m/Y',strtotime($b['date_expiration'])) : '—' ?></td>
                        <td><?= $pc ?></td>
                        <td>
                            <?php if($is_expired): ?>
                            <a href="stock.php?dismiss_batch=<?= $b['id'] ?>&med_id=<?= $r['id'] ?>&search=<?= urlencode($search) ?>"
                               onclick="return confirm('Dismiss this expired batch? Stock will be reduced by <?= $b['quantite'] ?>.')"
                               class="btn btn-red" style="font-size:.75rem;padding:4px 10px">
                                🗑️ Dismiss
                            </a>
                            <?php else: ?>
                            <span style="color:#334155;font-size:.78rem">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php $p++; endwhile; ?>
                    <?php if(!$has): ?>
                    <tr><td colspan="6" style="color:#64748b;padding:12px;text-align:center">No batches.</td></tr>
                    <?php endif; ?>
                </table>
            </td>
        </tr>
        <?php endwhile; endif; ?>
    </table>
</div>

<script>
function toggle(id){
    const row = document.getElementById('b'+id);
    document.querySelectorAll('[id^="b"]').forEach(r => { if(r.id!=='b'+id) r.style.display='none'; });
    row.style.display = row.style.display==='none' ? 'table-row' : 'none';
}

// Keep batch open after dismiss/reload
<?php if(isset($_GET['dismiss_batch'])): ?>
window.addEventListener('load', () => toggle(<?= (int)$_GET['med_id'] ?>));
<?php endif; ?>
</script>

</div></body></html>

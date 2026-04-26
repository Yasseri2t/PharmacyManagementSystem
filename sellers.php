<?php include("database.php"); include("topbar.php");
if($_SESSION['role'] !== 'admin'){ header("Location: index.php"); exit; }

$msg = '';
if(isset($_GET['delete'])){
    $did = (int)$_GET['delete'];
    mysqli_query($conn,"DELETE FROM users WHERE id=$did AND role='seller'");
    $msg = '<div class="alert alert-success">✅ Seller removed.</div>';
}
?>

<div class="wrapper">
<a class="back" href="index.php">← Back</a>
<div class="page-title">👥 Sellers List</div>
<?= $msg ?>

<div class="box">
    <div class="box-title">
        👥 All Sellers
        <a href="addseller.php" class="btn btn-cyan" style="font-size:.8rem;padding:5px 14px">+ Add Seller</a>
    </div>
    <table class="tbl">
        <tr><th>#</th><th>Username</th><th>Full Name</th><th>Phone</th><th>Action</th></tr>
        <?php
        $res = mysqli_query($conn,"SELECT * FROM users WHERE role='seller' ORDER BY id DESC");
        while($r = mysqli_fetch_assoc($res)):
        ?>
        <tr>
            <td style="color:#64748b"><?= $r['id'] ?></td>
            <td><strong><?= $r['username'] ?></strong></td>
            <td><?= $r['fullname'] ?: '—' ?></td>
            <td><?= $r['phone'] ?: '—' ?></td>
            <td>
                <a href="sellers.php?delete=<?= $r['id'] ?>"
                   onclick="return confirm('Remove <?= addslashes($r['username']) ?>?')"
                   class="btn btn-red" style="font-size:.8rem;padding:5px 12px">Remove</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
</div>

</div></body></html>

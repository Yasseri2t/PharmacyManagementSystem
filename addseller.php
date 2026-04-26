<?php include("database.php"); include("topbar.php");
if($_SESSION['role'] !== 'admin'){ header("Location: index.php"); exit; }

$msg = '';
if(isset($_POST['add'])){
    $u  = mysqli_real_escape_string($conn, $_POST['user']);
    $p  = mysqli_real_escape_string($conn, $_POST['pass']);
    $fn = mysqli_real_escape_string($conn, $_POST['fullname']);
    $ph = mysqli_real_escape_string($conn, $_POST['phone']);
    if($u && $p){
        $chk = mysqli_query($conn,"SELECT id FROM users WHERE username='$u'");
        if(mysqli_num_rows($chk)){
            $msg = '<div class="alert alert-error">❌ Username already exists.</div>';
        } else {
            mysqli_query($conn,"INSERT INTO users (username,password,role,fullname,phone) VALUES ('$u','$p','seller','$fn','$ph')");
            $msg = '<div class="alert alert-success">✅ Seller added!</div>';
        }
    } else {
        $msg = '<div class="alert alert-error">❌ Username and password required.</div>';
    }
}
?>

<div class="wrapper">
<a class="back" href="index.php">← Back</a>
<div class="page-title">👤 Add New Seller</div>
<?= $msg ?>

<div class="box">
    <div class="box-title">👤 Seller Information</div>
    <form class="simple" method="POST">
        <div class="row2">
            <div><label>Username *</label><input name="user" placeholder="e.g. john_doe" required></div>
            <div><label>Password *</label><input name="pass" placeholder="Password" required></div>
        </div>
        <div class="row2">
            <div><label>Full Name</label><input name="fullname" placeholder="e.g. John Doe"></div>
            <div><label>Phone</label><input name="phone" placeholder="e.g. 0555123456"></div>
        </div>
        <div class="submit-row">
            <button type="submit" name="add" class="btn btn-cyan">✅ Add Seller</button>
            <a href="index.php" class="btn btn-gray">Cancel</a>
        </div>
    </form>
</div>

</div></body></html>

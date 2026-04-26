<?php
session_start();
$conn = mysqli_connect("localhost","root","","pharma");
if(!$conn){ die("DB ERROR: " . mysqli_connect_error()); }
?>

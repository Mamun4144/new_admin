<?php
session_start();
if(!isset($_SESSION['UserName'])){ header("Location: login.html"); exit; }

if(!isset($_GET['bill_id'])){ exit('No bill ID provided'); }

$bill_id = $_GET['bill_id'];
$userName = $_SESSION['UserName'];

$conn = new mysqli("localhost","root","","admin");
if($conn->connect_error) die("Connection failed: ".$conn->connect_error);
$conn->set_charset("utf8mb4");

$stmt = $conn->prepare("DELETE FROM Bills WHERE bill_id = ? AND userName = ?");
$stmt->bind_param("ss", $bill_id, $userName);
$stmt->execute();
$stmt->close();
$conn->close();

echo "<script>alert('Bill deleted successfully'); window.location='my_bills.php';</script>";
?>

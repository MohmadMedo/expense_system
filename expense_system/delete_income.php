<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id']) || empty($_GET['id'])){
    $_SESSION['error_message'] = "Income record not found.";
    header("Location: income_list.php");
    exit();
}

$id = (int) $_GET['id'];
$user_id = (int) $_SESSION['user_id'];

$check = mysqli_query($conn, "
    SELECT * FROM income
    WHERE id='$id' AND user_id='$user_id'
    LIMIT 1
");

if(!$check || mysqli_num_rows($check) == 0){
    $_SESSION['error_message'] = "Income record not found or access denied.";
    header("Location: income_list.php");
    exit();
}

$delete = mysqli_query($conn, "
    DELETE FROM income
    WHERE id='$id' AND user_id='$user_id'
");

if($delete){
    $_SESSION['success_message'] = "Income deleted successfully.";
} else {
    $_SESSION['error_message'] = "Failed to delete income.";
}

header("Location: income_list.php");
exit();
?>
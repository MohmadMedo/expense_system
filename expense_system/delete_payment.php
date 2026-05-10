<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(
    !isset($_GET['id']) || empty($_GET['id']) ||
    !isset($_GET['group']) || empty($_GET['group'])
){
    $_SESSION['error_message'] = "Payment record not found.";
    header("Location: groups.php");
    exit();
}

$id = (int) $_GET['id'];
$group = (int) $_GET['group'];
$current_user = (int) $_SESSION['user_id'];

$group_check = mysqli_query($conn, "
    SELECT id
    FROM groups
    WHERE id='$group' AND created_by='$current_user'
    LIMIT 1
");

if(!$group_check || mysqli_num_rows($group_check) == 0){
    $_SESSION['error_message'] = "Access denied.";
    header("Location: groups.php");
    exit();
}

$payment_check = mysqli_query($conn, "
    SELECT *
    FROM member_payments
    WHERE id='$id' AND group_id='$group'
    LIMIT 1
");

if(!$payment_check || mysqli_num_rows($payment_check) == 0){
    $_SESSION['error_message'] = "Payment record not found.";
    header("Location: group_dashboard.php?id=$group");
    exit();
}

$delete = mysqli_query($conn, "
    DELETE FROM member_payments
    WHERE id='$id' AND group_id='$group'
");

if($delete){
    $_SESSION['success_message'] = "Payment record deleted successfully.";
} else {
    $_SESSION['error_message'] = "Failed to delete payment record.";
}

header("Location: group_dashboard.php?id=$group");
exit();
?>
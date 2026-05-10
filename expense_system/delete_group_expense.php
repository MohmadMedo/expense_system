<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(
    !isset($_GET['id']) || empty($_GET['id']) ||
    !isset($_GET['group_id']) || empty($_GET['group_id'])
){
    $_SESSION['error_message'] = "Group expense record not found.";
    header("Location: groups.php");
    exit();
}

$id = (int) $_GET['id'];
$group_id = (int) $_GET['group_id'];
$current_user = (int) $_SESSION['user_id'];

$group_check = mysqli_query($conn, "
    SELECT id
    FROM groups
    WHERE id='$group_id' AND created_by='$current_user'
    LIMIT 1
");

if(!$group_check || mysqli_num_rows($group_check) == 0){
    $_SESSION['error_message'] = "Access denied.";
    header("Location: groups.php");
    exit();
}

$expense_check = mysqli_query($conn, "
    SELECT *
    FROM group_expenses
    WHERE id='$id' AND group_id='$group_id'
    LIMIT 1
");

if(!$expense_check || mysqli_num_rows($expense_check) == 0){
    $_SESSION['error_message'] = "Group expense record not found.";
    header("Location: group_dashboard.php?id=$group_id");
    exit();
}

$delete = mysqli_query($conn, "
    DELETE FROM group_expenses
    WHERE id='$id' AND group_id='$group_id'
");

if($delete){
    $_SESSION['success_message'] = "Group expense deleted successfully.";
} else {
    $_SESSION['error_message'] = "Failed to delete group expense.";
}

header("Location: group_dashboard.php?id=$group_id");
exit();
?>
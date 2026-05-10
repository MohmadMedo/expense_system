<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id']) || empty($_GET['id'])){
    $_SESSION['error_message'] = "Group not found.";
    header("Location: groups.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$group_id = (int) $_GET['id'];


$check = mysqli_query($conn, "
    SELECT id
    FROM groups
    WHERE id='$group_id' AND created_by='$user_id'
    LIMIT 1
");

if(!$check || mysqli_num_rows($check) == 0){
    $_SESSION['error_message'] = "Group not found or access denied.";
    header("Location: groups.php");
    exit();
}

mysqli_begin_transaction($conn);

try {
    $delete_settlements = mysqli_query($conn, "
        DELETE FROM settlements
        WHERE group_id='$group_id'
    ");

    if(!$delete_settlements){
        throw new Exception("Failed to delete settlements.");
    }

    $delete_payments = mysqli_query($conn, "
        DELETE FROM member_payments
        WHERE group_id='$group_id'
    ");

    if(!$delete_payments){
        throw new Exception("Failed to delete member payments.");
    }

    $delete_members = mysqli_query($conn, "
        DELETE FROM group_members
        WHERE group_id='$group_id'
    ");

    if(!$delete_members){
        throw new Exception("Failed to delete group members.");
    }

    $delete_expenses = mysqli_query($conn, "
        DELETE FROM group_expenses
        WHERE group_id='$group_id'
    ");

    if(!$delete_expenses){
        throw new Exception("Failed to delete group expenses.");
    }

    $delete_group = mysqli_query($conn, "
        DELETE FROM groups
        WHERE id='$group_id' AND created_by='$user_id'
    ");

    if(!$delete_group){
        throw new Exception("Failed to delete group.");
    }

    mysqli_commit($conn);

    $_SESSION['success_message'] = "Group deleted successfully.";
    header("Location: groups.php");
    exit();

} catch (Exception $e) {
    mysqli_rollback($conn);

    $_SESSION['error_message'] = $e->getMessage();
    header("Location: groups.php");
    exit();
}
?>
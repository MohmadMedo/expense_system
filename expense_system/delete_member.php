<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(
    !isset($_GET['user_id']) || empty($_GET['user_id']) ||
    !isset($_GET['group_id']) || empty($_GET['group_id'])
){
    $_SESSION['error_message'] = "Member or group not found.";
    header("Location: groups.php");
    exit();
}

$user_id = (int) $_GET['user_id'];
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

$member_check = mysqli_query($conn, "
    SELECT *
    FROM group_members
    WHERE user_id='$user_id' AND group_id='$group_id'
    LIMIT 1
");

if(!$member_check || mysqli_num_rows($member_check) == 0){
    $_SESSION['error_message'] = "Member not found in this group.";
    header("Location: group_dashboard.php?id=$group_id");
    exit();
}

mysqli_begin_transaction($conn);

try {
    $delete_payment = mysqli_query($conn, "
        DELETE FROM member_payments
        WHERE user_id='$user_id' AND group_id='$group_id'
    ");

    if(!$delete_payment){
        throw new Exception("Failed to delete member payment record.");
    }

    $delete_member = mysqli_query($conn, "
        DELETE FROM group_members
        WHERE user_id='$user_id' AND group_id='$group_id'
    ");

    if(!$delete_member){
        throw new Exception("Failed to remove member.");
    }

    mysqli_commit($conn);

    $_SESSION['success_message'] = "Member removed successfully.";
    header("Location: group_dashboard.php?id=$group_id");
    exit();

} catch (Exception $e) {
    mysqli_rollback($conn);

    $_SESSION['error_message'] = $e->getMessage();
    header("Location: group_dashboard.php?id=$group_id");
    exit();
}
?>
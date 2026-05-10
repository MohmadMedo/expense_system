<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(
    !isset($_GET['group_id']) ||
    !isset($_GET['payer']) ||
    !isset($_GET['receiver']) ||
    !isset($_GET['amount'])
){
    $_SESSION['error_message'] = "Missing settlement data.";
    header("Location: groups.php");
    exit();
}

$group_id = intval($_GET['group_id']);
$payer    = intval($_GET['payer']);
$receiver = intval($_GET['receiver']);
$amount   = round(floatval($_GET['amount']), 2);

if($group_id <= 0 || $payer <= 0 || $receiver <= 0 || $amount <= 0){
    $_SESSION['error_message'] = "Invalid settlement data.";
    header("Location: group_dashboard.php?id=$group_id");
    exit();
}

if($payer == $receiver){
    $_SESSION['error_message'] = "Payer and receiver cannot be the same member.";
    header("Location: group_dashboard.php?id=$group_id");
    exit();
}

mysqli_begin_transaction($conn);

try {
    $check_payer = mysqli_query($conn, "
        SELECT id, paid_amount
        FROM member_payments
        WHERE group_id='$group_id' AND user_id='$payer'
        LIMIT 1
    ");

    if(!$check_payer || mysqli_num_rows($check_payer) == 0){
        throw new Exception("Payer payment record not found.");
    }

    $check_receiver = mysqli_query($conn, "
        SELECT id, paid_amount
        FROM member_payments
        WHERE group_id='$group_id' AND user_id='$receiver'
        LIMIT 1
    ");

    if(!$check_receiver || mysqli_num_rows($check_receiver) == 0){
        throw new Exception("Receiver payment record not found.");
    }

    $update_payer = mysqli_query($conn, "
        UPDATE member_payments
        SET paid_amount = paid_amount + $amount
        WHERE group_id='$group_id'
        AND user_id='$payer'
    ");

    if(!$update_payer){
        throw new Exception("Failed to update payer payment.");
    }

    $update_receiver = mysqli_query($conn, "
        UPDATE member_payments
        SET paid_amount = paid_amount - $amount
        WHERE group_id='$group_id'
        AND user_id='$receiver'
    ");

    if(!$update_receiver){
        throw new Exception("Failed to update receiver payment.");
    }

    mysqli_commit($conn);

    $_SESSION['success_message'] = "Settlement completed successfully.";
    header("Location: group_dashboard.php?id=$group_id");
    exit();

} catch (Exception $e) {
    mysqli_rollback($conn);

    $_SESSION['error_message'] = $e->getMessage();
    header("Location: group_dashboard.php?id=$group_id");
    exit();
}
?>
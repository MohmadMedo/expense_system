<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id']) || !isset($_GET['group'])){
    $_SESSION['error_message'] = "Payment record not found.";
    header("Location: groups.php");
    exit();
}

$id = (int) $_GET['id'];
$group = (int) $_GET['group'];
$form_error = "";

/* ===== PAYMENT INFO ===== */
$payment_result = mysqli_query($conn, "
    SELECT member_payments.*, users.name
    FROM member_payments
    JOIN users ON users.id = member_payments.user_id
    WHERE member_payments.id='$id'
    LIMIT 1
");

if(!$payment_result || mysqli_num_rows($payment_result) == 0){
    $_SESSION['error_message'] = "Payment record not found.";
    header("Location: group_dashboard.php?id=$group");
    exit();
}

$row = mysqli_fetch_assoc($payment_result);

/* ===== GROUP INFO ===== */
$group_result = mysqli_query($conn, "
    SELECT * FROM groups
    WHERE id='$group'
    LIMIT 1
");

if(!$group_result || mysqli_num_rows($group_result) == 0){
    $_SESSION['error_message'] = "Group not found.";
    header("Location: groups.php");
    exit();
}

$group_info = mysqli_fetch_assoc($group_result);

/* ===== UPDATE PAYMENT ===== */
if(isset($_POST['update'])){
    $amount = trim($_POST['paid_amount']);

    if($amount === ""){
        $form_error = "Please enter a payment amount.";
    } elseif($amount < 0){
        $form_error = "Amount cannot be negative.";
    } else {
        $update = mysqli_query($conn, "
            UPDATE member_payments
            SET paid_amount='$amount'
            WHERE id='$id'
        ");

        if($update){
            $_SESSION['success_message'] = "Payment updated successfully.";
            header("Location: group_dashboard.php?id=$group");
            exit();
        } else {
            $form_error = "Failed to update payment. Please try again.";
        }
    }
}
?>

<?php include "header.php"; ?>
<?php include "sidebar.php"; ?>

<div class="content">

    <div class="form-shell animate-fade-up delay-1">
        <div class="form-card animate-zoom delay-2">

            <div class="form-header">
                <h1 class="form-title">Edit Payment</h1>
                <p class="form-subtitle">
                    Update the payment for <strong><?php echo htmlspecialchars($row['name']); ?></strong>
                    in <strong><?php echo htmlspecialchars($group_info['group_name']); ?></strong>.
                </p>
            </div>

            <?php if(!empty($form_error)): ?>
                <div class="flash-message error animate-fade-up delay-2">
                    <span class="flash-icon">✖</span>
                    <span><?php echo htmlspecialchars($form_error); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" style="margin-bottom: 0; box-shadow: none; border: none; padding: 0; background: transparent;">
                <div class="input-grid">

                    <div class="input-group full">
                        <label for="paid_amount">Paid Amount</label>
                        <input
                            type="number"
                            step="0.01"
                            id="paid_amount"
                            name="paid_amount"
                            value="<?php echo htmlspecialchars($row['paid_amount']); ?>"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" name="update">Update Payment</button>
                    <a href="group_dashboard.php?id=<?php echo $group; ?>" class="btn-secondary">Back to Group</a>
                </div>

                <p class="form-note">This value will replace the current paid amount for this member.</p>
            </form>

        </div>
    </div>

</div>

<?php include "footer.php"; ?>
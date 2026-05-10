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
$form_error = "";

/* ===== GET OLD DATA ===== */
$income_result = mysqli_query($conn, "
    SELECT * FROM income
    WHERE id='$id' AND user_id='$user_id'
    LIMIT 1
");

if(!$income_result || mysqli_num_rows($income_result) == 0){
    $_SESSION['error_message'] = "Income record not found or access denied.";
    header("Location: income_list.php");
    exit();
}

$data = mysqli_fetch_assoc($income_result);

/* ===== UPDATE ===== */
if(isset($_POST['update'])){
    $source = trim($_POST['source']);
    $amount = trim($_POST['amount']);
    $date   = trim($_POST['income_date']);

    if($source === "" || $amount === "" || $date === ""){
        $form_error = "Please fill in all fields.";
    } elseif($amount <= 0){
        $form_error = "Amount must be greater than zero.";
    } else {
        $update = mysqli_query($conn, "
            UPDATE income
            SET source='$source',
                amount='$amount',
                income_date='$date'
            WHERE id='$id' AND user_id='$user_id'
        ");

        if($update){
            $_SESSION['success_message'] = "Income updated successfully.";
            header("Location: income_list.php");
            exit();
        } else {
            $form_error = "Failed to update income. Please try again.";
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
                <h1 class="form-title">Edit Income</h1>
                <p class="form-subtitle">Update your income details and save the changes.</p>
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
                        <label for="source">Source</label>
                        <input
                            type="text"
                            id="source"
                            name="source"
                            value="<?php echo htmlspecialchars($data['source']); ?>"
                            required
                        >
                    </div>

                    <div class="input-group">
                        <label for="amount">Amount</label>
                        <input
                            type="number"
                            step="0.01"
                            id="amount"
                            name="amount"
                            value="<?php echo htmlspecialchars($data['amount']); ?>"
                            required
                        >
                    </div>

                    <div class="input-group">
                        <label for="income_date">Date</label>
                        <input
                            type="date"
                            id="income_date"
                            name="income_date"
                            value="<?php echo htmlspecialchars($data['income_date']); ?>"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" name="update">Update Income</button>
                    <a href="income_list.php" class="btn-secondary">Back to Income List</a>
                </div>

                <p class="form-note">This will update the income source, amount, and date.</p>
            </form>

        </div>
    </div>

</div>

<?php include "footer.php"; ?>
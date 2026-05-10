<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id']) || empty($_GET['id'])){
    $_SESSION['error_message'] = "Expense record not found.";
    header("Location: dashboard.php");
    exit();
}

$id = (int) $_GET['id'];
$form_error = "";

/* ===== GET OLD DATA ===== */
$expense_result = mysqli_query($conn, "
    SELECT * FROM expenses
    WHERE id='$id'
    LIMIT 1
");

if(!$expense_result || mysqli_num_rows($expense_result) == 0){
    $_SESSION['error_message'] = "Expense record not found.";
    header("Location: dashboard.php");
    exit();
}

$row = mysqli_fetch_assoc($expense_result);

/* ===== UPDATE ===== */
if(isset($_POST['update'])){
    $title = trim($_POST['title']);
    $amount = trim($_POST['amount']);
    $category = trim($_POST['category']);
    $date = trim($_POST['date']);

    if($title === "" || $amount === "" || $category === "" || $date === ""){
        $form_error = "Please fill in all fields.";
    } elseif($amount <= 0){
        $form_error = "Amount must be greater than zero.";
    } else {
        $update = mysqli_query($conn, "
            UPDATE expenses SET
            title='$title',
            amount='$amount',
            category='$category',
            expense_date='$date'
            WHERE id='$id'
        ");

        if($update){
            $_SESSION['success_message'] = "Expense updated successfully.";
            header("Location: dashboard.php");
            exit();
        } else {
            $form_error = "Failed to update expense. Please try again.";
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
                <h1 class="form-title">Edit Expense</h1>
                <p class="form-subtitle">Update your expense details and save the changes.</p>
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
                        <label for="title">Expense Title</label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            value="<?php echo htmlspecialchars($row['title']); ?>"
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
                            value="<?php echo htmlspecialchars($row['amount']); ?>"
                            required
                        >
                    </div>

                    <div class="input-group">
                        <label for="category">Category</label>
                        <input
                            type="text"
                            id="category"
                            name="category"
                            value="<?php echo htmlspecialchars($row['category']); ?>"
                            required
                        >
                    </div>

                    <div class="input-group full">
                        <label for="date">Expense Date</label>
                        <input
                            type="date"
                            id="date"
                            name="date"
                            value="<?php echo htmlspecialchars($row['expense_date']); ?>"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" name="update">Update Expense</button>
                    <a href="dashboard.php" class="btn-secondary">Back to Dashboard</a>
                </div>

                <p class="form-note">Make sure the updated amount, category, and date are correct before saving.</p>
            </form>

        </div>
    </div>

</div>

<?php include "footer.php"; ?>
<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$form_error = "";

if(isset($_POST['add'])){
    $user_id  = $_SESSION['user_id'];
    $title    = $_POST['title'];
    $amount   = $_POST['amount'];
    $category = $_POST['category'];
    $date     = $_POST['date'];

    $sql = "INSERT INTO expenses
            (user_id, title, amount, category, expense_date)
            VALUES
            ('$user_id', '$title', '$amount', '$category', '$date')";

    if(mysqli_query($conn, $sql)){
        $_SESSION['success_message'] = "Expense added successfully.";
        header("Location: dashboard.php");
        exit();
    } else {
        $form_error = "Failed to add expense. Please try again.";
    }
}
?>

<?php include "header.php"; ?>
<?php include "sidebar.php"; ?>

<div class="content">

    <div class="form-shell animate-fade-up delay-1">
        <div class="form-card animate-zoom delay-2">

            <div class="form-header">
                <h1 class="form-title">Add Expense</h1>
                <p class="form-subtitle">Fill in the expense details and save it to your account.</p>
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
                            placeholder="Enter expense title"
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
                            placeholder="Enter amount"
                            required
                        >
                    </div>

                    <div class="input-group">
                        <label for="category">Category</label>
                        <input
                            type="text"
                            id="category"
                            name="category"
                            placeholder="Example: Food, Transport, Bills"
                        >
                    </div>

                    <div class="input-group full">
                        <label for="date">Expense Date</label>
                        <input
                            type="date"
                            id="date"
                            name="date"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" name="add">Add Expense</button>
                    <a href="dashboard.php" class="btn-secondary">Back to Dashboard</a>
                </div>

                <p class="form-note">Make sure the entered amount and date are correct before saving.</p>
            </form>

        </div>
    </div>

</div>

<?php include "footer.php"; ?>
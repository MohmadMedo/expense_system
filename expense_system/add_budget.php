<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$form_error = "";

/* ===== ADD BUDGET ===== */
if(isset($_POST['add'])){
    $category = trim($_POST['category']);
    $monthly_limit = trim($_POST['monthly_limit']);

    if($category === "" || $monthly_limit === ""){
        $form_error = "Please fill in all fields.";
    } elseif(!is_numeric($monthly_limit) || $monthly_limit <= 0){
        $form_error = "Monthly limit must be greater than zero.";
    } else {
        $check = mysqli_query($conn, "
            SELECT * FROM budgets
            WHERE user_id='$user_id' AND category='$category'
            LIMIT 1
        ");

        if(!$check){
            $form_error = "Database error: " . mysqli_error($conn);
        } elseif(mysqli_num_rows($check) > 0){
            $form_error = "This category already has a budget.";
        } else {
            $insert = mysqli_query($conn, "
                INSERT INTO budgets (user_id, category, monthly_limit)
                VALUES ('$user_id', '$category', '$monthly_limit')
            ");

            if($insert){
                $_SESSION['success_message'] = "Budget added successfully.";
                header("Location: budgets.php");
                exit();
            } else {
                $form_error = "Database error: " . mysqli_error($conn);
            }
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
                <h1 class="form-title">Add Budget</h1>
                <p class="form-subtitle">Set a monthly spending limit for one of your expense categories.</p>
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
                        <label for="category">Category</label>
                        <input
                            type="text"
                            id="category"
                            name="category"
                            placeholder="Example: Food, Transport, Bills"
                            required
                        >
                    </div>

                    <div class="input-group full">
                        <label for="monthly_limit">Monthly Limit</label>
                        <input
                            type="number"
                            step="0.01"
                            id="monthly_limit"
                            name="monthly_limit"
                            placeholder="Enter monthly budget limit"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" name="add">Save Budget</button>
                    <a href="dashboard.php" class="btn-secondary">Back to Dashboard</a>
                </div>

                <p class="form-note">Use the same category names you already use in your expenses so the analysis works correctly.</p>
            </form>

        </div>
    </div>

</div>

<?php include "footer.php"; ?>
<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id']) || empty($_GET['id'])){
    $_SESSION['error_message'] = "Budget record not found.";
    header("Location: budgets.php");
    exit();
}

$id = (int) $_GET['id'];
$user_id = (int) $_SESSION['user_id'];
$form_error = "";

/* ===== GET OLD DATA ===== */
$budget_result = mysqli_query($conn, "
    SELECT * FROM budgets
    WHERE id='$id' AND user_id='$user_id'
    LIMIT 1
");

if(!$budget_result || mysqli_num_rows($budget_result) == 0){
    $_SESSION['error_message'] = "Budget record not found or access denied.";
    header("Location: budgets.php");
    exit();
}

$row = mysqli_fetch_assoc($budget_result);

/* ===== UPDATE ===== */
if(isset($_POST['update'])){
    $category = trim($_POST['category']);
    $monthly_limit = trim($_POST['monthly_limit']);

    if($category === "" || $monthly_limit === ""){
        $form_error = "Please fill in all fields.";
    } elseif($monthly_limit <= 0){
        $form_error = "Monthly limit must be greater than zero.";
    } else {
        $check_duplicate = mysqli_query($conn, "
            SELECT * FROM budgets
            WHERE user_id='$user_id'
            AND category='$category'
            AND id != '$id'
            LIMIT 1
        ");

        if($check_duplicate && mysqli_num_rows($check_duplicate) > 0){
            $form_error = "Another budget with the same category already exists.";
        } else {
            $update = mysqli_query($conn, "
                UPDATE budgets
                SET category='$category', monthly_limit='$monthly_limit'
                WHERE id='$id' AND user_id='$user_id'
            ");

            if($update){
                $_SESSION['success_message'] = "Budget updated successfully.";
                header("Location: budgets.php");
                exit();
            } else {
                $form_error = "Failed to update budget. Please try again.";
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
                <h1 class="form-title">Edit Budget</h1>
                <p class="form-subtitle">Update your monthly budget for this category.</p>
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
                            value="<?php echo htmlspecialchars($row['category']); ?>"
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
                            value="<?php echo htmlspecialchars($row['monthly_limit']); ?>"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" name="update">Update Budget</button>
                    <a href="budgets.php" class="btn-secondary">Back to Budgets</a>
                </div>

                <p class="form-note">Use the same category naming style you use in your expenses.</p>
            </form>

        </div>
    </div>

</div>

<?php include "footer.php"; ?>
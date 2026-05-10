<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id']) || !isset($_GET['group_id'])){
    $_SESSION['error_message'] = "Expense record not found.";
    header("Location: groups.php");
    exit();
}

$id = (int) $_GET['id'];
$group_id = (int) $_GET['group_id'];
$form_error = "";

/* ===== EXPENSE INFO ===== */
$expense_result = mysqli_query($conn, "
    SELECT * FROM group_expenses
    WHERE id='$id'
    LIMIT 1
");

if(!$expense_result || mysqli_num_rows($expense_result) == 0){
    $_SESSION['error_message'] = "Expense record not found.";
    header("Location: group_dashboard.php?id=$group_id");
    exit();
}

$row = mysqli_fetch_assoc($expense_result);

/* ===== GROUP INFO ===== */
$group_result = mysqli_query($conn, "
    SELECT * FROM groups
    WHERE id='$group_id'
    LIMIT 1
");

if(!$group_result || mysqli_num_rows($group_result) == 0){
    $_SESSION['error_message'] = "Group not found.";
    header("Location: groups.php");
    exit();
}

$group_info = mysqli_fetch_assoc($group_result);

/* ===== UPDATE EXPENSE ===== */
if(isset($_POST['update'])){
    $title = trim($_POST['title']);
    $amount = trim($_POST['amount']);

    if($title === "" || $amount === ""){
        $form_error = "Please fill in all fields.";
    } elseif($amount <= 0){
        $form_error = "Amount must be greater than zero.";
    } else {
        $update = mysqli_query($conn, "
            UPDATE group_expenses
            SET title='$title', amount='$amount'
            WHERE id='$id'
        ");

        if($update){
            $_SESSION['success_message'] = "Group expense updated successfully.";
            header("Location: group_dashboard.php?id=$group_id");
            exit();
        } else {
            $form_error = "Failed to update group expense. Please try again.";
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
                <h1 class="form-title">Edit Group Expense</h1>
                <p class="form-subtitle">
                    Update this shared expense in <strong><?php echo htmlspecialchars($group_info['group_name']); ?></strong>.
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
                        <label for="title">Expense Title</label>
                        <input
                            type="text"
                            id="title"
                            name="title"
                            value="<?php echo htmlspecialchars($row['title']); ?>"
                            required
                        >
                    </div>

                    <div class="input-group full">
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

                </div>

                <div class="form-actions">
                    <button type="submit" name="update">Update Expense</button>
                    <a href="group_dashboard.php?id=<?php echo $group_id; ?>" class="btn-secondary">Back to Group</a>
                </div>

                <p class="form-note">This will update the shared expense title and amount.</p>
            </form>

        </div>
    </div>

</div>

<?php include "footer.php"; ?>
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

$group_id = (int) $_GET['id'];
$form_error = "";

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

$group = mysqli_fetch_assoc($group_result);

/* ===== ADD EXPENSE ===== */
if(isset($_POST['add'])){
    $title  = trim($_POST['title']);
    $amount = trim($_POST['amount']);

    if(empty($title) || empty($amount)){
        $form_error = "Please fill in all fields.";
    } elseif($amount <= 0){
        $form_error = "Amount must be greater than zero.";
    } else {
        $sql = "INSERT INTO group_expenses
                (group_id, title, amount)
                VALUES
                ('$group_id', '$title', '$amount')";

        if(mysqli_query($conn, $sql)){
            $_SESSION['success_message'] = "Group expense added successfully.";
            header("Location: group_dashboard.php?id=".$group_id);
            exit();
        } else {
            $form_error = "Failed to add group expense. Please try again.";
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
                <h1 class="form-title">Add Group Expense</h1>
                <p class="form-subtitle">
                    Add a shared expense to <strong><?php echo htmlspecialchars($group['group_name']); ?></strong>.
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
                            placeholder="Enter expense title"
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
                            placeholder="Enter amount"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" name="add">Add Expense</button>
                    <a href="group_dashboard.php?id=<?php echo $group_id; ?>" class="btn-secondary">Back to Group</a>
                </div>

                <p class="form-note">Use a clear title so members can understand this shared expense later.</p>
            </form>

        </div>
    </div>

</div>

<?php include "footer.php"; ?>
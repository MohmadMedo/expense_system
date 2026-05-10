<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$form_error = "";

if(isset($_POST['create'])){
    $group_name = trim($_POST['group_name']);

    if(empty($group_name)){
        $form_error = "Please enter a group name.";
    } else {
        $sql = "INSERT INTO groups (group_name, created_by)
                VALUES ('$group_name', '$user_id')";

        if(mysqli_query($conn, $sql)){
            $_SESSION['success_message'] = "Group created successfully.";
            header("Location: groups.php");
            exit();
        } else {
            $form_error = "Failed to create group. Please try again.";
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
                <h1 class="form-title">Create Group</h1>
                <p class="form-subtitle">Create a new group to manage shared expenses with others.</p>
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
                        <label for="group_name">Group Name</label>
                        <input
                            type="text"
                            id="group_name"
                            name="group_name"
                            placeholder="Enter group name"
                            required
                        >
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" name="create">Create Group</button>
                    <a href="groups.php" class="btn-secondary">Back to My Groups</a>
                </div>

                <p class="form-note">Choose a clear group name so it is easy to find later.</p>
            </form>

        </div>
    </div>

</div>

<?php include "footer.php"; ?>
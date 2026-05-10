<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id']) || empty($_GET['id'])){
    $_SESSION['error_message'] = "Group not selected.";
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

/* ===== ADD MEMBER ===== */
if(isset($_POST['add'])){
    $user_id = (int) $_POST['user_id'];

    if($user_id <= 0){
        $form_error = "Please select a member.";
    } else {
        $check = mysqli_query($conn, "
            SELECT * FROM group_members
            WHERE group_id='$group_id'
            AND user_id='$user_id'
            LIMIT 1
        ");

        if($check && mysqli_num_rows($check) > 0){
            $form_error = "This member is already in the group.";
        } else {
            mysqli_begin_transaction($conn);

            try {
                $insert_member = mysqli_query($conn, "
                    INSERT INTO group_members (group_id, user_id)
                    VALUES ('$group_id', '$user_id')
                ");

                if(!$insert_member){
                    throw new Exception("Failed to add member.");
                }

                $insert_payment = mysqli_query($conn, "
                    INSERT INTO member_payments (group_id, user_id, paid_amount)
                    VALUES ('$group_id', '$user_id', 0)
                ");

                if(!$insert_payment){
                    throw new Exception("Failed to create payment record.");
                }

                mysqli_commit($conn);

                $_SESSION['success_message'] = "Member added successfully.";
                header("Location: group_dashboard.php?id=$group_id");
                exit();
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $form_error = $e->getMessage();
            }
        }
    }
}

/* ===== GET USERS NOT IN GROUP ===== */
$users = mysqli_query($conn, "
    SELECT users.id, users.name
    FROM users
    WHERE users.id NOT IN (
        SELECT user_id FROM group_members WHERE group_id='$group_id'
    )
    ORDER BY users.name ASC
");

$available_users = [];
while($user = mysqli_fetch_assoc($users)){
    $available_users[] = $user;
}
?>

<?php include "header.php"; ?>
<?php include "sidebar.php"; ?>

<div class="content">

    <div class="form-shell animate-fade-up delay-1">
        <div class="form-card animate-zoom delay-2">

            <div class="form-header">
                <h1 class="form-title">Add Member</h1>
                <p class="form-subtitle">
                    Add a new member to <strong><?php echo htmlspecialchars($group['group_name']); ?></strong>.
                </p>
            </div>

            <?php if(!empty($form_error)): ?>
                <div class="flash-message error animate-fade-up delay-2">
                    <span class="flash-icon">✖</span>
                    <span><?php echo htmlspecialchars($form_error); ?></span>
                </div>
            <?php endif; ?>

            <?php if(count($available_users) > 0): ?>
                <form method="POST" style="margin-bottom: 0; box-shadow: none; border: none; padding: 0; background: transparent;">
                    <div class="input-grid">
                        <div class="input-group full">
                            <label for="user_id">Select Member</label>
                            <select name="user_id" id="user_id" required>
                                <option value="">Choose a user</option>
                                <?php foreach($available_users as $user): ?>
                                    <option value="<?php echo $user['id']; ?>">
                                        <?php echo htmlspecialchars($user['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="add">Add Member</button>
                        <a href="group_dashboard.php?id=<?php echo $group_id; ?>" class="btn-secondary">Back to Group</a>
                    </div>

                    <p class="form-note">Only users who are not already in this group appear in the list.</p>
                </form>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">👥</div>
                    <h4>No available users</h4>
                    <p>All users are already members of this group.</p>
                    <a href="group_dashboard.php?id=<?php echo $group_id; ?>" class="empty-btn">Back to Group</a>
                </div>
            <?php endif; ?>

        </div>
    </div>

</div>

<?php include "footer.php"; ?>
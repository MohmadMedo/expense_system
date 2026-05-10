<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* get user groups */
$result = mysqli_query($conn, "
    SELECT * FROM groups
    WHERE created_by='$user_id'
    ORDER BY id DESC
");

$total_groups = mysqli_num_rows($result);
?>

<?php include "header.php"; ?>
<?php include "sidebar.php"; ?>

<div class="content">

    <div class="topbar animate-fade-up delay-1">
        <div>
            <h1 class="topbar-title">My Groups</h1>
            <p class="topbar-subtitle">Manage your groups and open any group dashboard</p>
        </div>

        <div class="topbar-right">
            <div class="topbar-date"><?php echo $total_groups; ?> Groups</div>
        </div>
    </div>

    <?php if(isset($_SESSION['success_message'])): ?>
        <div class="flash-message success animate-fade-up delay-2">
            <span class="flash-icon">✔</span>
            <span><?php echo htmlspecialchars($_SESSION['success_message']); ?></span>
        </div>
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>

    <?php if(isset($_SESSION['error_message'])): ?>
        <div class="flash-message error animate-fade-up delay-2">
            <span class="flash-icon">✖</span>
            <span><?php echo htmlspecialchars($_SESSION['error_message']); ?></span>
        </div>
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>

    <div class="quick-actions animate-fade-up delay-2" style="margin-bottom: 24px;">
        <a href="create_group.php">
            <span class="action-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M19 8v6"></path>
                    <path d="M16 11h6"></path>
                </svg>
            </span>
            <span>Create Group</span>
        </a>

        <a href="dashboard.php">
            <span class="action-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M3 13l9-9 9 9"></path>
                    <path d="M5 10v10h14V10"></path>
                </svg>
            </span>
            <span>Back to Dashboard</span>
        </a>
    </div>

    <?php if($total_groups > 0): ?>
        <div class="groups-grid animate-fade-up delay-3">
            <?php while($group = mysqli_fetch_assoc($result)){ ?>
                <div class="group-card animate-zoom">
                    <div class="group-card-head">
                        <div class="group-badge">Group</div>
                        <div class="group-id">#<?php echo $group['id']; ?></div>
                    </div>

                    <h3 class="group-name"><?php echo htmlspecialchars($group['group_name']); ?></h3>
                    <p class="group-meta">Shared expense management space for your team or friends.</p>

                    <div class="group-actions">
                        <a href="group_dashboard.php?id=<?php echo $group['id']; ?>" class="btn-open-group">
                            Open Group
                        </a>

                        <a
                            href="delete_group.php?id=<?php echo $group['id']; ?>"
                            class="delete"
                            onclick="return confirm('Delete this group?')"
                        >
                            Delete
                        </a>
                    </div>
                </div>
            <?php } ?>
        </div>
    <?php else: ?>
        <div class="empty-state animate-fade-up delay-3">
            <div class="empty-icon">👥</div>
            <h4>No groups found</h4>
            <p>You have not created any groups yet. Start by creating your first group.</p>
            <a href="create_group.php" class="empty-btn">+ Create First Group</a>
        </div>
    <?php endif; ?>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const flashMessages = document.querySelectorAll(".flash-message");

    flashMessages.forEach(message => {
        setTimeout(() => {
            message.classList.add("flash-hide");

            setTimeout(() => {
                message.remove();
            }, 450);
        }, 3000);
    });
});
</script>

<?php include "footer.php"; ?>
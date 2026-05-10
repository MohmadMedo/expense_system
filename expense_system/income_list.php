<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT * FROM income
        WHERE user_id='$user_id'
        ORDER BY id DESC";
$result = mysqli_query($conn, $sql);

$total_income_rows = mysqli_num_rows($result);
?>

<?php include "header.php"; ?>
<?php include "sidebar.php"; ?>

<div class="content">

    <div class="topbar animate-fade-up delay-1">
        <div>
            <h1 class="topbar-title">Income List</h1>
            <p class="topbar-subtitle">View and manage all your income records in one place.</p>
        </div>

        <div class="topbar-right">
            <div class="topbar-date"><?php echo $total_income_rows; ?> Records</div>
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
        <a href="add_income.php">
            <span class="action-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M12 19V5"></path>
                    <path d="M5 12h14"></path>
                </svg>
            </span>
            <span>Add Income</span>
        </a>

        <a href="dashboard.php">
            <span class="action-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M15 18l-6-6 6-6"></path>
                </svg>
            </span>
            <span>Back to Dashboard</span>
        </a>
    </div>

    <?php if($total_income_rows > 0): ?>
        <div class="table-wrap animate-fade-up delay-3">
            <table>
                <tr>
                    <th>Source</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>

                <?php while($row = mysqli_fetch_assoc($result)){ ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['source']); ?></td>
                    <td class="amount-positive"><?php echo number_format($row['amount'], 2); ?> EGP</td>
                    <td><?php echo htmlspecialchars($row['income_date']); ?></td>
                    <td>
                        <div class="row-actions center-actions">
                            <a href="edit_income.php?id=<?php echo $row['id']; ?>">Edit</a>
                            <a
                                href="delete_income.php?id=<?php echo $row['id']; ?>"
                                class="delete"
                                onclick="return confirm('Delete this income record?')"
                            >
                                Delete
                            </a>
                        </div>
                    </td>
                </tr>
                <?php } ?>
            </table>
        </div>
    <?php else: ?>
        <div class="empty-state animate-fade-up delay-3">
            <div class="empty-icon">💰</div>
            <h4>No income records found</h4>
            <p>You have not added any income yet. Start by adding your first income record.</p>
            <a href="add_income.php" class="empty-btn">+ Add First Income</a>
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
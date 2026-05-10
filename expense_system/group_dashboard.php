<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id'])){
    $_SESSION['error_message'] = "Group not selected.";
    header("Location: groups.php");
    exit();
}

$group_id = (int) $_GET['id'];

/* ===== GROUP INFO ===== */
$group_info_result = mysqli_query($conn, "
    SELECT * FROM groups
    WHERE id='$group_id'
    LIMIT 1
");

if(!$group_info_result || mysqli_num_rows($group_info_result) == 0){
    $_SESSION['error_message'] = "Group not found.";
    header("Location: groups.php");
    exit();
}

$group_info = mysqli_fetch_assoc($group_info_result);

/* ===== GROUP EXPENSES ===== */
$result = mysqli_query($conn, "
    SELECT * FROM group_expenses
    WHERE group_id='$group_id'
    ORDER BY id DESC
");
$total_expense_rows = mysqli_num_rows($result);

/* ===== MEMBERS COUNT ===== */
$members_count_result = mysqli_query($conn, "
    SELECT * FROM group_members
    WHERE group_id='$group_id'
");
$total_members = mysqli_num_rows($members_count_result);

/* ===== TOTAL EXPENSE ===== */
$total_expense_sql = mysqli_query($conn, "
    SELECT SUM(amount) AS total
    FROM group_expenses
    WHERE group_id='$group_id'
");
$total_row = mysqli_fetch_assoc($total_expense_sql);
$total_group_expense = $total_row['total'] ?? 0;

/* ===== SHARE ===== */
$each_member_total = 0;
if($total_members > 0){
    $each_member_total = $total_group_expense / $total_members;
}

/* ===== MEMBERS LIST ===== */
$members = mysqli_query($conn, "
    SELECT users.id, users.name
    FROM group_members
    JOIN users ON users.id = group_members.user_id
    WHERE group_members.group_id='$group_id'
");
$total_member_rows = mysqli_num_rows($members);

/* ===== MEMBER PAYMENTS ===== */
$payments_result = mysqli_query($conn, "
    SELECT users.name, member_payments.*
    FROM member_payments
    JOIN users ON users.id = member_payments.user_id
    WHERE member_payments.group_id='$group_id'
");

$payment_rows = [];
while($pay = mysqli_fetch_assoc($payments_result)){
    $payment_rows[] = $pay;
}

/* ===== SETTLEMENT ===== */
$debtors = [];
$creditors = [];

foreach($payment_rows as $p){
    $balance = round($p['paid_amount'] - $each_member_total, 2);

    if($balance < -0.01){
        $debtors[] = [
            'id' => $p['user_id'],
            'name' => $p['name'],
            'amount' => abs($balance)
        ];
    } elseif($balance > 0.01){
        $creditors[] = [
            'id' => $p['user_id'],
            'name' => $p['name'],
            'amount' => $balance
        ];
    }
}

$settlement_rows = [];
$temp_debtors = $debtors;
$temp_creditors = $creditors;

$i = 0;
$j = 0;

while($i < count($temp_debtors) && $j < count($temp_creditors)){
    $payAmount = round(min($temp_debtors[$i]['amount'], $temp_creditors[$j]['amount']), 2);

    if($payAmount <= 0.01){
        break;
    }

    $settlement_rows[] = [
        'payer_name' => $temp_debtors[$i]['name'],
        'payer_id' => $temp_debtors[$i]['id'],
        'receiver_name' => $temp_creditors[$j]['name'],
        'receiver_id' => $temp_creditors[$j]['id'],
        'amount' => $payAmount
    ];

    $temp_debtors[$i]['amount'] = round($temp_debtors[$i]['amount'] - $payAmount, 2);
    $temp_creditors[$j]['amount'] = round($temp_creditors[$j]['amount'] - $payAmount, 2);

    if($temp_debtors[$i]['amount'] <= 0.01) $i++;
    if($temp_creditors[$j]['amount'] <= 0.01) $j++;
}
?>

<?php include "header.php"; ?>
<?php include "sidebar.php"; ?>

<div class="content">

    <div class="topbar animate-fade-up delay-1">
        <div>
            <h1 class="topbar-title"><?php echo htmlspecialchars($group_info['group_name']); ?></h1>
            <p class="topbar-subtitle">Group dashboard for shared expenses, members, payments, and settlement.</p>
        </div>

        <div class="topbar-right">
            <div class="topbar-date">Group #<?php echo $group_id; ?></div>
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

    <div class="quick-actions animate-fade-up delay-2">
        <a href="add_group_expense.php?id=<?php echo $group_id; ?>">
            <span class="action-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M12 5v14"></path>
                    <path d="M5 12h14"></path>
                </svg>
            </span>
            <span>Add Expense</span>
        </a>

        <a href="add_member.php?id=<?php echo $group_id; ?>">
            <span class="action-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M19 8v6"></path>
                    <path d="M16 11h6"></path>
                </svg>
            </span>
            <span>Add Member</span>
        </a>

        <a href="groups.php">
            <span class="action-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M15 18l-6-6 6-6"></path>
                </svg>
            </span>
            <span>Back to My Groups</span>
        </a>
    </div>

    <div class="stats-grid animate-fade-up delay-3">
        <div class="stat-card animate-zoom delay-2">
            <div class="label">Total Members</div>
            <div class="value"><?php echo $total_members; ?></div>
        </div>

        <div class="stat-card animate-zoom delay-3">
            <div class="label">Total Expenses</div>
            <div class="value"><?php echo number_format($total_group_expense, 2); ?> EGP</div>
        </div>

        <div class="stat-card animate-zoom delay-4">
            <div class="label">Each Member Should Pay</div>
            <div class="value"><?php echo number_format($each_member_total, 2); ?> EGP</div>
        </div>
    </div>

    <div class="section-box animate-fade-up delay-4 group-section">
        <h3>Group Expenses</h3>

        <?php if($total_expense_rows > 0): ?>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Title</th>
                        <th>Total Amount</th>
                        <th>Each Member Pays</th>
                        <th>Actions</th>
                    </tr>

                    <?php while($row = mysqli_fetch_assoc($result)){ 
                        $share = ($total_members > 0) ? $row['amount'] / $total_members : 0;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['title']); ?></td>
                        <td><?php echo number_format($row['amount'], 2); ?> EGP</td>
                        <td><?php echo number_format($share, 2); ?> EGP</td>
                        <td>
                            <div class="row-actions">
                                <a href="edit_group_expense.php?id=<?php echo $row['id']; ?>&group_id=<?php echo $group_id; ?>">Edit</a>
                                <a
                                    href="delete_group_expense.php?id=<?php echo $row['id']; ?>&group_id=<?php echo $group_id; ?>"
                                    class="delete"
                                    onclick="return confirm('Delete expense?')"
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
            <div class="empty-state">
                <div class="empty-icon">💸</div>
                <h4>No group expenses yet</h4>
                <p>Start by adding the first shared expense to this group.</p>
                <a href="add_group_expense.php?id=<?php echo $group_id; ?>" class="empty-btn">+ Add Group Expense</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="section-box animate-fade-up delay-5 group-section">
        <h3>Group Members</h3>

        <?php if($total_member_rows > 0): ?>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Member Name</th>
                        <th>Action</th>
                    </tr>

                    <?php while($m = mysqli_fetch_assoc($members)){ ?>
                    <tr>
                        <td><?php echo htmlspecialchars($m['name']); ?></td>
                        <td>
                            <div class="row-actions center-actions">
                                <a
                                    href="delete_member.php?group_id=<?php echo $group_id; ?>&user_id=<?php echo $m['id']; ?>"
                                    class="delete"
                                    onclick="return confirm('Remove this member?')"
                                >
                                    Remove
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php } ?>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">👤</div>
                <h4>No members found</h4>
                <p>Add members to start sharing and splitting expenses.</p>
                <a href="add_member.php?id=<?php echo $group_id; ?>" class="empty-btn">+ Add First Member</a>
            </div>
        <?php endif; ?>
    </div>

    <div class="section-box animate-fade-up delay-6 group-section">
        <h3>Member Payments</h3>

        <?php if(count($payment_rows) > 0): ?>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Member</th>
                        <th>Should Pay</th>
                        <th>Paid</th>
                        <th>Remaining</th>
                        <th>Actions</th>
                    </tr>

                    <?php foreach($payment_rows as $pay){ 
                        $remaining = round($each_member_total - $pay['paid_amount'], 2);
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($pay['name']); ?></td>
                        <td><?php echo number_format($each_member_total, 2); ?> EGP</td>
                        <td><?php echo number_format($pay['paid_amount'], 2); ?> EGP</td>
                        <td>
                            <?php if($remaining <= 0.01): ?>
                                <span class="status-settled">Settled ✅</span>
                            <?php else: ?>
                                <?php echo number_format($remaining, 2); ?> EGP</td>
                            <?php endif; ?>
                        <td>
                            <div class="row-actions">
                                <a href="pay_member.php?id=<?php echo $pay['id']; ?>&group=<?php echo $group_id; ?>">Pay</a>
                                <a href="edit_payment.php?id=<?php echo $pay['id']; ?>&group=<?php echo $group_id; ?>">Edit</a>
                                <a
                                    href="delete_payment.php?id=<?php echo $pay['id']; ?>&group=<?php echo $group_id; ?>"
                                    class="delete"
                                    onclick="return confirm('Delete payment?')"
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
            <div class="empty-state">
                <div class="empty-icon">💳</div>
                <h4>No payments recorded</h4>
                <p>Payments will appear here after members start paying.</p>
            </div>
        <?php endif; ?>
    </div>

    <div class="section-box animate-fade-up delay-7 group-section">
        <h3>Settlement</h3>

        <?php if($total_members == 0): ?>
            <div class="settlement-note">
                No settlement available because there are no members in this group yet.
            </div>

        <?php elseif(count($debtors) > 0 && count($creditors) == 0): ?>
            <div class="settlement-note">
                Settlement cannot be generated yet because no member has paid more than their share.
            </div>

        <?php elseif(count($debtors) == 0 && count($creditors) > 0): ?>
            <div class="settlement-note">
                Settlement cannot be generated because there are no debtors in this group.
            </div>

        <?php elseif(count($debtors) == 0 && count($creditors) == 0): ?>
            <div class="settlement-note settlement-good">
                No settlement needed ✅
            </div>

        <?php elseif(count($settlement_rows) == 0): ?>
            <div class="settlement-note">
                No valid settlement rows found.
            </div>

        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Payer</th>
                        <th>Receiver</th>
                        <th>Amount</th>
                        <th>Action</th>
                    </tr>

                    <?php foreach($settlement_rows as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['payer_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['receiver_name']); ?></td>
                        <td><?php echo number_format($row['amount'], 2); ?> EGP</td>
                        <td>
                            <div class="row-actions center-actions">
                                <a
                                    href="settle_now.php?group_id=<?php echo $group_id; ?>&payer=<?php echo $row['payer_id']; ?>&receiver=<?php echo $row['receiver_id']; ?>&amount=<?php echo $row['amount']; ?>"
                                    class="btn-success"
                                    onclick="return confirm('Confirm settlement?')"
                                >
                                    Settle Now
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>
    </div>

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
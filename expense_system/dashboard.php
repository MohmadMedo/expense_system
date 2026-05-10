<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* ================= EXPENSES ================= */
if(isset($_GET['filter_date']) && !empty($_GET['filter_date'])){
    $date = $_GET['filter_date'];

    $sql = "SELECT * FROM expenses
            WHERE user_id='$user_id'
            AND expense_date='$date'";
} else {
    $sql = "SELECT * FROM expenses
            WHERE user_id='$user_id'";
}

$result = mysqli_query($conn, $sql);

/* total expenses */
$total_sql = "SELECT SUM(amount) AS total
              FROM expenses
              WHERE user_id='$user_id'";

$total_result = mysqli_query($conn, $total_sql);
$total_row = mysqli_fetch_assoc($total_result);
$total = $total_row['total'] ?? 0;

/* ================= INCOME ================= */
$income_sql = "SELECT SUM(amount) AS total_income
               FROM income
               WHERE user_id='$user_id'";

$income_result = mysqli_query($conn, $income_sql);
$income_row = mysqli_fetch_assoc($income_result);
$total_income = $income_row['total_income'] ?? 0;

/* ================= BALANCE ================= */
$balance = $total_income - $total;

/* ================= CURRENT MONTH DAILY REPORT ================= */
$month_sql = "SELECT DAY(expense_date) as day, SUM(amount) as total
              FROM expenses
              WHERE user_id='$user_id'
              AND expense_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
              AND expense_date <= LAST_DAY(CURDATE())
              GROUP BY DAY(expense_date)
              ORDER BY DAY(expense_date)";

$month_result = mysqli_query($conn, $month_sql);

$days = [];
$totals = [];

$days_in_month = date("t");

for($i = 1; $i <= $days_in_month; $i++){
    $days[] = $i;
    $totals[$i] = 0;
}

while($row = mysqli_fetch_assoc($month_result)){
    $day = (int)$row['day'];
    $totals[$day] = (float)$row['total'];
}

$months = $days;
$monthTotals = array_values($totals);


/* ================= CHART ================= */
$chart_sql = "SELECT category, SUM(amount) as total
              FROM expenses
              WHERE user_id='$user_id'
              GROUP BY category";

$chart_result = mysqli_query($conn, $chart_sql);

$categories = [];
$amounts = [];

while($row = mysqli_fetch_assoc($chart_result)){
    $categories[] = $row['category'];
    $amounts[] = $row['total'];
}

$compare_labels = ["Income", "Expenses"];
$compare_data = [$total_income, $total];

/* ================= SMART INSIGHTS SNAPSHOT ================= */
$current_year  = date("Y");
$current_month = date("m");
$current_day   = (int) date("j");
$days_in_month = (int) date("t");

/* current month income */
$smart_income_result = mysqli_query($conn, "
    SELECT SUM(amount) AS total_income
    FROM income
    WHERE user_id='$user_id'
    AND MONTH(income_date)='$current_month'
    AND YEAR(income_date)='$current_year'
");
$smart_income_row = $smart_income_result ? mysqli_fetch_assoc($smart_income_result) : ['total_income' => 0];
$smart_total_income = (float) ($smart_income_row['total_income'] ?? 0);

/* current month expenses */
$smart_expense_result = mysqli_query($conn, "
    SELECT SUM(amount) AS total_expenses
    FROM expenses
    WHERE user_id='$user_id'
    AND MONTH(expense_date)='$current_month'
    AND YEAR(expense_date)='$current_year'
");
$smart_expense_row = $smart_expense_result ? mysqli_fetch_assoc($smart_expense_result) : ['total_expenses' => 0];
$smart_total_expenses = (float) ($smart_expense_row['total_expenses'] ?? 0);

/* calmer forecast */
$effective_days = max($current_day, 15);
$smart_avg_daily_spend = 0;

if($effective_days > 0){
    $smart_avg_daily_spend = $smart_total_expenses / $effective_days;
}

$smart_projected_expenses = $smart_avg_daily_spend * $days_in_month;
$smart_projected_balance  = $smart_total_income - $smart_projected_expenses;

/* risk */
$smart_risk_ratio = 0;
if($smart_total_income > 0){
    $smart_risk_ratio = ($smart_projected_expenses / $smart_total_income) * 100;
}

$smart_risk_level = "Low";
$smart_risk_class = "risk-low";

if($smart_projected_balance < 0){
    $smart_risk_level = "High";
    $smart_risk_class = "risk-high";
} elseif($smart_risk_ratio >= 90){
    $smart_risk_level = "Medium";
    $smart_risk_class = "risk-medium";
}

/* budgets */
$smart_budgets_result = mysqli_query($conn, "
    SELECT category, monthly_limit
    FROM budgets
    WHERE user_id='$user_id'
");

$smart_budgets = [];
if($smart_budgets_result){
    while($b = mysqli_fetch_assoc($smart_budgets_result)){
        $key = strtolower(trim($b['category']));
        $smart_budgets[$key] = (float) $b['monthly_limit'];
    }
}

/* top risk category */
$smart_categories_result = mysqli_query($conn, "
    SELECT category, SUM(amount) AS total
    FROM expenses
    WHERE user_id='$user_id'
    AND MONTH(expense_date)='$current_month'
    AND YEAR(expense_date)='$current_year'
    GROUP BY category
");

$smart_top_risk_category = "None";
$smart_top_risk_over = 0;
$smart_category_rows = [];

if($smart_categories_result){
    while($cat = mysqli_fetch_assoc($smart_categories_result)){
        $category_name = trim($cat['category']);
        if($category_name === ""){
            $category_name = "Uncategorized";
        }

        $category_total = (float) $cat['total'];
        $projected_category_total = 0;

        if($effective_days > 0){
            $projected_category_total = ($category_total / $effective_days) * $days_in_month;
        }

        $budget_limit = null;
        $over_budget = 0;

        $key = strtolower($category_name);
        if(isset($smart_budgets[$key])){
            $budget_limit = $smart_budgets[$key];
            $over_budget = $projected_category_total - $budget_limit;

            if($over_budget > $smart_top_risk_over){
                $smart_top_risk_over = $over_budget;
                $smart_top_risk_category = $category_name;
            }
        }

        $smart_category_rows[] = [
            'category' => $category_name,
            'current_total' => $category_total
        ];
    }
}

if(($smart_top_risk_category == "None" || trim($smart_top_risk_category) === "") && count($smart_category_rows) > 0){
    usort($smart_category_rows, function($a, $b){
        return $b['current_total'] <=> $a['current_total'];
    });

    if(isset($smart_category_rows[0])){
        $smart_top_risk_category = trim($smart_category_rows[0]['category']);
        if($smart_top_risk_category === ""){
            $smart_top_risk_category = "Uncategorized";
        }
    }
}

if(trim($smart_top_risk_category) === ""){
    $smart_top_risk_category = "Uncategorized";
}
/* ================= DASHBOARD SMART WARNING ================= */
$show_dashboard_warning = true;
$dashboard_warning_class = "dashboard-warning-info";
$dashboard_warning_title = "Smart Overview";
$dashboard_warning_text = "Your current month forecast looks stable.";

if($smart_risk_level === "High"){
    $dashboard_warning_class = "dashboard-warning-danger";
    $dashboard_warning_title = "High Overspending Risk";
    $dashboard_warning_text = "Your projected balance may become negative by the end of this month. Focus first on " . ucwords($smart_top_risk_category) . ".";
} elseif($smart_risk_level === "Medium"){
    $dashboard_warning_class = "dashboard-warning-warning";
    $dashboard_warning_title = "Spending Getting Risky";
    $dashboard_warning_text = "Your spending is getting close to your monthly income limit. Watch " . ucwords($smart_top_risk_category) . " and open Smart Insights for simulation.";
} else {
    $dashboard_warning_class = "dashboard-warning-success";
    $dashboard_warning_title = "Financial Status Looks Safe";
    $dashboard_warning_text = "Your current month forecast is in a safer range. Keep tracking your spending to stay on budget.";
}
?>

<?php include "header.php"; ?>
<?php include "sidebar.php"; ?>

<div class="content">
<?php
$display_name = $_SESSION['username'] ?? $_SESSION['name'] ?? 'User';
?>

<div class="topbar animate-fade-up delay-1">
    <div>
        <h1 class="topbar-title">Dashboard</h1>
        <p class="topbar-subtitle">Welcome back, <?php echo htmlspecialchars($display_name); ?></p>
    </div>

    <div class="topbar-right">
        <div class="topbar-date"><?php echo date("d M Y"); ?></div>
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
    <a href="add_expense.php">
        <span class="action-icon">
            <svg viewBox="0 0 24 24">
                <path d="M12 5v14"></path>
                <path d="M5 12h14"></path>
            </svg>
        </span>
        <span>Add Expense</span>
    </a>

    <a href="add_income.php">
        <span class="action-icon">
            <svg viewBox="0 0 24 24">
                <path d="M12 19V5"></path>
                <path d="M5 12h14"></path>
            </svg>
        </span>
        <span>Add Income</span>
    </a>

    <a href="income_list.php">
        <span class="action-icon">
            <svg viewBox="0 0 24 24">
                <path d="M4 19h16"></path>
                <path d="M7 15V9"></path>
                <path d="M12 15V5"></path>
                <path d="M17 15v-3"></path>
            </svg>
        </span>
        <span>View Income</span>
    </a>

    <a href="create_group.php">
        <span class="action-icon">
            <svg viewBox="0 0 24 24">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M19 8v6"></path>
                <path d="M16 11h6"></path>
            </svg>
        </span>
        <span>create group</span>
    </a>

    <a href="groups.php">
        <span class="action-icon">
            <svg viewBox="0 0 24 24">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
        </span>
        <span>My Groups</span>
    </a>

    <a href="smart_insights.php">
        <span class="action-icon">
            <svg viewBox="0 0 24 24">
                <path d="M3 17l6-6 4 4 8-8"></path>
                <path d="M14 7h7v7"></path>
            </svg>
        </span>
        <span>Smart Insights</span>
    </a>
</div>

<div class="stats-grid animate-fade-up delay-3">
    <div class="stat-card animate-zoom delay-2">
        <div class="label">Total Income</div>
        <div class="value">
            <span class="counter" data-target="<?php echo $total_income; ?>">0</span> EGP
        </div>
    </div>

    <div class="stat-card animate-zoom delay-3">
        <div class="label">Total Expenses</div>
        <div class="value">
            <span class="counter" data-target="<?php echo $total; ?>">0</span> EGP
        </div>
    </div>

    <div class="stat-card animate-zoom delay-4">
        <div class="label">Current Balance</div>
        <div class="value <?php echo ($balance < 0) ? 'balance-negative' : 'balance-positive'; ?>">
            <span class="counter" data-target="<?php echo $balance; ?>">0</span> EGP
        </div>
    </div>
</div>

<div class="section-box animate-fade-up delay-4" style="padding: 24px; margin-bottom: 24px;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap; margin-bottom:18px;">
        <div>
            <h3 style="margin:0;">Smart Snapshot</h3>
            <p style="margin:6px 0 0; color: var(--muted);">A quick forecast from your current month data.</p>
        </div>

        <a href="smart_insights.php" class="empty-btn" style="text-decoration:none;">View Smart Insights</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card animate-zoom delay-2">
            <div class="label">Forecasted Balance</div>
            <div class="value <?php echo ($smart_projected_balance < 0) ? 'balance-negative' : 'balance-positive'; ?>">
                <?php echo number_format($smart_projected_balance, 2); ?> EGP
            </div>
        </div>

        <div class="stat-card animate-zoom delay-3">
            <div class="label">Overspending Risk</div>
            <div class="value <?php echo $smart_risk_class; ?>">
                <?php echo $smart_risk_level; ?>
            </div>
        </div>

        <div class="stat-card animate-zoom delay-4">
            <div class="label">Top Risk Category</div>
            <div class="value">
                <?php echo htmlspecialchars($smart_top_risk_category !== "" ? ucwords($smart_top_risk_category) : "Uncategorized"); ?>
            </div>
        </div>
    </div>
</div>
<?php if($show_dashboard_warning): ?>
    <div class="dashboard-warning <?php echo $dashboard_warning_class; ?> animate-fade-up delay-5">
        <div class="dashboard-warning-icon">
            <?php if($smart_risk_level === "High"): ?>
                ⚠
            <?php elseif($smart_risk_level === "Medium"): ?>
                ⚡
            <?php else: ?>
                ✅
            <?php endif; ?>
        </div>

        <div class="dashboard-warning-content">
            <h3><?php echo htmlspecialchars($dashboard_warning_title); ?></h3>
            <p><?php echo htmlspecialchars($dashboard_warning_text); ?></p>
        </div>

        <a href="smart_insights.php" class="dashboard-warning-btn">Open Smart Insights</a>
    </div>
<?php endif; ?>

<div class="section-box animate-fade-up delay-6" style="padding: 24px; margin-bottom: 24px;">
    <h3>Filter Expenses By Date</h3>

    <form method="GET" style="margin-bottom: 0; box-shadow: none; border: none; padding: 0; background: transparent;">
        <div class="filters-row">
            <div style="min-width: 260px; flex: 1;">
                <label for="filter_date">Choose Date</label>
                <input
                    type="date"
                    id="filter_date"
                    name="filter_date"
                    value="<?php echo isset($_GET['filter_date']) ? htmlspecialchars($_GET['filter_date']) : ''; ?>"
                >
            </div>

            <div>
                <button type="submit">Filter</button>
            </div>
        </div>
    </form>
</div>

<h3 class="animate-fade-up delay-7">Expense List</h3>

<?php if(mysqli_num_rows($result) > 0): ?>
    <div class="table-wrap animate-fade-up delay-7">
        <table>
            <tr>
                <th>Title</th>
                <th>Amount</th>
                <th>Category</th>
                <th>Date</th>
                <th>Actions</th>
            </tr>

            <?php while($row = mysqli_fetch_assoc($result)){ ?>
            <tr>
                <td><?php echo htmlspecialchars($row['title']); ?></td>
                <td><?php echo number_format($row['amount'], 2); ?> EGP</td>
                <td><?php echo htmlspecialchars($row['category']); ?></td>
                <td><?php echo htmlspecialchars($row['expense_date']); ?></td>
                <td>
                    <a href="edit_expense.php?id=<?php echo $row['id']; ?>">Edit</a>
                    <a
                        class="delete"
                        onclick="return confirm('Delete this expense?')"
                        href="delete_expense.php?id=<?php echo $row['id']; ?>"
                    >
                        Delete
                    </a>
                </td>
            </tr>
            <?php } ?>
        </table>
    </div>
<?php else: ?>
    <div class="empty-state animate-fade-up delay-7">
        <div class="empty-icon">📭</div>
        <h4>No expenses found</h4>
        <p>You have no expenses yet. Start by adding your first expense.</p>
        <a href="add_expense.php" class="empty-btn">+ Add First Expense</a>
    </div>
<?php endif; ?>

<div class="section-box animate-fade-up delay-8" style="padding: 24px; margin-top: 24px; margin-bottom: 24px;">
    <h3>Expense Chart</h3>
    <canvas id="myChart"></canvas>
</div>

<div class="section-box animate-fade-up delay-8" style="padding: 24px; margin-bottom: 24px;">
    <h3>Income vs Expense</h3>
    <canvas id="compareChart"></canvas>
</div>

<div class="section-box animate-fade-up delay-8" style="padding: 24px; margin-bottom: 24px;">
    <h3>Current Month Daily Expense Report</h3>
    <canvas id="monthChart"></canvas>
</div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
new Chart(document.getElementById("myChart"), {
    type: 'pie',
    data: {
        labels: <?php echo json_encode($categories); ?>,
        datasets: [{
            data: <?php echo json_encode($amounts); ?>,
            backgroundColor: ['#ef4444', '#3b82f6', '#22c55e', '#f59e0b', '#8b5cf6']
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true
    }
});
</script>

<script>
new Chart(document.getElementById("compareChart"), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($compare_labels); ?>,
        datasets: [{
            label: 'Financial Overview',
            data: <?php echo json_encode($compare_data); ?>,
            backgroundColor: ['#22c55e', '#ef4444'],
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

<script>
new Chart(document.getElementById("monthChart"), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($months); ?>,
        datasets: [{
            label: 'Daily Expenses',
            data: <?php echo json_encode($monthTotals); ?>,
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37, 99, 235, 0.15)',
            fill: true,
            tension: 0.3,
            pointRadius: 4,
            pointHoverRadius: 6
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            },
            x: {
                title: {
                    display: true,
                    text: 'Day of Month'
                }
            }
        }
    }
});
</script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const counters = document.querySelectorAll(".counter");

    counters.forEach(counter => {
        const target = parseFloat(counter.getAttribute("data-target")) || 0;
        const duration = 1200;
        const startTime = performance.now();

        function animateCounter(currentTime) {
            const elapsed = currentTime - startTime;
            const progress = Math.min(elapsed / duration, 1);

            const currentValue = target * progress;

            counter.textContent = currentValue.toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });

            if (progress < 1) {
                requestAnimationFrame(animateCounter);
            } else {
                counter.textContent = target.toLocaleString(undefined, {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                });
            }
        }

        requestAnimationFrame(animateCounter);
    });
});
</script>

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
<?php
session_start();
include "dbc.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

$current_year  = date("Y");
$current_month = date("m");
$current_day   = (int) date("j");
$days_in_month = (int) date("t");

/* ===== CURRENT MONTH INCOME ===== */
$income_result = mysqli_query($conn, "
    SELECT SUM(amount) AS total_income
    FROM income
    WHERE user_id='$user_id'
    AND MONTH(income_date)='$current_month'
    AND YEAR(income_date)='$current_year'
");

$income_row = mysqli_fetch_assoc($income_result);
$total_income = (float) ($income_row['total_income'] ?? 0);

/* ===== CURRENT MONTH EXPENSES ===== */
$expense_result = mysqli_query($conn, "
    SELECT SUM(amount) AS total_expenses
    FROM expenses
    WHERE user_id='$user_id'
    AND MONTH(expense_date)='$current_month'
    AND YEAR(expense_date)='$current_year'
");

$expense_row = mysqli_fetch_assoc($expense_result);
$total_expenses = (float) ($expense_row['total_expenses'] ?? 0);

/* ===== DAILY AVERAGE ===== */
$avg_daily_spend = 0;
$effective_days = max($current_day, 15);

if($effective_days > 0){
    $avg_daily_spend = $total_expenses / $effective_days;
}

/* ===== FORECAST ===== */
$projected_expenses = $avg_daily_spend * $days_in_month;
$projected_balance  = $total_income - $projected_expenses;

/* ===== RISK LEVEL ===== */
$risk_ratio = 0;
if($total_income > 0){
    $risk_ratio = ($projected_expenses / $total_income) * 100;
}

$risk_level = "Low";
$risk_class = "risk-low";

if($projected_balance < 0){
    $risk_level = "High";
    $risk_class = "risk-high";
} elseif($risk_ratio >= 90){
    $risk_level = "Medium";
    $risk_class = "risk-medium";
}

/* ===== BUDGETS ===== */
$budgets_result = mysqli_query($conn, "
    SELECT category, monthly_limit
    FROM budgets
    WHERE user_id='$user_id'
");

$budgets = [];
while($b = mysqli_fetch_assoc($budgets_result)){
    $key = strtolower(trim($b['category']));
    $budgets[$key] = (float) $b['monthly_limit'];
}

/* ===== CATEGORY ANALYSIS ===== */
$categories_result = mysqli_query($conn, "
    SELECT category, SUM(amount) AS total
    FROM expenses
    WHERE user_id='$user_id'
    AND MONTH(expense_date)='$current_month'
    AND YEAR(expense_date)='$current_year'
    GROUP BY category
");

$category_analysis = [];
$alerts = [];
$top_risk_category = "None";
$top_risk_over = 0;

while($cat = mysqli_fetch_assoc($categories_result)){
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
    if(isset($budgets[$key])){
        $budget_limit = $budgets[$key];
        $over_budget = $projected_category_total - $budget_limit;

        if($over_budget > 0){
            $alerts[] = [
                'type' => 'warning',
                'message' => $category_name . " is likely to exceed its monthly budget."
            ];

            if($over_budget > $top_risk_over){
                $top_risk_over = $over_budget;
                $top_risk_category = $category_name;
            }
        }
    }

    $category_analysis[] = [
        'category' => $category_name,
        'current_total' => $category_total,
        'projected_total' => $projected_category_total,
        'budget_limit' => $budget_limit,
        'over_budget' => $over_budget
    ];
}

/* ===== SMART ALERTS ===== */
if($projected_balance < 0){
    $alerts[] = [
        'type' => 'danger',
        'message' => "At your current spending rate, you may end this month with a negative balance."
    ];
}

if($risk_level == "High"){
    $alerts[] = [
        'type' => 'danger',
        'message' => "Your overspending risk is high this month."
    ];
} elseif($risk_level == "Medium"){
    $alerts[] = [
        'type' => 'warning',
        'message' => "Your spending is approaching a risky level this month."
    ];
}

if(count($budgets) == 0){
    $alerts[] = [
        'type' => 'info',
        'message' => "You have not added any budgets yet. Add budgets to unlock category-based warnings."
    ];
}

/* ===== TOP RISK CATEGORY FALLBACK ===== */
if(($top_risk_category == "None" || trim($top_risk_category) === "") && count($category_analysis) > 0){
    usort($category_analysis, function($a, $b){
        return $b['current_total'] <=> $a['current_total'];
    });

    if(isset($category_analysis[0])){
        $top_risk_category = trim($category_analysis[0]['category']);
        if($top_risk_category === ""){
            $top_risk_category = "Uncategorized";
        }
    }
}

if(trim($top_risk_category) === ""){
    $top_risk_category = "Uncategorized";
}

/* ===== WHAT-IF SIMULATION ===== */
$simulation_ran = isset($_POST['run_simulation']);

$sim_extra_income = isset($_POST['extra_income']) ? (float) $_POST['extra_income'] : 0;
$sim_reduce_category = isset($_POST['reduce_category']) ? trim($_POST['reduce_category']) : "";
$sim_reduce_percent = isset($_POST['reduce_percent']) ? (float) $_POST['reduce_percent'] : 0;

if($sim_extra_income < 0){
    $sim_extra_income = 0;
}

if($sim_reduce_percent < 0){
    $sim_reduce_percent = 0;
}

if($sim_reduce_percent > 100){
    $sim_reduce_percent = 100;
}

$sim_projected_income = $total_income + $sim_extra_income;
$sim_projected_expenses = $projected_expenses;
$sim_reduction_amount = 0;

if($simulation_ran && $sim_reduce_category !== "" && $sim_reduce_percent > 0){
    foreach($category_analysis as $item){
        if(strtolower(trim($item['category'])) === strtolower($sim_reduce_category)){
            $sim_reduction_amount = ($item['projected_total'] * $sim_reduce_percent) / 100;
            break;
        }
    }
}

$sim_projected_expenses = max(0, $projected_expenses - $sim_reduction_amount);
$sim_projected_balance = $sim_projected_income - $sim_projected_expenses;

$sim_risk_ratio = 0;
if($sim_projected_income > 0){
    $sim_risk_ratio = ($sim_projected_expenses / $sim_projected_income) * 100;
}

$sim_risk_level = "Low";
$sim_risk_class = "risk-low";

if($sim_projected_balance < 0){
    $sim_risk_level = "High";
    $sim_risk_class = "risk-high";
} elseif($sim_risk_ratio >= 90){
    $sim_risk_level = "Medium";
    $sim_risk_class = "risk-medium";
}

$balance_difference = $sim_projected_balance - $projected_balance;
$simulation_text = "";

if($simulation_ran){
    $parts = [];

    if($sim_extra_income > 0){
        $parts[] = "you add extra income of " . number_format($sim_extra_income, 2) . " EGP";
    }

    if($sim_reduce_category !== "" && $sim_reduce_percent > 0){
        $parts[] = "you reduce " . $sim_reduce_category . " spending by " . number_format($sim_reduce_percent, 2) . "%";
    }

    if(count($parts) > 0){
        $simulation_text = "This simulation assumes that " . implode(" and ", $parts) . ". ";
    } else {
        $simulation_text = "This simulation was run without changing any values. ";
    }

    if($balance_difference > 0){
        $simulation_text .= "Your forecasted balance improves by " . number_format($balance_difference, 2) . " EGP. ";
    } elseif($balance_difference < 0){
        $simulation_text .= "Your forecasted balance becomes worse by " . number_format(abs($balance_difference), 2) . " EGP. ";
    } else {
        $simulation_text .= "Your forecasted balance does not change. ";
    }

    if($sim_projected_balance < 0){
        $simulation_text .= "Even after this simulation, you may still end the month with a negative balance.";
    } elseif($sim_risk_level == "Medium"){
        $simulation_text .= "This improves your situation, but your spending is still close to your monthly limit.";
    } else {
        $simulation_text .= "This puts your forecast in a safer range by the end of the month.";
    }
}

/* ===== SMART RECOMMENDATIONS ===== */
$recommendations = [];

/* recommendation 1: negative balance */
if($projected_balance < 0){
    $recommendations[] = "Try reducing non-essential spending this month because your projected balance may become negative.";
}

/* recommendation 2: medium or high risk */
if($risk_level == "High"){
    $recommendations[] = "Your current spending rate is too high compared to your monthly income. Consider reducing your top spending category immediately.";
} elseif($risk_level == "Medium"){
    $recommendations[] = "Your spending is close to your monthly limit. A small reduction in one major category may keep you in a safe range.";
}

/* recommendation 3: top risk category */
if($top_risk_category !== "None" && $top_risk_category !== "Uncategorized"){
    $recommendations[] = "Focus first on reducing " . ucwords($top_risk_category) . " because it is currently your top risk category.";
}

/* recommendation 4: no budgets */
if(count($budgets) == 0){
    $recommendations[] = "Add monthly budgets for your categories so the system can give more accurate financial warnings.";
}

/* recommendation 5: very low income data */
if($total_income <= 0){
    $recommendations[] = "Add your monthly income records to improve forecast accuracy.";
}

/* recommendation 6: if simulation helped */
if($simulation_ran && $balance_difference > 0){
    $recommendations[] = "Your simulation improved the forecast, so applying similar changes in real spending may help you avoid overspending.";
}

/* ===== EXPLANATION ===== */
$insight_text = "Your forecast is based on your current month income, current spending, and average daily expense rate.";

if($projected_balance < 0){
    $insight_text .= " At the current pace, your spending may exceed your available monthly income before the month ends.";
} elseif($projected_balance == 0 || $risk_level == "Medium"){
    $insight_text .= " Your current spending is very close to your monthly income limit, so any extra spending may create a deficit.";
} else {
    $insight_text .= " Your current spending pattern appears to be within a safer range.";
}
?>

<?php include "header.php"; ?>
<?php include "sidebar.php"; ?>

<div class="content">

    <div class="topbar animate-fade-up delay-1">
        <div>
            <h1 class="topbar-title">Smart Insights</h1>
            <p class="topbar-subtitle">Forecast your financial risk before the month ends.</p>
        </div>

        <div class="topbar-right">
            <div class="topbar-date"><?php echo date("F Y"); ?></div>
        </div>
    </div>

    <div class="quick-actions animate-fade-up delay-2" style="margin-bottom: 24px;">
        <a href="budgets.php">
            <span class="action-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M4 19h16"></path>
                    <path d="M7 15V9"></path>
                    <path d="M12 15V5"></path>
                    <path d="M17 15v-3"></path>
                </svg>
            </span>
            <span>View Budgets</span>
        </a>

        <a href="add_budget.php">
            <span class="action-icon">
                <svg viewBox="0 0 24 24">
                    <path d="M12 5v14"></path>
                    <path d="M5 12h14"></path>
                </svg>
            </span>
            <span>Add Budget</span>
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

    <div class="stats-grid animate-fade-up delay-3">
        <div class="stat-card animate-zoom delay-2">
            <div class="label">Current Month Income</div>
            <div class="value"><?php echo number_format($total_income, 2); ?> EGP</div>
        </div>

        <div class="stat-card animate-zoom delay-3">
            <div class="label">Current Month Expenses</div>
            <div class="value"><?php echo number_format($total_expenses, 2); ?> EGP</div>
        </div>

        <div class="stat-card animate-zoom delay-4">
            <div class="label">Forecasted Month Expenses</div>
            <div class="value"><?php echo number_format($projected_expenses, 2); ?> EGP</div>
        </div>
    </div>

    <div class="stats-grid animate-fade-up delay-4">
        <div class="stat-card animate-zoom delay-2">
            <div class="label">Forecasted Balance</div>
            <div class="value <?php echo ($projected_balance < 0) ? 'balance-negative' : 'balance-positive'; ?>">
                <?php echo number_format($projected_balance, 2); ?> EGP
            </div>
        </div>

        <div class="stat-card animate-zoom delay-3">
            <div class="label">Overspending Risk</div>
            <div class="value <?php echo $risk_class; ?>">
                <?php echo $risk_level; ?>
            </div>
        </div>

        <div class="stat-card animate-zoom delay-4">
            <div class="label">Top Risk Category</div>
            <div class="value"><?php echo htmlspecialchars($top_risk_category !== "" ? ucwords($top_risk_category) : "Uncategorized"); ?></div>
        </div>
    </div>

    <div class="section-box animate-fade-up delay-5 smart-section">
        <h3>Insight Summary</h3>
        <p class="smart-text"><?php echo htmlspecialchars($insight_text); ?></p>
    </div>

    <div class="section-box animate-fade-up delay-6 smart-section">
        <h3>Smart Alerts</h3>

        <?php if(count($alerts) > 0): ?>
            <div class="alerts-list">
                <?php foreach($alerts as $alert): ?>
                    <div class="smart-alert <?php echo 'smart-alert-' . $alert['type']; ?>">
                        <?php echo htmlspecialchars($alert['message']); ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="settlement-note settlement-good">
                No financial alerts right now ✅
            </div>
        <?php endif; ?>
    </div>

    <div class="section-box animate-fade-up delay-7 smart-section">
        <h3>Smart Recommendations</h3>

        <?php if(count($recommendations) > 0): ?>
            <div class="recommendation-list">
                <?php foreach($recommendations as $rec): ?>
                    <div class="recommendation-card">
                        <div class="recommendation-icon">💡</div>
                        <div class="recommendation-text">
                            <?php echo htmlspecialchars($rec); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="settlement-note settlement-good">
                No recommendations needed right now ✅
            </div>
        <?php endif; ?>
    </div>

    <div class="section-box animate-fade-up delay-7 smart-section">
        <h3>What-if Simulation</h3>
        <p class="smart-text" style="margin-bottom:18px;">
            Test how your forecast changes if you add extra income or reduce a spending category.
        </p>

        <form method="POST" style="margin-bottom: 0; box-shadow: none; border: none; padding: 0; background: transparent;">
            <div class="input-grid">

                <div class="input-group">
                    <label for="extra_income">Extra Income</label>
                    <input
                        type="number"
                        step="0.01"
                        id="extra_income"
                        name="extra_income"
                        placeholder="Example: 1000"
                        value="<?php echo htmlspecialchars($sim_extra_income); ?>"
                    >
                </div>

                <div class="input-group">
                    <label for="reduce_category">Reduce Category</label>
                    <select id="reduce_category" name="reduce_category">
                        <option value="">Choose category</option>
                        <?php foreach($category_analysis as $item): ?>
                            <option
                                value="<?php echo htmlspecialchars($item['category']); ?>"
                                <?php echo ($sim_reduce_category === $item['category']) ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($item['category']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="input-group full">
                    <label for="reduce_percent">Reduce By (%)</label>
                    <input
                        type="number"
                        step="0.01"
                        id="reduce_percent"
                        name="reduce_percent"
                        placeholder="Example: 20"
                        value="<?php echo htmlspecialchars($sim_reduce_percent); ?>"
                    >
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" name="run_simulation">Run Simulation</button>
            </div>
        </form>

        <?php if($simulation_ran): ?>
            <div class="simulation-result">
                <h4>Simulation Result</h4>

                <div class="stats-grid" style="margin-top: 16px;">
                    <div class="stat-card">
                        <div class="label">Simulated Income</div>
                        <div class="value"><?php echo number_format($sim_projected_income, 2); ?> EGP</div>
                    </div>

                    <div class="stat-card">
                        <div class="label">Simulated Expenses</div>
                        <div class="value"><?php echo number_format($sim_projected_expenses, 2); ?> EGP</div>
                    </div>

                    <div class="stat-card">
                        <div class="label">Simulated Balance</div>
                        <div class="value <?php echo ($sim_projected_balance < 0) ? 'balance-negative' : 'balance-positive'; ?>">
                            <?php echo number_format($sim_projected_balance, 2); ?> EGP
                        </div>
                    </div>
                </div>

                <div class="stats-grid" style="margin-top: 16px;">
                    <div class="stat-card">
                        <div class="label">Simulated Risk</div>
                        <div class="value <?php echo $sim_risk_class; ?>">
                            <?php echo $sim_risk_level; ?>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="label">Reduction Applied</div>
                        <div class="value"><?php echo number_format($sim_reduction_amount, 2); ?> EGP</div>
                    </div>

                    <div class="stat-card">
                        <div class="label">Balance Improvement</div>
                        <div class="value <?php echo ($balance_difference >= 0) ? 'balance-positive' : 'balance-negative'; ?>">
                            <?php echo number_format($balance_difference, 2); ?> EGP
                        </div>
                    </div>
                </div>

                <p class="smart-text" style="margin-top:16px;">
                    <?php echo htmlspecialchars($simulation_text); ?>
                </p>
            </div>
        <?php endif; ?>
    </div>

    <div class="section-box animate-fade-up delay-8 smart-section">
        <h3>Category Forecast</h3>

        <?php if(count($category_analysis) > 0): ?>
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Category</th>
                        <th>Spent So Far</th>
                        <th>Projected End of Month</th>
                        <th>Budget Limit</th>
                        <th>Status</th>
                    </tr>

                    <?php foreach($category_analysis as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['category']); ?></td>
                        <td><?php echo number_format($item['current_total'], 2); ?> EGP</td>
                        <td><?php echo number_format($item['projected_total'], 2); ?> EGP</td>
                        <td>
                            <?php if($item['budget_limit'] !== null): ?>
                                <?php echo number_format($item['budget_limit'], 2); ?> EGP
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($item['budget_limit'] === null): ?>
                                <span class="smart-badge smart-badge-neutral">No Budget</span>
                            <?php elseif($item['over_budget'] > 0): ?>
                                <span class="smart-badge smart-badge-danger">Over Budget</span>
                            <?php else: ?>
                                <span class="smart-badge smart-badge-good">Safe</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">📈</div>
                <h4>No expense activity yet</h4>
                <p>Add some expenses first so the system can generate smart insights.</p>
                <a href="add_expense.php" class="empty-btn">+ Add Expense</a>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php include "footer.php"; ?>
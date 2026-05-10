<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">
    <div class="logo">
        Expense System
        <small>Control your money smartly</small>
    </div>

    <a href="dashboard.php" class="<?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24">
                <path d="M3 13l9-9 9 9"></path>
                <path d="M5 10v10h14V10"></path>
            </svg>
        </span>
        <span>Dashboard</span>
    </a>
    
<a href="budgets.php" class="<?php echo ($current_page == 'budgets.php') ? 'active' : ''; ?>">
    <span class="nav-icon">
        <svg viewBox="0 0 24 24">
            <path d="M4 19h16"></path>
            <path d="M7 15V9"></path>
            <path d="M12 15V5"></path>
            <path d="M17 15v-3"></path>
        </svg>
    </span>
    <span>Budgets</span>
</a>

<a href="smart_insights.php" class="<?php echo ($current_page == 'smart_insights.php') ? 'active' : ''; ?>">
    <span class="nav-icon">
        <svg viewBox="0 0 24 24">
            <path d="M3 17l6-6 4 4 8-8"></path>
            <path d="M14 7h7v7"></path>
        </svg>
    </span>
    <span>Smart Insights</span>
</a>

    <a href="add_expense.php" class="<?php echo ($current_page == 'add_expense.php') ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24">
                <path d="M12 5v14"></path>
                <path d="M5 12h14"></path>
            </svg>
        </span>
        <span>Add Expense</span>
    </a>

   <a href="income_list.php" class="<?php echo ($current_page == 'income_list.php') ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24">
                <path d="M4 19h16"></path>
                <path d="M7 15V9"></path>
                <path d="M12 15V5"></path>
                <path d="M17 15v-3"></path>
            </svg>
        </span>
        <span>View Income</span>
    </a>

    <a href="add_income.php" class="<?php echo ($current_page == 'add_income.php') ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24">
                <path d="M12 19V5"></path>
                <path d="M5 12h14"></path>
            </svg>
        </span>
        <span>Add Income</span>
    </a>

<a href="groups.php" class="<?php echo ($current_page == 'groups.php') ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
        </span>
        <span>My Groups</span>
    </a>

    <a href="create_group.php" class="<?php echo ($current_page == 'create_group.php') ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                <circle cx="9" cy="7" r="4"></circle>
                <path d="M19 8v6"></path>
                <path d="M16 11h6"></path>
            </svg>
        </span>
        <span>create group</span>
    </a>

    <a href="logout.php" class="<?php echo ($current_page == 'logout.php') ? 'active' : ''; ?>">
        <span class="nav-icon">
            <svg viewBox="0 0 24 24">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <path d="M16 17l5-5-5-5"></path>
                <path d="M21 12H9"></path>
            </svg>
        </span>
        <span>Logout</span>
    </a>
</div>
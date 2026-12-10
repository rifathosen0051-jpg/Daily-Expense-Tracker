<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Budget Management';
$errors = [];
$currentMonth = date('Y-m');
$selectedMonth = (string)($_GET['month'] ?? $currentMonth);
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selectedMonth)) {
    $selectedMonth = $currentMonth;
}
$monthStart = $selectedMonth . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $selectedMonth = (string)($_POST['budget_month'] ?? $currentMonth);
    $budgetAmount = trim((string)($_POST['budget_amount'] ?? ''));
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $selectedMonth)) {
        $errors[] = 'Select a valid budget month.';
    }
    if (!is_numeric($budgetAmount) || (float)$budgetAmount <= 0) {
        $errors[] = 'Enter a budget amount greater than zero.';
    }
    if (!$errors) {
        $budgetMonth = $selectedMonth . '-01';
        $stmt = $pdo->prepare(
            'INSERT INTO monthly_budgets (budget_month, amount) VALUES (?, ?)              ON DUPLICATE KEY UPDATE amount = VALUES(amount), updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([$budgetMonth, $budgetAmount]);
        flash('success', 'Monthly budget saved successfully.');
        header('Location: budget.php?month=' . urlencode($selectedMonth));
        exit;
    }
}

$monthStart = $selectedMonth . '-01';
$monthEnd = date('Y-m-t', strtotime($monthStart));
$budgetStmt = $pdo->prepare('SELECT amount FROM monthly_budgets WHERE budget_month = ?');
$budgetStmt->execute([$monthStart]);
$budget = $budgetStmt->fetchColumn();
$budget = $budget === false ? 0.0 : (float)$budget;

$spentStmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE expense_date BETWEEN ? AND ?');
$spentStmt->execute([$monthStart, $monthEnd]);
$spent = (float)$spentStmt->fetchColumn();
$remaining = $budget - $spent;
$percentage = $budget > 0 ? min(100, ($spent / $budget) * 100) : 0;
$progressClass = $percentage >= 100 ? 'over' : ($percentage >= 80 ? 'warning' : 'safe');

$allBudgets = $pdo->query(
    'SELECT b.budget_month, b.amount, COALESCE(SUM(e.amount), 0) AS spent      FROM monthly_budgets b      LEFT JOIN expenses e ON e.expense_date >= b.budget_month        AND e.expense_date <= LAST_DAY(b.budget_month)      GROUP BY b.id, b.budget_month, b.amount      ORDER BY b.budget_month DESC LIMIT 12'
)->fetchAll();

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>
<main class="main-content">
    <header class="topbar">
        <div><span class="eyebrow">PERSONAL FINANCE PLANNING</span><h1>Budget Management</h1><p class="subtitle">মাসিক বাজেট নির্ধারণ করুন এবং খরচ নিয়ন্ত্রণ করুন</p></div>
        <a class="btn btn-light" href="index.php">← Back to Dashboard</a>
    </header>

    <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>

    <section class="stat-grid stat-grid-two">
        <article class="stat-card"><div class="stat-top">MONTHLY BUDGET <span class="stat-icon blue">◎</span></div><strong><?= money($budget) ?></strong><p>Budget for <?= e(date('F Y', strtotime($monthStart))) ?></p></article>
        <article class="stat-card"><div class="stat-top">TOTAL SPENT <span class="stat-icon orange">↗</span></div><strong><?= money($spent) ?></strong><p>Expenses recorded during this month</p></article>
        <article class="stat-card"><div class="stat-top">REMAINING BUDGET <span class="stat-icon green">৳</span></div><strong class="<?= $remaining < 0 ? 'budget-negative' : '' ?>"><?= money($remaining) ?></strong><p><?= $remaining < 0 ? 'You have exceeded your budget' : 'Available amount for this month' ?></p></article>
        <article class="stat-card"><div class="stat-top">BUDGET USED <span class="stat-icon purple">%</span></div><strong><?= number_format($percentage, 1) ?>%</strong><p>Percentage of the set budget used</p></article>
    </section>

    <section class="budget-layout">
        <div class="panel">
            <div class="panel-heading"><div><h2>Set Monthly Budget</h2><p>প্রতি মাসের জন্য একটি মোট বাজেট নির্ধারণ করুন</p></div></div>
            <form method="post" class="expense-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="field"><label for="budget_month">Budget Month</label><input id="budget_month" type="month" name="budget_month" required value="<?= e($selectedMonth) ?>"></div>
                <div class="field"><label for="budget_amount">Budget Amount (BDT ৳)</label><div class="input-prefix"><span>৳</span><input id="budget_amount" type="number" name="budget_amount" min="0.01" step="0.01" required placeholder="e.g. 10000.00" value="<?= $budget > 0 ? e(number_format($budget, 2, '.', '')) : '' ?>"></div></div>
                <div class="form-actions"><button class="btn btn-primary" type="submit">Save Budget →</button></div>
            </form>
        </div>
        <aside class="panel budget-progress-panel">
            <div class="panel-heading"><div><h2>Budget Progress</h2><p><?= e(date('F Y', strtotime($monthStart))) ?> spending status</p></div><span class="soft-tag"><?= number_format($percentage, 1) ?>% used</span></div>
            <?php if ($budget <= 0): ?>
                <div class="empty-state"><span>◎</span><b>No budget set yet</b><p>এই মাসের বাজেট নির্ধারণ করতে বাম পাশের ফর্ম ব্যবহার করুন।</p></div>
            <?php else: ?>
                <div class="budget-progress <?= $progressClass ?>"><span style="width: <?= number_format($percentage, 2, '.', '') ?>%"></span></div>
                <div class="budget-legend"><span>Spent: <b><?= money($spent) ?></b></span><span>Limit: <b><?= money($budget) ?></b></span></div>
                <?php if ($percentage >= 100): ?><div class="alert alert-error budget-alert">Budget exceeded! Your spending is above the monthly limit.</div>
                <?php elseif ($percentage >= 80): ?><div class="alert alert-warning budget-alert">Warning: You have used at least 80% of your monthly budget.</div>
                <?php else: ?><div class="alert alert-success budget-alert">You are within your monthly budget. Keep tracking your expenses!</div><?php endif; ?>
            <?php endif; ?>
        </aside>
    </section>

    <section class="panel table-panel budget-history-panel">
        <div class="panel-heading"><div><h2>Budget History</h2><p>সাম্প্রতিক মাসগুলোর বাজেট ও খরচ</p></div></div>
        <div class="table-scroll"><table><thead><tr><th>MONTH</th><th>SET BUDGET</th><th>TOTAL SPENT</th><th>REMAINING</th><th>STATUS</th></tr></thead><tbody>
        <?php if (!$allBudgets): ?><tr><td colspan="5"><div class="empty-state"><b>No budget history found</b><p>Save your first monthly budget to see it here.</p></div></td></tr>
        <?php else: foreach ($allBudgets as $row): $left = (float)$row['amount'] - (float)$row['spent']; ?>
            <tr><td><?= e(date('F Y', strtotime($row['budget_month']))) ?></td><td class="amount-cell"><?= money($row['amount']) ?></td><td><?= money($row['spent']) ?></td><td class="<?= $left < 0 ? 'budget-negative' : '' ?>"><?= money($left) ?></td><td><span class="category-pill <?= $left < 0 ? 'budget-pill-over' : '' ?>"><?= $left < 0 ? 'Exceeded' : 'Within budget' ?></span></td></tr>
        <?php endforeach; endif; ?>
        </tbody></table></div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>

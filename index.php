<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Dashboard';
$today = date('Y-m-d');
$monthStart = date('Y-m-01');

$total = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses")->fetchColumn();
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date = ?");
$stmt->execute([$today]);
$todayTotal = (float)$stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date >= ? AND expense_date <= ?");
$stmt->execute([$monthStart, $today]);
$monthTotal = (float)$stmt->fetchColumn();
$count = (int)$pdo->query("SELECT COUNT(*) FROM expenses")->fetchColumn();
$average = $count ? $total / $count : 0;

$recent = $pdo->query("SELECT * FROM expenses ORDER BY expense_date DESC, id DESC LIMIT 6")->fetchAll();
$categoryRows = $pdo->query("SELECT category, SUM(amount) AS total FROM expenses GROUP BY category ORDER BY total DESC")->fetchAll();

$trendLabels = [];
$trendValues = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $trendLabels[] = date('M j', strtotime($day));
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date = ?");
    $stmt->execute([$day]);
    $trendValues[] = (float)$stmt->fetchColumn();
}
$catLabels = array_column($categoryRows, 'category');
$catValues = array_map('floatval', array_column($categoryRows, 'total'));

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>
<main class="main-content">
    <header class="topbar">
        <button class="mobile-menu" type="button" aria-label="Open menu" onclick="document.getElementById('sidebar').classList.toggle('show')">☰</button>
        <div><span class="eyebrow">DAILY EXPENSE MANAGEMENT SYSTEM · <?= e(strtoupper(date('D, M j, Y'))) ?></span><h1>Dashboard</h1><p class="subtitle">আপনার দৈনিক খরচের সম্পূর্ণ চিত্র এক জায়গায় দেখুন</p></div>
        <a class="btn btn-primary" href="add_expense.php"><span>＋</span> Add New Expense</a>
    </header>

    <?php if ($flashMessage): ?>
        <div class="alert alert-<?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div>
    <?php endif; ?>

    <section class="stat-grid">
        <article class="stat-card"><div class="stat-top"><span>TOTAL EXPENSES <small>(মোট খরচ)</small></span><span class="stat-icon green">৳</span></div><strong><?= money($total) ?></strong><p>All-time recorded spending</p></article>
        <article class="stat-card"><div class="stat-top"><span>TODAY'S EXPENSE <small>(আজকের খরচ)</small></span><span class="stat-icon blue">▣</span></div><strong><?= money($todayTotal) ?></strong><p>আজকের মোট লেনদেন</p></article>
        <article class="stat-card"><div class="stat-top"><span>THIS MONTH <small>(চলতি মাস)</small></span><span class="stat-icon orange">↗</span></div><strong><?= money($monthTotal) ?></strong><p><?= e(date('F Y')) ?> spending</p></article>
        <article class="stat-card"><div class="stat-top"><span>TOTAL RECORDS <small>(মোট রেকর্ড)</small></span><span class="stat-icon purple">▤</span></div><strong><?= number_format($count) ?></strong><p>Avg. <?= money($average) ?> per expense</p></article>
    </section>

    <section class="analytics-grid">
        <article class="panel chart-panel">
            <div class="panel-heading"><div><h2>Recent Daily Spending Trend</h2><p>গত ৭ দিনের খরচের পরিমাণ (BDT ৳)</p></div><span class="soft-tag">Last 7 Days</span></div>
            <div class="chart-wrap"><canvas id="trendChart"></canvas></div>
        </article>
        <article class="panel chart-panel">
            <div class="panel-heading"><div><h2>Category Breakdown</h2><p>ক্যাটাগরি অনুযায়ী খরচের অনুপাত</p></div><span class="soft-tag">All Time</span></div>
            <?php if ($categoryRows): ?><div class="donut-wrap"><canvas id="categoryChart"></canvas></div>
            <?php else: ?><div class="empty-chart"><span>◌</span><b>No expense data yet</b><small>খরচ যোগ করলে এখানে চার্ট দেখা যাবে</small></div><?php endif; ?>
        </article>
    </section>

    <section class="panel table-panel">
        <div class="panel-heading"><div><h2>Recent Transactions</h2><p>আপনার সাম্প্রতিক খরচের তালিকা</p></div><a class="text-link" href="expense_history.php">View all →</a></div>
        <?php if ($recent): ?>
        <div class="table-scroll"><table><thead><tr><th>EXPENSE</th><th>CATEGORY</th><th>DATE</th><th>AMOUNT</th><th></th></tr></thead><tbody>
        <?php foreach ($recent as $row): ?><tr>
            <td><div class="expense-name"><span class="category-emoji"><?= category_icon($row['category']) ?></span><b><?= e($row['title']) ?></b></div></td>
            <td><span class="category-pill"><?= e($row['category']) ?></span></td>
            <td><?= e(date('d M Y', strtotime($row['expense_date']))) ?></td>
            <td class="amount-cell"><?= money($row['amount']) ?></td>
            <td><a class="row-action" href="edit_expense.php?id=<?= (int)$row['id'] ?>">Edit</a></td>
        </tr><?php endforeach; ?>
        </tbody></table></div>
        <?php else: ?><div class="empty-state"><span>＋</span><b>No expenses recorded</b><p>আপনার প্রথম খরচটি যোগ করে শুরু করুন।</p><a class="btn btn-primary" href="add_expense.php">Add First Expense</a></div><?php endif; ?>
    </section>
</main>
<script>
const trendLabels = <?= json_encode($trendLabels) ?>;
const trendValues = <?= json_encode($trendValues) ?>;
const categoryLabels = <?= json_encode($catLabels) ?>;
const categoryValues = <?= json_encode($catValues) ?>;
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>

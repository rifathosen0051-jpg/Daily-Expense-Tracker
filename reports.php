<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Reports';
$categoryRows = $pdo->query('SELECT category, SUM(amount) AS total, COUNT(*) AS records FROM expenses GROUP BY category ORDER BY total DESC')->fetchAll();
$monthlyRows = $pdo->query("SELECT DATE_FORMAT(expense_date, '%Y-%m') AS month_key, DATE_FORMAT(expense_date, '%b %Y') AS month_label, SUM(amount) AS total, COUNT(*) AS records FROM expenses GROUP BY month_key, month_label ORDER BY month_key DESC LIMIT 12")->fetchAll();
$grandTotal = (float)$pdo->query('SELECT COALESCE(SUM(amount),0) FROM expenses')->fetchColumn();
$grandCount = (int)$pdo->query('SELECT COUNT(*) FROM expenses')->fetchColumn();
$catLabels = array_column($categoryRows, 'category');
$catValues = array_map('floatval', array_column($categoryRows, 'total'));
$monthLabels = array_reverse(array_column($monthlyRows, 'month_label'));
$monthValues = array_map('floatval', array_reverse(array_column($monthlyRows, 'total')));

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>
<main class="main-content">
    <header class="topbar"><div><span class="eyebrow">ANALYTICS & INSIGHTS</span><h1>Expense Reports</h1><p class="subtitle">ক্যাটাগরি ও মাস অনুযায়ী আপনার খরচ বিশ্লেষণ করুন</p></div><a class="btn btn-light" href="expense_history.php">View Transactions →</a></header>
    <section class="stat-grid stat-grid-two">
        <article class="stat-card"><div class="stat-top"><span>ALL-TIME SPENDING <small>(সর্বমোট খরচ)</small></span><span class="stat-icon green">৳</span></div><strong><?= money($grandTotal) ?></strong><p>All recorded transactions</p></article>
        <article class="stat-card"><div class="stat-top"><span>TOTAL TRANSACTIONS <small>(মোট লেনদেন)</small></span><span class="stat-icon purple">▤</span></div><strong><?= number_format($grandCount) ?></strong><p>Average <?= money($grandCount ? $grandTotal/$grandCount : 0) ?> per record</p></article>
    </section>
    <section class="analytics-grid reports-grid">
        <article class="panel chart-panel"><div class="panel-heading"><div><h2>Spending by Category</h2><p>প্রতিটি ক্যাটাগরিতে মোট খরচ</p></div></div><?php if ($categoryRows): ?><div class="report-donut"><canvas id="categoryChart"></canvas></div><?php else: ?><div class="empty-chart"><span>◌</span><b>No data available</b><small>খরচ যোগ করলে রিপোর্ট তৈরি হবে</small></div><?php endif; ?></article>
        <article class="panel chart-panel"><div class="panel-heading"><div><h2>Monthly Spending</h2><p>মাসভিত্তিক খরচের তুলনা</p></div></div><?php if ($monthlyRows): ?><div class="chart-wrap tall"><canvas id="monthlyChart"></canvas></div><?php else: ?><div class="empty-chart"><span>▥</span><b>No monthly data</b><small>প্রথম Expense যোগ করুন</small></div><?php endif; ?></article>
    </section>
    <section class="panel table-panel"><div class="panel-heading"><div><h2>Category Summary</h2><p>ক্যাটাগরি অনুযায়ী বিস্তারিত হিসাব</p></div></div>
    <?php if ($categoryRows): ?><div class="table-scroll"><table><thead><tr><th>CATEGORY</th><th>TRANSACTIONS</th><th>TOTAL AMOUNT</th><th>SHARE</th></tr></thead><tbody>
    <?php foreach ($categoryRows as $row): $share = $grandTotal > 0 ? ((float)$row['total']/$grandTotal)*100 : 0; ?><tr><td><div class="expense-name"><span class="category-emoji"><?= category_icon($row['category']) ?></span><b><?= e($row['category']) ?></b></div></td><td><?= (int)$row['records'] ?></td><td class="amount-cell"><?= money($row['total']) ?></td><td><div class="share-cell"><div class="share-track"><span style="width:<?= min(100,$share) ?>%"></span></div><small><?= number_format($share,1) ?>%</small></div></td></tr><?php endforeach; ?>
    </tbody></table></div><?php else: ?><div class="empty-state"><span>▥</span><b>Reports will appear here</b><p>প্রথম Expense যোগ করার পর Category Report তৈরি হবে।</p><a class="btn btn-primary" href="add_expense.php">Add Expense</a></div><?php endif; ?>
    </section>
</main>
<script>
const categoryLabels = <?= json_encode($catLabels) ?>;
const categoryValues = <?= json_encode($catValues) ?>;
const monthLabels = <?= json_encode($monthLabels) ?>;
const monthValues = <?= json_encode($monthValues) ?>;
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>

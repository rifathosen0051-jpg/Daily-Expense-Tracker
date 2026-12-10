<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Expense History';
$search = trim((string)($_GET['search'] ?? ''));
$category = (string)($_GET['category'] ?? '');
$from = (string)($_GET['from'] ?? '');
$to = (string)($_GET['to'] ?? '');
$where = [];
$params = [];
if ($search !== '') { $where[] = '(title LIKE ? OR description LIKE ?)'; $params[] = "%{$search}%"; $params[] = "%{$search}%"; }
if ($category !== '' && in_array($category, categories(), true)) { $where[] = 'category = ?'; $params[] = $category; }
if ($from !== '') { $where[] = 'expense_date >= ?'; $params[] = $from; }
if ($to !== '') { $where[] = 'expense_date <= ?'; $params[] = $to; }
$sql = 'SELECT * FROM expenses' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY expense_date DESC, id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$filteredTotal = array_sum(array_map(fn($r) => (float)$r['amount'], $rows));

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>
<main class="main-content">
    <header class="topbar"><div><span class="eyebrow">YOUR TRANSACTION RECORDS</span><h1>Expense History</h1><p class="subtitle">আপনার সব খরচ দেখুন, খুঁজুন এবং পরিচালনা করুন</p></div><a class="btn btn-primary" href="add_expense.php">＋ Add New Expense</a></header>
    <?php if ($flashMessage): ?><div class="alert alert-<?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div><?php endif; ?>
    <section class="panel filter-panel">
        <form method="get" class="filter-form">
            <div class="field search-field"><label for="search">Search Expense</label><input id="search" name="search" placeholder="Search by title or note..." value="<?= e($search) ?>"></div>
            <div class="field"><label for="category">Category</label><select id="category" name="category"><option value="">All Categories</option><?php foreach (categories() as $cat): ?><option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="from">From Date</label><input id="from" type="date" name="from" value="<?= e($from) ?>"></div>
            <div class="field"><label for="to">To Date</label><input id="to" type="date" name="to" value="<?= e($to) ?>"></div>
            <div class="filter-buttons"><button class="btn btn-primary" type="submit">Filter</button><a class="btn btn-light" href="expense_history.php">Reset</a></div>
        </form>
    </section>
    <section class="panel table-panel">
        <div class="panel-heading"><div><h2>All Transactions</h2><p><?= count($rows) ?> record(s) found · Filtered total: <b><?= money($filteredTotal) ?></b></p></div></div>
        <?php if ($rows): ?><div class="table-scroll"><table><thead><tr><th>EXPENSE</th><th>CATEGORY</th><th>DATE</th><th>AMOUNT</th><th>NOTE</th><th>ACTION</th></tr></thead><tbody>
        <?php foreach ($rows as $row): ?><tr>
            <td><div class="expense-name"><span class="category-emoji"><?= category_icon($row['category']) ?></span><b><?= e($row['title']) ?></b></div></td>
            <td><span class="category-pill"><?= e($row['category']) ?></span></td>
            <td><?= e(date('d M Y', strtotime($row['expense_date']))) ?></td>
            <td class="amount-cell"><?= money($row['amount']) ?></td>
            <td class="note-cell"><?= e($row['description'] ?: '—') ?></td>
            <td><div class="action-group"><a class="row-action" href="edit_expense.php?id=<?= (int)$row['id'] ?>">Edit</a><form method="post" action="delete_expense.php" onsubmit="return confirm('Are you sure you want to delete this expense?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="row-action danger-link" type="submit">Delete</button></form></div></td>
        </tr><?php endforeach; ?>
        </tbody></table></div><?php else: ?><div class="empty-state"><span>⌕</span><b>No matching expenses</b><p>Search/filter পরিবর্তন করুন অথবা নতুন Expense যোগ করুন।</p><a class="btn btn-primary" href="add_expense.php">Add Expense</a></div><?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>

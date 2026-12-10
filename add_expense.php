<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Add Expense';
$errors = [];
$title = $amount = $category = $expenseDate = $description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string)($_POST['title'] ?? ''));
    $amount = trim((string)($_POST['amount'] ?? ''));
    $category = (string)($_POST['category'] ?? '');
    $expenseDate = (string)($_POST['expense_date'] ?? '');
    $description = trim((string)($_POST['description'] ?? ''));

    if ($title === '' || mb_strlen($title) > 120) $errors[] = 'Title is required and must be under 120 characters.';
    if (!is_numeric($amount) || (float)$amount <= 0) $errors[] = 'Enter an amount greater than zero.';
    if (!in_array($category, categories(), true)) $errors[] = 'Select a valid category.';
    $dateObj = DateTime::createFromFormat('Y-m-d', $expenseDate);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $expenseDate) $errors[] = 'Select a valid expense date.';

    if (!$errors) {
        $stmt = $pdo->prepare("INSERT INTO expenses (title, amount, category, expense_date, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $amount, $category, $expenseDate, $description]);
        flash('success', 'Expense added successfully.');
        header('Location: expense_history.php'); exit;
    }
}
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>
<main class="main-content">
    <header class="topbar"><div><span class="eyebrow">TRANSACTION MANAGEMENT</span><h1>Add New Expense</h1><p class="subtitle">নতুন খরচের তথ্য ফর্মে পূরণ করুন</p></div><a class="btn btn-light" href="expense_history.php">← Back to History</a></header>
    <section class="form-layout">
        <div class="panel form-panel">
            <div class="form-title"><span class="large-icon">＋</span><div><h2>Expense Information</h2><p>তারকা (*) চিহ্নিত ঘরগুলো পূরণ করা আবশ্যক</p></div></div>
            <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <form method="post" class="expense-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="field"><label for="title">Expense Title <em>*</em></label><input id="title" name="title" maxlength="120" required placeholder="e.g. Lunch, Bus fare, Books" value="<?= e($title) ?>"></div>
                <div class="field-row">
                    <div class="field"><label for="amount">Amount (BDT ৳) <em>*</em></label><div class="input-prefix"><span>৳</span><input id="amount" type="number" name="amount" min="0.01" step="0.01" required placeholder="0.00" value="<?= e($amount) ?>"></div></div>
                    <div class="field"><label for="category">Category <em>*</em></label><select id="category" name="category" required><option value="">Select category</option><?php foreach (categories() as $cat): ?><option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= category_icon($cat) ?> <?= e($cat) ?></option><?php endforeach; ?></select></div>
                </div>
                <div class="field"><label for="expense_date">Expense Date <em>*</em></label><input id="expense_date" type="date" name="expense_date" required value="<?= e($expenseDate ?: date('Y-m-d')) ?>"></div>
                <div class="field"><label for="description">Description <small>(Optional)</small></label><textarea id="description" name="description" rows="4" placeholder="Add a short note about this expense..."><?= e($description) ?></textarea></div>
                <div class="form-actions"><a class="btn btn-light" href="index.php">Cancel</a><button class="btn btn-primary" type="submit">Save Expense <span>→</span></button></div>
            </form>
        </div>
        <aside class="tip-card"><span class="tip-icon">✦</span><h3>Smart Expense Tracking</h3><p>সঠিক Category নির্বাচন করলে পরবর্তীতে আপনার খরচের রিপোর্ট ও বিশ্লেষণ সহজ হবে।</p><div class="tip-line"></div><b>Quick Tips</b><ul><li>প্রতিটি খরচের সঠিক Amount লিখুন।</li><li>যেদিন খরচ হয়েছে সেই Date নির্বাচন করুন।</li><li>প্রয়োজনে Description যোগ করুন।</li></ul></aside>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { flash('error', 'Invalid expense record.'); header('Location: expense_history.php'); exit; }
$stmt = $pdo->prepare('SELECT * FROM expenses WHERE id = ?');
$stmt->execute([$id]);
$expense = $stmt->fetch();
if (!$expense) { flash('error', 'Expense record not found.'); header('Location: expense_history.php'); exit; }

$pageTitle = 'Edit Expense';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $title = trim((string)($_POST['title'] ?? ''));
    $amount = trim((string)($_POST['amount'] ?? ''));
    $category = (string)($_POST['category'] ?? '');
    $expenseDate = (string)($_POST['expense_date'] ?? '');
    $description = trim((string)($_POST['description'] ?? ''));
    if ($title === '' || mb_strlen($title) > 120) $errors[] = 'Enter a valid title (maximum 120 characters).';
    if (!is_numeric($amount) || (float)$amount <= 0) $errors[] = 'Enter an amount greater than zero.';
    if (!in_array($category, categories(), true)) $errors[] = 'Select a valid category.';
    $dateObj = DateTime::createFromFormat('Y-m-d', $expenseDate);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $expenseDate) $errors[] = 'Select a valid date.';
    if (!$errors) {
        $update = $pdo->prepare('UPDATE expenses SET title=?, amount=?, category=?, expense_date=?, description=? WHERE id=?');
        $update->execute([$title, $amount, $category, $expenseDate, $description, $id]);
        flash('success', 'Expense updated successfully.');
        header('Location: expense_history.php'); exit;
    }
    $expense = array_merge($expense, compact('title','amount','category','description'));
    $expense['expense_date'] = $expenseDate;
}
require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/sidebar.php';
?>
<main class="main-content">
    <header class="topbar"><div><span class="eyebrow">TRANSACTION MANAGEMENT</span><h1>Edit Expense</h1><p class="subtitle">আগের খরচের তথ্য পরিবর্তন করুন</p></div><a class="btn btn-light" href="expense_history.php">← Back to History</a></header>
    <section class="form-layout"><div class="panel form-panel">
        <div class="form-title"><span class="large-icon">✎</span><div><h2>Update Expense Information</h2><p>Expense ID: #<?= (int)$id ?></p></div></div>
        <?php if ($errors): ?><div class="alert alert-error"><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" class="expense-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="field"><label>Expense Title <em>*</em></label><input name="title" maxlength="120" required value="<?= e($expense['title']) ?>"></div>
            <div class="field-row"><div class="field"><label>Amount (BDT ৳) <em>*</em></label><div class="input-prefix"><span>৳</span><input type="number" name="amount" min="0.01" step="0.01" required value="<?= e((string)$expense['amount']) ?>"></div></div>
            <div class="field"><label>Category <em>*</em></label><select name="category" required><?php foreach (categories() as $cat): ?><option value="<?= e($cat) ?>" <?= $expense['category'] === $cat ? 'selected' : '' ?>><?= category_icon($cat) ?> <?= e($cat) ?></option><?php endforeach; ?></select></div></div>
            <div class="field"><label>Expense Date <em>*</em></label><input type="date" name="expense_date" required value="<?= e($expense['expense_date']) ?>"></div>
            <div class="field"><label>Description</label><textarea name="description" rows="4"><?= e($expense['description'] ?? '') ?></textarea></div>
            <div class="form-actions"><a class="btn btn-light" href="expense_history.php">Cancel</a><button class="btn btn-primary" type="submit">Update Expense →</button></div>
        </form>
    </div><aside class="tip-card"><span class="tip-icon">✦</span><h3>Keep Records Accurate</h3><p>খরচের Amount, Category ও Date সঠিক রাখুন, যাতে আপনার রিপোর্ট নির্ভুল থাকে।</p></aside></section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>

BUDGET MANAGEMENT FEATURE - UPDATE INSTRUCTIONS

This version adds a separate Budget page (budget.php) and a monthly_budgets table.

If you are installing this project for the first time:
1. Extract the ZIP into C:\\xampp\\htdocs\\
2. Start Apache and MySQL in XAMPP.
3. Open http://localhost/phpmyadmin/
4. Import database/daily_expense_tracker.sql
5. Open http://localhost/Daily_Expense_Tracker_Pro/

If you already have the previous project and existing expense data:
1. Back up your existing project folder and database first.
2. Replace the project files with the updated files, preserving config/database.php settings.
3. In phpMyAdmin select daily_expense_tracker, open the SQL tab and run:

CREATE TABLE IF NOT EXISTS monthly_budgets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  budget_month DATE NOT NULL UNIQUE,
  amount DECIMAL(12,2) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_budget_amount_positive CHECK (amount > 0)
) ENGINE=InnoDB;

4. Open http://localhost/Daily_Expense_Tracker_Pro/budget.php

Budget is a single total limit per month. Expense totals are calculated from the existing expenses table by expense_date. The page shows budget, total spent, remaining amount, percentage used, warning at 80%, and exceeded status at 100% or more.

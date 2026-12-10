DAILY EXPENSE TRACKER - CSE 3120 WEB PROGRAMMING
================================================

REQUIREMENTS
- XAMPP (Apache + MySQL/MariaDB)
- PHP 8.1 or newer
- A modern web browser

INSTALLATION
1. Extract this folder into: C:\xampp\htdocs\
2. Open XAMPP Control Panel.
3. Start Apache and MySQL.
4. Open http://localhost/phpmyadmin
5. Choose Import and select:
   database/daily_expense_tracker.sql
6. If your MySQL username/password differs from the XAMPP default,
   update config/database.php.
7. Open:
   http://localhost/Daily_Expense_Tracker_Pro/

PAGES (EACH PAGE IS A SEPARATE PHP FILE)
- index.php             Dashboard
- add_expense.php      Add Expense
- expense_history.php  Search, filter, edit and delete records
- edit_expense.php     Update an expense
- delete_expense.php   Delete handler (POST only)
- reports.php          Category and monthly reports

PROJECT FEATURES
- Separate pages and shared reusable includes
- Dashboard totals and recent transactions
- Daily spending chart and category doughnut chart
- Add, view, update and delete expense records
- Search by title/description
- Filter by category and date range
- Category and monthly reports
- Server-side input validation
- PDO prepared statements
- CSRF token checks on forms
- HTML output escaping
- Responsive sidebar and layout

NOTES
- Charts use Chart.js from a CDN, so an internet connection is needed for charts.
- The app starts with an empty database. Add your own test expenses.
- Record actual test results and screenshots in your lab report.
- This is an educational lab project, not a production financial service.

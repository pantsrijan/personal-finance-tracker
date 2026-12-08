# Personal Finance Tracker

A secure web application for tracking personal income and expenses. Users create an account, record transactions by category, and see a monthly summary with a spending chart. Each user can only see their own data.

Built for CS 3311: Secure Client-Server Web Development.

## Features
- Registration, login and logout with session management
- Add, edit, delete and filter income and expense transactions (by category and date range)
- Default categories (Salary, Freelance, Rent, Food, Transportation, Entertainment, Shopping, Other) created for every new user
- Monthly dashboard with income, expense and balance totals, a month picker, and a Chart.js spending-by-category chart
- AJAX username availability check on the signup page (`fetch` with async/await)
- Read-only JSON API for the logged-in user's transactions (`api/transactions.php`)

## Tech Stack
- Frontend: HTML, CSS, JavaScript (fetch/AJAX), Chart.js
- Backend: PHP (mysqli)
- Database: MySQL
- Tools: XAMPP, VS Code, Git and GitHub

## Security Measures
- Passwords hashed with `password_hash()` and checked with `password_verify()`
- `session_regenerate_id(true)` at login; sessions fully destroyed at logout; cookie flags
- Prepared statements for every database query (prevents SQL injection)
- CSRF tokens on every POST form
- Every query is scoped to the logged-in user's ID, taken from the session and never from the form or URL
- Server-side validation and output escaping
- The API rules (401, 404, 405)
401: you must be logged in.
404: a record that isn’t yours looks like it doesn’t exist.
405: only reading is allowed, so nobody can change data through the API.

## Database
Three tables, all linked to a user ID: `users`, `categories` and `transactions`. See `schema.sql`.

## API
`GET api/transactions.php` returns the logged-in user's transactions as JSON.
- `?id=5` returns a single transaction
- `?from=YYYY-MM-DD&to=YYYY-MM-DD` filters by date

## Run Locally
1. Install XAMPP and start Apache and MySQL
2. Place this folder in `C:\xampp\htdocs\` and import `schema.sql` in phpMyAdmin
3. Add a `config.php` with your database settings (not included in the repo for security)
4. Open `http://localhost/personal-finance-tracker/`

## Future Improvements
- Email verification and password reset
- User-defined categories

## Author
Srijan Pant
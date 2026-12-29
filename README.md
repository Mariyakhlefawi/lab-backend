# Campus Lab Equipment & Maker-Space Loan System (Backend)

Backend API for the Campus Lab Equipment & Maker-Space Loan System, built with PHP (PDO) and MySQL, deployed on Railway.

## Live Deployment
- **API Base URL:** `https://lab-backend-production-ae722767.up.railway.app`
- **Sample Endpoints:**
  - `GET /getequipment.php`
  - `POST /login.php`
  - `GET /getmyloans.php`
  - `GET /adminanalytics.php`

## Database Schema
The SQL schema is located at `database/campus_lab_loan.sql` and contains the following tables with foreign key constraints:
- `categories`
- `labs`
- `users`
- `equipment`
- `loans`

Note: `CREATE DATABASE` and `USE` statements were intentionally removed so the script can be imported directly into an existing Railway `railway` database.

### Importing into Railway MySQL
1. Open your Railway MySQL service (`railway` database) via MySQL client, CLI, or import tool.
2. Run/import `database/campus_lab_loan.sql`.

## Configuration Note
For presentation stability and live demo reliability, `config.php` currently uses the active deployment database configuration. Migration to environment variables (`getenv()` / Railway Variables) and credential rotation are planned after the evaluation.

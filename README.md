# ShopEase: 3D Shop Inventory & Sales Management System

> **Web Programming Lab — University Final Project (Portfolio Quality)**  
> Built with **PHP 8+ OOP**, **PDO MySQL (InnoDB)**, **Vanilla JavaScript (Fetch API)**, and **Google `<model-viewer>` / Three.js**.  
> Visual Design System: Locked **"violet-glass"** design token architecture.

---

## 1. System Overview & Architecture

ShopEase is a full-featured retail inventory, sales, and financial management system designed for speed, security, and next-generation 3D product inspection.

- **Primary 3D Engine:** Google `<model-viewer>` web component with built-in rotate, pinch-to-zoom, studio lighting toggles, and instant mobile Augmented Reality (WebXR, Scene Viewer for `.glb`, iOS Quick Look for `.usdz`).
- **Hero & Showroom 3D:** Three.js CDN (deferred) used exclusively for the homepage hero crystal and the interactive isometric retail showroom (`pages/showroom.php`).
- **Performance Optimization:** 
  - `IntersectionObserver` automatically pauses Three.js render loops when off-screen (0% GPU/CPU idle drain).
  - WebGL context detection with automatic graceful fallback to 2D raster posters.
  - Native card-tilt helper (`assets/js/tilt.js`) using lightweight CSS transforms without external libraries.
  - Full adherence to `prefers-reduced-motion`.

---

## 2. Default Demo Credentials & Roles

| Role | Email Address | Password | Permissions |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@shopease.local` | `Admin123!` | Full system control: Dashboard, Analytics, Inventory, POS, Expenses, Daily Closing, Users |
| **Cashier 1** | `john@shopease.local` | `Cashier123!` | POS terminal, Hold Bills (own), Invoices, Sales history, Profile settings |
| **Cashier 2** | `sarah@shopease.local` | `Cashier123!` | POS terminal, Hold Bills (own), Invoices, Sales history, Profile settings |

---

## 3. Local Installation & XAMPP Setup

### Step 1: Place Files in XAMPP `htdocs`
Clone or copy the project folder directly into your XAMPP web root:
```bash
# Windows default path:
C:\xampp\htdocs\shopease
```

### Step 2: Start Apache and MySQL
Open the **XAMPP Control Panel** and click **Start** next to:
- **Apache** (Default Port: 80 / 443)
- **MySQL** (Default Port: 3306)

### Step 3: Database Setup & Migration

> ⚠️ **CRITICAL BACKUP WARNING:**  
> Before applying database migrations or running resets, **always create a complete backup** of the database selected by `DB_NAME` in `.env` (default: `shopease`):
> ```bash
> mysqldump -h 127.0.0.1 -u root -p shopease > backup_$(date +%Y%m%d_%H%M%S).sql
> ```

ShopEase strictly separates safe schema migrations from demo seeds and destructive resets:

1. **Configure Environment Secrets:**
   Copy `.env.example` to `.env` and set database and production mail values. Production password resets require an explicit HTTPS `TRUSTED_BASE_URL` and a valid `MAIL_FROM_ADDRESS`. `.env` is ignored by Git; do not commit it.
2. **Safe Schema Setup (New Install):**
   Imports all tables using `CREATE TABLE IF NOT EXISTS` without deleting or resetting any data:
   ```bash
   mysql -h 127.0.0.1 -u root -p shopease < sql/schema.sql
   ```
   For an existing installation, back up the database first and run the repeatable migration using the database configured in `.env`:
   ```bash
   php sql/migrations/20261115_release_hardening.php
   ```
   The migration adds the checkout request hash and cashier-scoped idempotency index, adds and backfills `daily_closings.net_sales` when needed, creates the invoice-sequence/register-lock tables, and preserves existing records. Existing rows with legacy idempotency keys but no request hash will safely reject retries using those keys.
3. **Demo Seed Data (Safe / Optional):**
   Seeds sample products, categories, suppliers, and admin/cashier demo accounts using `INSERT IGNORE`:
   ```bash
   mysql -h 127.0.0.1 -u root -p shopease < sql/seed.sql
   ```
4. **Destructive Reset (Development Only):**
   ⚠️ **WARNING:** `sql/reset.sql` permanently drops all tables and wipes all records. Use only when setting up an empty development sandbox.
   ```bash
   mysql -h 127.0.0.1 -u root -p shopease < sql/reset.sql
   mysql -h 127.0.0.1 -u root -p shopease < sql/schema.sql
   mysql -h 127.0.0.1 -u root -p shopease < sql/seed.sql
   ```

### Step 4: Access the Application
Open your browser and visit:
```text
http://localhost/shopease/
```

---

## 4. Key Business Logic & Financial Formulas

1. **Atomic POS Checkout (`classes/Sale.php`):**
   - Executed within a single PDO transaction with row-level locks (`SELECT stock_quantity FROM products WHERE id = ? FOR UPDATE`).
   - Prevents race conditions and negative inventory during concurrent checkouts.
   - Re-verifies selling prices on the server; frozen prices are copied into `sale_items`.
   - Rejects expired products automatically.
2. **Hold & Resume Bills (`classes/HeldBill.php`):**
   - Cashiers can park carts to `held_bills` (F8 shortcut). Stock is **not** decremented until final checkout.
   - Resuming checks current live inventory and warns if quantities have changed.
3. **Net Profit Calculation (`classes/Report.php`):**
   $$\text{Net Profit} = \text{Gross Sales} - \text{Discounts} - \text{COGS} - \text{Operational Expenses}$$
4. **Daily Closing Drawer Audit & Register Locking (`classes/DailyClosing.php`):**
   - Reconciles expected cash against counted cash in drawer:
     $$\text{Difference} = \text{Counted Cash} - \text{Expected Cash}$$
   - Synchronizes atomically with `Sale::checkout()` using row-level exclusive locks on `register_locks` (`FOR UPDATE`).
   - Once a register date is closed, all subsequent sale attempts for that business date are strictly blocked.
   - Snapshots daily totals into immutable `daily_closings` records.
5. **Real-Time Low Stock Detection (`classes/LowStockChecker.php`):**
   - Queries active inventory where current physical stock is at or below threshold:
     $$\text{stock\_quantity} \le \text{low\_stock\_level}$$
   - Drives real-time dashboard warning banners and system notification alerts.

---

## 5. Automated Testing & Isolated Sandbox Test Runner

ShopEase includes an automated regression and route-level integration test suite designed to guarantee zero data loss:

```bash
# Run test suite using PHP CLI:
php tests/test_suite.php
```

### Safety Guarantees:
- **Dedicated Unique Sandbox:** Generates a unique, dedicated database for each test run (e.g. `shopease_test_20261115_...`). It **never** drops, truncates, or touches the production or development database (`shopease`).
- **Safe Cleanup Ownership:** The test runner drops a database only after it has successfully created that database itself; a pre-existing name collision is preserved.
- **Environment Isolation:** Process-provided test database settings take precedence over `.env`. Route subprocesses verify the selected database and refuse to run if it does not match the test database.
- **Route-Level Integration Testing:** Exercises the actual application routes (`pages/invoice.php`, `api/products.php`, `api/checkout.php`) via isolated sub-processes rather than recreating boolean checks in test code.
- **Automated Teardown:** Completely drops only the dedicated test database in a `finally` block, leaving zero persistent test remnants.

---

## 6. Security & Defense Checklist

- [x] **SQL Injection:** 100% prepared statements via PDO singleton (`Database::fetch`, `Database::fetchAll`, `Database::execute`).
- [x] **XSS Mitigation:** All outputs escaped using `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')` via `e()` helper.
- [x] **CSRF Hardening:** Cryptographic session-bound tokens required for all state-modifying POST requests and Fetch API calls (`Csrf::validateRequest()`).
- [x] **File Upload Security:** File content and extension/MIME checks, constrained upload subdirectories, randomized filenames, and `.htaccess` blocking PHP execution inside `assets/uploads/`.
- [x] **Brute Force Protection:** Login and password-reset attempts are isolated; login lockout applies after 5 failures in 15 minutes.
- [x] **Password Reset Safety:** Reset tokens are consumed atomically, are single-use, and are revoked when a password changes.
- [x] **Held Bill Integrity:** Resuming a held bill locks and consumes its record in one transaction so concurrent requests cannot load it twice.
- [x] **Role Authorization:** Dual client/server role verification. Hiding UI buttons is never relied upon.
- [x] **Auth Fail-Closed:** `Auth::check()` catches all database exceptions and returns `false`. `Auth::requireLogin()` and authentication-protected APIs return HTTP 503 (`Retry-After: 30`) when a session exists but the database cannot verify it — the session is preserved for reconnection but access is denied. The database connection itself also issues HTTP 503 before terminating when it cannot connect at all.
- [x] **Security Headers:** Every response includes `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, and `X-XSS-Protection: 0` (set in `config/config.php`).
- [x] **Webroot Hardening:** `.htaccess` at the document root blocks direct HTTP access to `.log`, `.env`, `.sql`, `.ini`, `.sh`, `.md`, `.jsonl`, `.bak`, `.example`, `.dbml` files and the `classes/`, `config/`, `includes/`, `scratch/`, `sql/`, `storage/`, `tests/` directories. `storage/.htaccess` and `storage/logs/.htaccess` additionally deny all requests.
- [x] **Runtime Log Location:** Error log is written to `storage/logs/error.log` (outside the web root when storage is placed above `htdocs`, or blocked by `.htaccess` on shared hosting).
- [x] **Password Length Guard:** Passwords longer than 72 bytes are rejected at signup, login, password-change, and password-reset endpoints to prevent bcrypt silent truncation.
- [x] **Authentication Rate Limiting:** Login failures are limited to 5 per account and 25 per IP over 15 minutes; successful login clears only that account's failures. Signup requests, including invalid submissions, are limited to 5 per IP per hour using a per-IP database lock. The `ALLOW_PUBLIC_SIGNUP` environment variable controls whether public registration is permitted at all (default `false` in production).

---

## 6a. Production Deployment Notes

### Least-Privilege Database Account
Never run the application as the MySQL `root` user. Create a dedicated account with only the permissions the app needs:

```sql
CREATE USER 'shopease_app'@'localhost' IDENTIFIED BY '<strong-random-password>';
GRANT SELECT, INSERT, UPDATE, DELETE ON shopease.* TO 'shopease_app'@'localhost';
-- For the test runner only (CI/CD host):
GRANT CREATE, DROP ON `shopease_test_%`.* TO 'shopease_app'@'localhost';
FLUSH PRIVILEGES;
```

Then set `.env`:
```dotenv
DB_USER=shopease_app
DB_PASS=<strong-random-password>
```

### Reverse Proxy / HTTPS Detection
When running behind Nginx, Caddy, or any load balancer, set the `TRUSTED_PROXIES` environment variable to the proxy's IP or a specific IPv4/IPv6 CIDR (comma-separated). The application reads `X-Forwarded-Proto` only from trusted proxies to set the session cookie `Secure` flag correctly. Wildcards and all-address CIDRs (such as `0.0.0.0/0` or `::/0`) are not accepted:

```dotenv
TRUSTED_PROXIES=127.0.0.1,10.0.0.0/8
```

Without this, the session cookie `Secure` flag defaults to whatever the direct connection protocol is (`$_SERVER['HTTPS']`).

For existing databases created before the IP rate-limit index was added to `sql/schema.sql`, apply this once:

```sql
ALTER TABLE `login_attempts`
  ADD INDEX `idx_login_attempts_ip_time` (`ip_address`, `attempted_at`);
```

### Signup Policy
Set `ALLOW_PUBLIC_SIGNUP=false` in production (this is the default when the variable is absent in production mode). Accounts should be created by an administrator through the Users management panel.

```dotenv
ALLOW_PUBLIC_SIGNUP=false
```

### Local Development Server
The PHP built-in web server does **not** process `.htaccess` files. Use the included `router.php` to enforce the same file-access control rules locally:

```bash
php -S 127.0.0.1:8000 -t . router.php
```

### Session Storage
Sessions are stored in `storage/sessions/`. On Linux/production, ensure this directory is:
- **Not** web-accessible (covered by `storage/.htaccess` and webroot deny rules)
- **Writable** by the web server process user: `chown www-data:www-data storage/sessions && chmod 750 storage/sessions`

### Environment File
`.env` is listed in `.gitignore` and must never be committed. Additionally, `.htaccess` and `router.php` both return HTTP 404 for any direct request to `.env` or `.env.*`.

---

## 7. 3D / AR Asset Pipeline

ShopEase supports optional per-product 3D model viewing and mobile Augmented Reality via Google `<model-viewer>`. **No 3D model files are shipped with this repository** — the feature framework is in place but requires you to upload your own assets.

### How It Works
- The product detail modal (`includes/product_detail_modal.php`) checks whether `model_3d_path` is set for a product.
- **With a model:** Renders a fully interactive `<model-viewer>` with rotate, zoom, studio-lighting toggles, and one-tap AR (WebXR Scene Viewer on Android, iOS Quick Look on iPhone/iPad).
- **Without a model:** Gracefully falls back to the product's standard 2D image with a "No 3D model uploaded" label — no broken UI, no JavaScript errors.

### Uploading a 3D Model
1. In the Admin panel, open **Products → Edit** for any product.
2. Upload a `.glb` file (Binary GLTF) in the "3D Model" field. `.usdz` for iOS Quick Look can be added separately.
3. The file is stored under `assets/uploads/models/` with a randomized filename.

### Asset Guidelines
| Property | Recommended Target |
|---|---|
| **Format** | Binary `.glb` (primary), `.usdz` (iOS AR) |
| **File size** | Under 1–2 MB per model |
| **Polygon count** | Under 15,000 triangles |
| **Textures** | Embedded WebP or 1024 × 1024 JPEG |
| **Max upload size** | 10 MB (enforced server-side) |

> **Note:** Producing or licensing production-quality 3D models is outside the scope of this project. Tools such as Blender (free/open-source) can export `.glb` from 3D scans or modeled assets.

---

## 8. Examination Defense Q&A

**Q1: How do you prevent two cashiers from selling the last item at the exact same second?**  
*Answer:* We use a PDO transaction combined with MySQL row-level locking (`FOR UPDATE`). When cashier A begins checkout, the product row is locked. Cashier B's checkout query is forced to wait until A's transaction commits or rolls back. B then reads the updated stock (`0`) and the checkout aborts with an overselling exception.

**Q2: Why use `<model-viewer>` instead of Three.js on every product card?**  
*Answer:* Initializing 20+ Three.js WebGL contexts on a single product catalog page exhausts browser memory and GPU limits. `<model-viewer>` is built as an official Google Web Component with lazy loading (`loading="lazy"`), native WebXR AR triggers, and unified poster fallbacks that consume minimal memory. Three.js is reserved exclusively for the standalone hero and showroom scenes.

**Q3: How is the Net Profit calculated and why are prices copied into `sale_items`?**  
*Answer:* If a product's price or cost changes next month, historical sales figures must not alter. At checkout, `unit_price` and `cost_price` are snapshotted into `sale_items`. Net profit accurately subtracts historical Cost of Goods Sold (COGS) and operational expenses from actual revenue collected.

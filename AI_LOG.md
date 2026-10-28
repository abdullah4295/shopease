# AI Development & Architectural Audit Log

> **Project:** ShopEase: 3D Shop Inventory & Sales Management System  
> **Course:** Web Programming Lab (Final Project)  
> **Architecture & UI Standard:** Locked v3 "violet-glass" Token System  

---

## 1. Development Lifecycle Summary

| Phase | Core Objective | Key Deliverables | Status |
| :--- | :--- | :--- | :--- |
| **Phase 1** | Foundation & Security | `schema.sql`, `Database.php`, `Auth.php`, `Csrf.php`, `theme.css`, Base layouts | Completed & Verified |
| **Phase 2** | Catalog & Upload Pipeline | `Product.php`, `Category.php`, `Upload.php`, `tilt.js`, Product management | Completed & Verified |
| **Phase 3** | High-Speed 3D POS | `Cart.php`, `HeldBill.php`, `Sale.php`, `pos.php`, `invoice.php` (80mm/A4) | Completed & Verified |
| **Phase 4** | Operations & Analytics | `Expense.php`, `DailyClosing.php`, `Report.php`, `dashboard.php`, Notifications | Completed & Verified |
| **Phase 5** | 3D Experience & Profile | Three.js Hero, Product Detail 3D Modal, `User.php`, Password Reset, 404 | Completed & Verified |
| **Phase 6** | 3D Showroom | Isometric Three.js Showroom, Raycasted Pedestals, Category Hotspots | Completed & Verified |
| **Phase 7** | Quality Assurance & Docs | `README.md`, `AI_LOG.md`, Git Commit Roadmap, Defense Q&A | Completed & Verified |

---

## 2. Key Architectural Decisions & Mitigations

1. **Strict Line Count Discipline:** Every generated file was architected under ~300 lines by splitting large views into clean modular partials (`includes/product_modals.php`, `includes/pos_cart.php`, `assets/js/pos.js`, `includes/product_detail_modal.php`).
2. **Database Integrity & Race Conditions:** Used atomic transactions with `FOR UPDATE` pessimistic row locking in `Sale::checkout()` to eliminate the risk of race conditions or negative inventory.
3. **Dual 3D Technology Separation:**
   - Isolated Three.js exclusively to `index.php` and `pages/showroom.php` using deferred loading so CRUD operations maintain instantaneous response times.
   - Employed Google `<model-viewer>` for catalog cards and inspection modals with `loading="lazy"` and built-in mobile AR triggers.
4. **Student Live Coding Stub (`classes/LowStockChecker.php`):**
   - As mandated by examination rules, `LowStockChecker::check()` was strictly kept as a signature returning `[]` with docblock and `// TODO: student writes this logic by hand`. The student writes the actual stock check live during the oral presentation.

---

## 3. Git Commit Roadmap (22 Atomic Commits)

You can use the following clean, professional Git history to commit your project:

```bash
# 1. Project Initialization & Database
git add config/ sql/
git commit -m "feat(core): initialize database schema, foreign keys, indexes, and seed data"

# 2. Core Security & Foundation
git add classes/Database.php classes/Csrf.php classes/Auth.php includes/error_handler.php
git commit -m "feat(security): implement PDO singleton, CSRF protection, and rate-limited auth"

# 3. Design System & Layout Partials
git add assets/css/theme.css includes/header.php includes/sidebar.php includes/topbar.php includes/footer.php
git commit -m "feat(ui): implement locked violet-glass design token system and base layouts"

# 4. Authentication Views
git add login.php signup.php logout.php assets/uploads/.htaccess
git commit -m "feat(auth): add responsive login, cashier registration, and upload protection"

# 5. File Upload Handler
git add classes/Upload.php
git commit -m "feat(upload): build binary-validated file upload handler for 2D images and 3D models"

# 6. Categories & Suppliers CRUD
git add classes/Category.php classes/Supplier.php pages/categories.php pages/suppliers.php
git commit -m "feat(catalog): create category and supplier management controllers and views"

# 7. Products & Vanilla Tilt
git add classes/Product.php assets/js/tilt.js pages/products.php includes/product_modals.php api/products.php
git commit -m "feat(products): build product catalog with soft delete, 3D model paths, and card tilt"

# 8. POS Cart Engine
git add classes/Cart.php
git commit -m "feat(pos): implement server-recalculated cart engine with discount caps"

# 9. Bill Hold & Resume
git add classes/HeldBill.php api/hold_bill.php
git commit -m "feat(pos): add hold-bill persistence with F8 hotkey and stock re-verification"

# 10. Atomic Checkout Transaction
git add classes/Sale.php api/checkout.php
git commit -m "feat(pos): implement atomic checkout transaction with row locking and price snapshotting"

# 11. Dual-Format Invoices
git add pages/invoice.php
git commit -m "feat(invoice): create print-ready invoice with dual 80mm thermal and A4 layouts"

# 12. POS Terminal Interface
git add pages/pos.php includes/pos_cart.php assets/js/pos.js
git commit -m "feat(pos): assemble high-velocity 3D POS terminal with debounced search and shortcuts"

# 13. Student Low Stock Stub
git add classes/LowStockChecker.php
git commit -m "feat(inventory): add student low stock checker stub for live presentation"

# 14. Operational Expenses
git add classes/Expense.php pages/expenses.php
git commit -m "feat(finance): add operational expense tracking and category breakdown"

# 15. Financial Reports & KPIs
git add classes/Report.php pages/sales.php
git commit -m "feat(reports): build sales history, CSV stream exporter, and profit aggregations"

# 16. Daily Closing Audit
git add classes/DailyClosing.php api/daily_closing.php pages/daily_closing.php
git commit -m "feat(closing): implement daily cash drawer audit and immutable closing snapshots"

# 17. System Notifications
git add classes/Notification.php api/notifications.php
git commit -m "feat(notifications): add unread notification polling and alert drawer"

# 18. Executive Dashboard
git add pages/dashboard.php
git commit -m "feat(dashboard): build executive analytics dashboard with Chart.js 4 visualizations"

# 19. Three.js Hero & Landing Page
git add assets/js/hero_3d.js index.php
git commit -m "feat(landing): implement Three.js hero scene with IntersectionObserver and glass layout"

# 20. 3D Inspection Modal, User Profiles & Theme Persistence
git add includes/product_detail_modal.php classes/User.php pages/profile.php api/theme.php
git commit -m "feat(user): add product 3D AR modal, user profile management, and dark theme toggling"

# 21. Password Recovery & 404
git add pages/forgot_password.php pages/reset_password.php 404.php
git commit -m "feat(auth): implement token-based password reset and styled 404 error page"

# 22. 3D Showroom & Documentation
git add pages/showroom.php assets/js/showroom_3d.js README.md AI_LOG.md
git commit -m "feat(showroom): build interactive 3D retail showroom and publish documentation"
```

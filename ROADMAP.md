# Pharmacy Management System — Milestone Roadmap (`ROADMAP.md`)

> **Workflow Rule:** Build strictly ONE milestone per Claude session.
> Loop: `Read Docs → Propose Plan → Approve → Implement → Verify DoD Checklist → Git Commit → Update Status → Start New Chat`.

---

## Milestone 1: Foundation, Auth, RBAC & Shop Settings
**Status:** `[ ] Pending`  
**Tables:** `roles`, `permissions`, `role_permissions`, `users`, `user_login_logs`, `shop_settings`, `audit_logs`

### Scope
- **Backend:**
  - Project scaffolding, DB connection, migrations/ORM setup, base error handling, pagination & validation helpers.
  - Seed default roles (`admin`, `manager`, `pharmacist`, `cashier`), permissions, and initial admin user.
  - Auth APIs (Login, Logout, Refresh/Me, Change Password) + automatic `user_login_logs` recording.
  - RBAC permission middleware/guard (`requirePermission('...')`).
  - Reusable `logAudit(userId, action, entityType, entityId, oldValues, newValues)` service for all future modules.
  - User CRUD (create staff, assign role, activate/deactivate, soft delete).
  - `shop_settings` GET/UPDATE (pharmacy name, drug license, logo upload, VAT %, receipt width, prefixes, expiry alert days).
- **Frontend:**
  - Login page, protected app layout with role-aware sidebar navigation.
  - Staff & Roles Management page (role permissions matrix + `max_discount_percent`).
  - Shop Settings page.

### Definition of Done (Verify Before Commit)
- [ ] Admin can log in; failed & successful logins appear in `user_login_logs`.
- [ ] Cashier role is blocked (403) from admin-only endpoints (e.g., updating `shop_settings`).
- [ ] Updating shop settings persists and logs an entry in `audit_logs`.

---

## Milestone 2: Medicine Catalog, Unit Conversion & Bulk Import
**Status:** `[ ] Pending`  
**Tables:** `manufacturers`, `medicine_categories`, `racks`, `medicines`, `medicine_units`

### Scope
- **Backend:**
  - CRUD for `manufacturers`, `medicine_categories`, and `racks`.
  - `medicines` CRUD with nested `medicine_units` (enforce exactly 1 base unit with `conversion_factor = 1`, e.g., `Piece=1, Strip=10, Box=100`).
  - Fast search endpoint by `brand_name`, `generic_name`, or `barcode`.
  - Alternative medicine lookup endpoint (same `generic_name` + `strength`, different brand).
  - Bulk import (CSV/Excel upload with row-level validation & error report) + Export catalog.
- **Frontend:**
  - Master setup tabs (Manufacturers, Categories, Racks).
  - Medicine list with search/filters (category, rack, controlled drug flag).
  - Add/Edit Medicine form with dynamic Unit Conversion builder (`1 Box = 10 Strips = 100 Pieces`).
  - Bulk CSV/Excel Import modal.

### Definition of Done (Verify Before Commit)
- [ ] Can create a medicine with Box (100), Strip (10), Piece (1) units and rack `A-01`.
- [ ] Cannot save a medicine without a base unit (`conversion_factor = 1`).
- [ ] Bulk CSV import creates medicines + units cleanly and rejects invalid rows without crashing.

---

## Milestone 3: Suppliers, Purchase Orders, Stock-In & Batches
**Status:** `[ ] Pending`  
**Tables:** `suppliers`, `purchase_orders`, `purchase_order_items`, `purchases`, `purchase_items`, `purchase_returns`, `purchase_return_items`, `supplier_ledger`, `medicine_batches`, `stock_movements`

### Scope
- **Backend:**
  - Supplier CRUD + `supplier_ledger` payment entry & running balance calculation.
  - Purchase Order (PO) CRUD + "Generate PO from Low Stock" endpoint.
  - **Purchase Stock-In (ACID Transaction):**
    - Convert `qty_in_unit * conversion_factor + bonus_qty_base` into base units.
    - Calculate `purchase_price_base` and `mrp_base` accurately.
    - Upsert `medicine_batches` (`+total_qty_base`) + append `stock_movements` (`PURCHASE`).
    - Update `supplier_ledger` + `suppliers.current_due` + linked PO status.
  - **Purchase Return (ACID Transaction):** Deduct batch stock (`PURCHASE_RETURN`), reduce supplier payable via `supplier_ledger`.
  - Batch inventory list endpoint (filterable by medicine, expiring soon, expired, depleted) + Batch Stock Movement history.
- **Frontend:**
  - Suppliers list, detail page with Ledger & "Pay Supplier" modal.
  - Purchase Orders list & create/receive flow.
  - Purchase Entry (Stock-In) screen (select medicine, unit, batch no, MFG/EXP, qty, bonus qty, TP, MRP, discount, VAT, paid amount).
  - Purchase Return screen + Batch-wise Stock & Movement Ledger viewer.

### Definition of Done (Verify Before Commit)
- [ ] Buying `2 Boxes` (`100 pcs/box`) + `10 bonus pcs` adds exactly `210` base units to `medicine_batches` and logs `+210` in `stock_movements`.
- [ ] Supplier due updates accurately on credit purchase, partial payment, and purchase return.
- [ ] Same supplier + same invoice no is blocked by unique constraint.

---

## Milestone 4: Customers, Prescriptions & Cash Register Shifts
**Status:** `[ ] Pending`  
**Tables:** `customers`, `prescriptions`, `customer_ledger`, `cash_register_shifts`

### Scope
- **Backend:**
  - Customer CRUD (quick-create by name + phone for POS speed).
  - Customer Due Ledger (`customer_ledger`): view due history, collect full/partial due payment (links to active `shift_id` if cash).
  - Prescription upload (image/PDF file storage) + link to customer, doctor name, hospital, date.
  - **Cash Register Shift Lifecycle:**
    - Open Shift (`opening_cash`), get current active shift (only 1 OPEN shift per cashier/register).
    - Close Shift: auto-compute `expected_cash` using the formula in `SCHEMA.md`, store `actual_cash` and `variance`.
- **Frontend:**
  - Customers list (with Due badge & "Due Customers Only" filter) + Customer Detail (Purchase History, Due Ledger, Collect Payment modal, Prescriptions).
  - Shift Open/Close modal + Shift History table showing Expected vs Actual Cash & Variance.

### Definition of Done (Verify Before Commit)
- [ ] Cannot open a second shift while one is already `OPEN`.
- [ ] Collecting ৳500 cash due from a customer reduces `customers.current_due`, adds a `PAYMENT_RECEIVED` ledger row, and increases shift `expected_cash` by ৳500.
- [ ] Prescription image/PDF uploads and previews cleanly.

---

## Milestone 5: POS & Billing (FEFO, Split Payment, Hold/Resume, Print)
**Status:** `[ ] Pending`  
**Tables:** `sales`, `sale_items`, `sale_payments` (integrates `medicine_batches`, `stock_movements`, `customer_ledger`, `prescriptions`, `cash_register_shifts`)

### Scope
- **Backend:**
  - POS Medicine Lookup: returns available stock (sum of active non-expired batches), default FEFO batch, all available units with unit prices, rack location, controlled drug flag, and same-generic alternatives if stock = 0.
  - **Create/Complete Sale (ACID Transaction):**
    - Require open `cash_register_shifts`.
    - Enforce `role.max_discount_percent` and `prescription_id` if any item is `is_controlled_drug = true`.
    - Lock batch rows (`FOR UPDATE`), verify `expiry_date > today` & sufficient `qty_available`, auto-split across multiple FEFO batches if needed.
    - Store `cost_price_base_snapshot` in `sale_items`.
    - Deduct `medicine_batches.qty_available` + insert `stock_movements` (`SALE`).
    - Record split `sale_payments` (Cash + bKash + Card + Due). If `due_amount > 0`, require `customer_id` and insert `customer_ledger` (`SALE_DUE`).
  - **Hold & Resume Bill:** Save `status = 'HOLD'` WITHOUT touching stock/cash; resume into POS cart or delete held bill.
  - **Void Sale** (Admin/Manager permission): reverse stock, payments, customer due, and log in `audit_logs`.
- **Frontend:**
  - Keyboard-friendly POS screen (barcode/brand/generic search, unit selector Box/Strip/Piece, FEFO batch display, alternative medicine popup on out-of-stock).
  - Cart with item/invoice discount, VAT, customer quick-pick, prescription attach, Split Payment modal, Hold/Resume drawer.
  - Thermal Receipt (58mm/80mm CSS print layout) + A4 Invoice print view.
  - Sales History list & Invoice Detail view.

### Definition of Done (Verify Before Commit)
- [ ] Selling `2 Strips + 3 Pieces` deducts `23` base units from earliest-expiring batch (FEFO).
- [ ] Expired batch is strictly blocked from sale.
- [ ] Split payment (e.g., ৳500 Cash + ৳300 bKash + ৳200 Due) saves properly and updates customer due by ৳200.
- [ ] Held bill does NOT deduct stock until resumed and completed.

---

## Milestone 6: Sales Return, Partial Restock & Medicine Exchange (BD Counter Flow)
**Status:** `[ ] Pending`  
**Tables:** `sale_returns`, `sale_return_items` (integrates `sales`, `sale_payments`, `medicine_batches`, `stock_movements`, `customer_ledger`, `audit_logs`)

### Scope
- **Backend:**
  - Fetch returnable items for an invoice (showing `sold_qty_base`, `already_returned_qty_base`, `remaining_returnable_qty_base`).
  - **Process Return Only (ACID Transaction):**
    - Validate return qty `<= remaining_returnable_qty_base` (or require manager approval + `audit_logs` entry if no-invoice return).
    - If `restock = true` and batch is unexpired: add `+qty_returned_base` back to the exact batch + insert `stock_movements` (`SALE_RETURN`).
    - Handle refund via `CASH`, `BKASH/NAGAD`, or `CUSTOMER_CREDIT` (credits `customer_ledger`).
    - Update original `sales.status` (`PARTIAL_RETURN` or `RETURNED`).
  - **Process Return + Medicine Exchange (Single ACID Transaction):**
    - Executes return + restock AND creates the new exchange `sales` invoice atomically.
    - Applies `EXCHANGE_CREDIT` in `sale_payments` linked to `sale_return_id`.
    - Handles all 3 cases: Customer pays extra (`new > return`), Pharmacy refunds difference (`new < return`, sets `cash_refunded`), or exact ৳0 swap.
- **Frontend:**
  - "Return / Exchange" workflow from Invoice Detail (or "No-Invoice Return" with Manager PIN/Approval modal).
  - Select returned qty (e.g., 5 out of 10 pcs), toggle `Restock?` checkbox (auto-disabled if expired), choose **Refund** vs **Exchange for Other Medicine**.
  - Exchange cart showing: Return Credit (`-৳100`), New Medicines (`+৳150`), Net Payable (`৳50`) or Cash Back (`৳30`).
  - Exchange/Return receipt print + Return History page.

### Definition of Done (Verify Before Commit)
- [ ] Returning `5` of `10` pcs with `restock = true` adds `+5` back to the exact original batch and marks original sale `PARTIAL_RETURN`.
- [ ] Attempting to return `6` more pcs on the same invoice is blocked (`5 + 6 > 10`).
- [ ] Exchange of ৳100 return for ৳150 new medicine records ৳100 `EXCHANGE_CREDIT` + ৳50 `CASH`, and shift `expected_cash` increases by **only ৳50**.
- [ ] Exchange of ৳100 return for ৳70 new medicine refunds ৳30 cash and decreases shift `expected_cash` by **৳30**.

---

## Milestone 7: Expiry Alerts, Stock Adjustments, Physical Audits & Expenses
**Status:** `[ ] Pending`  
**Tables:** `stock_adjustments`, `stock_audits`, `stock_audit_items`, `expense_categories`, `expenses`

### Scope
- **Backend:**
  - Automated/scheduled job (plus on-demand check) to mark batches where `expiry_date <= CURRENT_DATE` as `EXPIRED`.
  - Expiry Alert endpoint (grouped by Expired, ≤30 days, ≤60 days, ≤90 days).
  - **Stock Adjustments** (`DAMAGE`, `EXPIRED_WRITEOFF`, `LOST`): deduct batch stock, log `stock_movements`, record `loss_value` for P&L.
  - **Physical Stock Audit:** Start audit (full shop or by Rack), enter counted `physical_qty_base`, review variances, Approve Audit (generates `AUDIT_CORRECTION` stock movements + logs in `audit_logs`).
  - **Expenses:** Expense Categories CRUD + Expense CRUD (if `payment_method = CASH` and paid from drawer, links to open `shift_id` so shift closing matches).
- **Frontend:**
  - Expiry Management page (tabs: Expired / 30d / 60d / 90d + one-click "Write-Off Expired" or "Return to Supplier").
  - Stock Adjustments page.
  - Physical Stock Audit workflow (Start → Count → Variance Review → Approve).
  - Expenses page with category filter & monthly total.

### Definition of Done (Verify Before Commit)
- [ ] Writing off expired batch sets its `qty_available` to 0, logs `EXPIRY_WRITEOFF` movement, and records accurate `loss_value`.
- [ ] Approving a Physical Audit adjusts batch quantities to match physical count and creates `AUDIT_CORRECTION` movements.
- [ ] Cash expense paid from register reduces shift `expected_cash` accurately.

---

## Milestone 8: Dashboard, Reports & Export (PDF / Excel)
**Status:** `[ ] Pending`  
**Tables:** Read-only aggregations across all transactional tables

### Scope
- **Backend:**
  - **Dashboard API:** Today's sales, gross/net profit, cash vs digital split, invoice count, low-stock list, near-expiry/expired counts, 7/30-day sales trend chart data.
  - **Reports APIs (all date-range filterable):**
    1. Sales Report (by date, cashier, payment method, invoice list)
    2. Gross & Net Profit & Loss Report (exact formula from `SCHEMA.md` Section 8E)
    3. Inventory Valuation Report (total stock at purchase cost vs MRP)
    4. Top-Selling & Slow-Moving / Dead Stock Report (medicines with stock > 0 and 0 sales in last X days)
    5. Expiry & Wastage Loss Report
    6. Due Summary Reports (Customer Receivable + Supplier Payable)
    7. Payment Method Reconciliation Report (Cash, Card, bKash, Nagad, Bank inflows vs outflows)
  - Server-side or clean client-side **PDF & Excel (`.xlsx`/`.csv`) export** for every report.
- **Frontend:**
  - Executive Dashboard with KPI cards, trend charts, low-stock & expiry widgets, and quick-action buttons.
  - Dedicated Reports Hub with date pickers, filters, summary totals, and Export PDF / Export Excel buttons.

### Definition of Done (Verify Before Commit)
- [ ] Net P&L matches manual verification: `(Sales - Returns) - Net COGS - Expenses - Wastage Loss`.
- [ ] Changing a medicine's future purchase price does NOT alter past P&L numbers.
- [ ] Every report exports cleanly to both PDF and Excel.

---

## Milestone 9: Admin Audit Trail, Automated Backups & Final Hardening
**Status:** `[ ] Pending`  
**Tables:** `backup_logs`, `audit_logs` (UI), `user_login_logs` (UI)

### Scope
- **Backend:**
  - Audit Log viewer API (filter by user, action, entity type, date range, showing `old_values` vs `new_values` diff).
  - Login History viewer API.
  - **Backup & Restore:**
    - Manual "Backup Now" endpoint (runs DB dump, compresses, saves to configured local/cloud path, logs to `backup_logs`).
    - Scheduled daily cron backup respecting `shop_settings.auto_backup_enabled` & `auto_backup_time`.
    - Download backup & admin-only Restore workflow (with confirmation guard).
  - Final security & performance pass: rate limiting on login, input sanitization, verify all DB indexes from `SCHEMA.md`.
- **Frontend:**
  - Audit Logs page with expandable JSON diff viewer.
  - Login History page.
  - System Backup & Restore page (manual trigger, backup history list, download button).

### Definition of Done (Verify Before Commit)
- [ ] Voided bills, no-invoice returns, stock adjustments, and role changes all show clear before/after diffs in Audit Logs.
- [ ] Manual backup succeeds, creates a valid dump file, and logs size & status in `backup_logs`.
- [ ] Full end-to-end smoke test passes: Purchase → POS Sale → Partial Return & Exchange → Due Collection → Cash Shift Close → Net P&L Report.
# Pharmacy Management System — Complete Database Schema (`SCHEMA.md`)

> Single source of truth for database design. Follow every invariant, column, constraint, and transaction rule strictly.

---

## 0. Core System Invariants (NEVER VIOLATE)

1. **Smallest Base Unit Rule:** All stock quantities (`qty_available`, `qty_delta_base`, `qty_base`, `reorder_level_base`) are ALWAYS stored as **integers in the smallest sellable unit** (e.g., `1 Piece / Tablet / Bottle / Tube`). Never store fractional boxes or strips.
2. **Batch-Level Stock (FEFO):** Inventory lives in `medicine_batches`, never as a column on `medicines`. Available stock of a medicine = `SUM(qty_available)` where `status = 'ACTIVE'` and `expiry_date > CURRENT_DATE`. POS auto-selects earliest `expiry_date` first (FEFO) and **hard-blocks** selling expired/blocked batches.
3. **Immutable Stock Ledger:** Every single change to `medicine_batches.qty_available` MUST insert a matching row in `stock_movements` inside the **same DB transaction**.
4. **Historical P&L Accuracy:** `sale_items` snapshots `cost_price_base_snapshot` from the batch at sale time so future supplier price hikes never alter historical Profit & Loss reports.
5. **Hold Bills Don't Touch Stock/Cash:** Sales with `status = 'HOLD'` NEVER deduct stock, NEVER create payments, and NEVER affect customer due or cash shifts until resumed and marked `COMPLETED`.
6. **Return Limit Integrity:** For invoice-linked returns, `SUM(previously_returned_qty_base) + new_return_qty_base <= sale_items.qty_base`. Never restock expired or damaged items (`restock = false`).
7. **Money Precision:** All monetary columns use `DECIMAL(12, 2)`; per-base-unit cost/MRP uses `DECIMAL(12, 4)` to avoid unit-conversion rounding errors. Never use `FLOAT`.
8. **Soft Deletes:** Master tables (`users`, `medicines`, `suppliers`, `customers`) use `deleted_at` so historical invoices, ledgers, and audit logs never break.

---

## 1. Auth, RBAC, Login History & Settings

### `roles`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `name` | VARCHAR(50) | UNIQUE, NOT NULL (`admin`, `manager`, `pharmacist`, `cashier`) |
| `description` | VARCHAR(255) | NULL |
| `max_discount_percent` | DECIMAL(5,2) | NOT NULL, DEFAULT 0.00 |
| `created_at` | TIMESTAMP | NOT NULL |
| `updated_at` | TIMESTAMP | NOT NULL |

### `permissions`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `code` | VARCHAR(100) | UNIQUE, NOT NULL (e.g., `pos.create`, `pos.void`, `pos.return_no_invoice`, `purchase.create`, `stock.adjust`, `stock.audit_approve`, `report.profit`, `settings.manage`) |
| `module` | VARCHAR(50) | NOT NULL |
| `description` | VARCHAR(255) | NULL |

### `role_permissions`
| Column | Type | Constraints / Notes |
|---|---|---|
| `role_id` | FK → `roles.id` | PK |
| `permission_id` | FK → `permissions.id` | PK |

### `users`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `role_id` | FK → `roles.id` | NOT NULL |
| `full_name` | VARCHAR(120) | NOT NULL |
| `email` | VARCHAR(150) | UNIQUE, NOT NULL |
| `phone` | VARCHAR(30) | NOT NULL |
| `password_hash` | VARCHAR(255) | NOT NULL |
| `remember_token` | VARCHAR(100) | NULL ("Remember me" login) |
| `is_active` | BOOLEAN | NOT NULL, DEFAULT true |
| `last_login_at` | TIMESTAMP | NULL |
| `created_at` | TIMESTAMP | NOT NULL |
| `updated_at` | TIMESTAMP | NOT NULL |
| `deleted_at` | TIMESTAMP | NULL |

### `user_login_logs`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `user_id` | FK → `users.id` | NULL, INDEX (NULL = failed login with an unknown email) |
| `attempted_email` | VARCHAR(150) | NULL (email typed in a failed login) |
| `event_type` | ENUM | `LOGIN_SUCCESS`, `LOGIN_FAILED`, `LOGOUT` |
| `ip_address` | VARCHAR(64) | NULL |
| `user_agent` | TEXT | NULL |
| `created_at` | TIMESTAMP | NOT NULL, INDEX |

### `shop_settings` (Single-Row Configuration)
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | INT | PK (always `1`) |
| `pharmacy_name` | VARCHAR(150) | NOT NULL |
| `drug_license_no` | VARCHAR(100) | NOT NULL |
| `phone` | VARCHAR(30) | NOT NULL |
| `email` | VARCHAR(150) | NULL |
| `address` | TEXT | NOT NULL |
| `logo_url` | VARCHAR(500) | NULL |
| `currency_symbol` | VARCHAR(10) | NOT NULL, DEFAULT `'৳'` |
| `default_tax_percent` | DECIMAL(5,2) | NOT NULL, DEFAULT 0.00 |
| `invoice_prefix` | VARCHAR(20) | NOT NULL, DEFAULT `'INV-'` |
| `return_prefix` | VARCHAR(20) | NOT NULL, DEFAULT `'RET-'` |
| `po_prefix` | VARCHAR(20) | NOT NULL, DEFAULT `'PO-'` |
| `receipt_width_mm` | INT | NOT NULL, DEFAULT 80 (`58` or `80`) |
| `receipt_footer_note` | TEXT | NULL |
| `expiry_alert_days` | INT | NOT NULL, DEFAULT 60 |
| `allow_no_invoice_return` | BOOLEAN | NOT NULL, DEFAULT true (requires manager approval) |
| `auto_backup_enabled` | BOOLEAN | NOT NULL, DEFAULT true |
| `auto_backup_time` | VARCHAR(10) | DEFAULT `'02:00'` |
| `updated_at` | TIMESTAMP | NOT NULL |

---

## 2. Medicine Catalog, Packaging & Units

### `manufacturers`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `name` | VARCHAR(150) | UNIQUE, NOT NULL (e.g., Square, Incepta, Beximco) |
| `country` | VARCHAR(80) | NULL |
| `created_at` | TIMESTAMP | NOT NULL |

### `medicine_categories`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `name` | VARCHAR(100) | UNIQUE, NOT NULL (e.g., Antibiotic, Painkiller, Gastric) |
| `created_at` | TIMESTAMP | NOT NULL |

### `racks`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `code` | VARCHAR(40) | UNIQUE, NOT NULL (e.g., `A-01`, `FRIDGE-1`) |
| `description` | VARCHAR(255) | NULL |
| `created_at` | TIMESTAMP | NOT NULL |

### `medicines`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `brand_name` | VARCHAR(180) | NOT NULL, INDEX |
| `generic_name` | VARCHAR(255) | NOT NULL, INDEX (used for alternative medicine suggestions) |
| `strength` | VARCHAR(80) | NOT NULL (e.g., `500mg`, `100ml`, `500mg+65mg`) |
| `dosage_form` | ENUM | `TABLET`, `CAPSULE`, `SYRUP`, `INJECTION`, `CREAM`, `OINTMENT`, `DROPS`, `INHALER`, `SUPPOSITORY`, `POWDER`, `OTHER` |
| `barcode` | VARCHAR(100) | UNIQUE, NULL, INDEX |
| `manufacturer_id` | FK → `manufacturers.id` | NOT NULL |
| `category_id` | FK → `medicine_categories.id` | NOT NULL |
| `rack_id` | FK → `racks.id` | NULL |
| `base_unit_name` | VARCHAR(40) | NOT NULL (e.g., `Piece`, `Bottle`, `Tube`, `Vial`) |
| `reorder_level_base` | INT | NOT NULL, DEFAULT 20 (in base units) |
| `is_controlled_drug` | BOOLEAN | NOT NULL, DEFAULT false (prescription required at POS) |
| `default_tax_percent` | DECIMAL(5,2) | NULL (NULL = fallback to `shop_settings.default_tax_percent`) |
| `is_active` | BOOLEAN | NOT NULL, DEFAULT true |
| `created_at` | TIMESTAMP | NOT NULL |
| `updated_at` | TIMESTAMP | NOT NULL |
| `deleted_at` | TIMESTAMP | NULL |

### `medicine_units` (Box → Strip → Piece Conversion)
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `medicine_id` | FK → `medicines.id` | NOT NULL |
| `unit_name` | VARCHAR(40) | NOT NULL (e.g., `Piece`, `Strip`, `Box`) |
| `conversion_factor` | INT | NOT NULL, CHECK `> 0` (e.g., Piece=`1`, Strip=`10`, Box=`100`) |
| `is_base_unit` | BOOLEAN | NOT NULL, DEFAULT false (exactly 1 per medicine where `conversion_factor = 1`) |
| `is_default_sale_unit` | BOOLEAN | NOT NULL, DEFAULT false |
| `is_default_purchase_unit` | BOOLEAN | NOT NULL, DEFAULT false |
| **Constraint** | | `UNIQUE(medicine_id, unit_name)` |

---

## 3. Batches, Stock Ledger, Adjustments & Physical Audits

### `medicine_batches`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `medicine_id` | FK → `medicines.id` | NOT NULL |
| `batch_number` | VARCHAR(80) | NOT NULL |
| `mfg_date` | DATE | NULL |
| `expiry_date` | DATE | NOT NULL |
| `purchase_price_base` | DECIMAL(12,4) | NOT NULL (cost per 1 base unit) |
| `mrp_base` | DECIMAL(12,4) | NOT NULL (selling price per 1 base unit) |
| `qty_available` | INT | NOT NULL, CHECK `>= 0` (in base units) |
| `status` | ENUM | `ACTIVE`, `EXPIRED`, `BLOCKED`, `DEPLETED` |
| `created_at` | TIMESTAMP | NOT NULL |
| `updated_at` | TIMESTAMP | NOT NULL |
| **Constraints & Indexes** | | `UNIQUE(medicine_id, batch_number)`, `INDEX(medicine_id, status, expiry_date)` (FEFO), `INDEX(expiry_date)` |

### `stock_movements` (Append-Only Ledger)
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `medicine_id` | FK → `medicines.id` | NOT NULL, INDEX |
| `batch_id` | FK → `medicine_batches.id` | NOT NULL, INDEX |
| `movement_type` | ENUM | `PURCHASE`, `SALE`, `SALE_RETURN`, `PURCHASE_RETURN`, `ADJUSTMENT_IN`, `ADJUSTMENT_OUT`, `EXPIRY_WRITEOFF`, `AUDIT_CORRECTION` |
| `qty_delta_base` | INT | NOT NULL (`+` for stock-in, `-` for stock-out) |
| `qty_after_base` | INT | NOT NULL (batch balance immediately after movement) |
| `unit_cost_base` | DECIMAL(12,4) | NOT NULL |
| `reference_type` | VARCHAR(50) | NOT NULL (`purchase`, `sale`, `sale_return`, `purchase_return`, `stock_adjustment`, `stock_audit`) |
| `reference_id` | BIGINT / UUID | NOT NULL |
| `created_by` | FK → `users.id` | NOT NULL |
| `created_at` | TIMESTAMP | NOT NULL, INDEX |

### `stock_adjustments` (Damage / Lost / Expiry Write-Off)
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `medicine_id` | FK → `medicines.id` | NOT NULL |
| `batch_id` | FK → `medicine_batches.id` | NOT NULL |
| `reason_type` | ENUM | `DAMAGE`, `EXPIRED_WRITEOFF`, `LOST`, `OTHER` |
| `qty_delta_base` | INT | NOT NULL (typically negative for write-off) |
| `unit_cost_base` | DECIMAL(12,4) | NOT NULL (snapshot from batch) |
| `loss_value` | DECIMAL(12,2) | NOT NULL (`ABS(qty_delta_base) * unit_cost_base` when delta < 0) |
| `notes` | TEXT | NULL |
| `created_by` | FK → `users.id` | NOT NULL |
| `approved_by` | FK → `users.id` | NULL |
| `created_at` | TIMESTAMP | NOT NULL, INDEX |

### `stock_audits` (Physical Inventory Count Sessions)
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `audit_no` | VARCHAR(40) | UNIQUE, NOT NULL |
| `rack_id` | FK → `racks.id` | NULL (NULL = full pharmacy audit) |
| `status` | ENUM | `IN_PROGRESS`, `COMPLETED`, `CANCELLED` |
| `notes` | TEXT | NULL |
| `started_by` | FK → `users.id` | NOT NULL |
| `approved_by` | FK → `users.id` | NULL |
| `started_at` | TIMESTAMP | NOT NULL |
| `completed_at` | TIMESTAMP | NULL |

### `stock_audit_items`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `stock_audit_id` | FK → `stock_audits.id` | NOT NULL |
| `medicine_id` | FK → `medicines.id` | NOT NULL |
| `batch_id` | FK → `medicine_batches.id` | NOT NULL |
| `system_qty_base` | INT | NOT NULL (expected qty when audit started) |
| `physical_qty_base` | INT | NOT NULL (actual counted qty) |
| `variance_base` | INT | NOT NULL (`physical_qty_base - system_qty_base`) |
| `variance_value` | DECIMAL(12,2) | NOT NULL (`variance_base * purchase_price_base`) |
| `notes` | TEXT | NULL |

---

## 4. Suppliers, Purchase Orders, Purchases & Returns

### `suppliers`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `name` | VARCHAR(150) | NOT NULL, INDEX |
| `contact_person` | VARCHAR(120) | NULL |
| `phone` | VARCHAR(30) | NOT NULL |
| `email` | VARCHAR(150) | NULL |
| `address` | TEXT | NULL |
| `opening_balance` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `current_due` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `created_at` | TIMESTAMP | NOT NULL |
| `updated_at` | TIMESTAMP | NOT NULL |
| `deleted_at` | TIMESTAMP | NULL |

### `purchase_orders`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `po_number` | VARCHAR(40) | UNIQUE, NOT NULL |
| `supplier_id` | FK → `suppliers.id` | NOT NULL |
| `status` | ENUM | `DRAFT`, `SENT`, `PARTIAL`, `RECEIVED`, `CANCELLED` |
| `expected_date` | DATE | NULL |
| `notes` | TEXT | NULL |
| `created_by` | FK → `users.id` | NOT NULL |
| `created_at` | TIMESTAMP | NOT NULL |
| `updated_at` | TIMESTAMP | NOT NULL |

### `purchase_order_items`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `purchase_order_id` | FK → `purchase_orders.id` | NOT NULL |
| `medicine_id` | FK → `medicines.id` | NOT NULL |
| `unit_id` | FK → `medicine_units.id` | NOT NULL |
| `qty_ordered` | INT | NOT NULL, CHECK `> 0` |
| `qty_received` | INT | NOT NULL, DEFAULT 0 |
| `estimated_unit_price` | DECIMAL(12,2) | NULL |

### `purchases` (Stock-In Invoices)
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `invoice_no` | VARCHAR(60) | NOT NULL (supplier invoice number) |
| `supplier_id` | FK → `suppliers.id` | NOT NULL, INDEX |
| `purchase_order_id` | FK → `purchase_orders.id` | NULL |
| `purchase_date` | DATE | NOT NULL, INDEX |
| `subtotal` | DECIMAL(12,2) | NOT NULL |
| `discount_amount` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `tax_amount` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `grand_total` | DECIMAL(12,2) | NOT NULL |
| `paid_amount` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `due_amount` | DECIMAL(12,2) | NOT NULL (`grand_total - paid_amount`) |
| `status` | ENUM | `COMPLETED`, `CANCELLED` |
| `notes` | TEXT | NULL |
| `created_by` | FK → `users.id` | NOT NULL |
| `created_at` | TIMESTAMP | NOT NULL |
| **Constraint** | | `UNIQUE(supplier_id, invoice_no)` |

### `purchase_items`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `purchase_id` | FK → `purchases.id` | NOT NULL, INDEX |
| `medicine_id` | FK → `medicines.id` | NOT NULL |
| `batch_id` | FK → `medicine_batches.id` | NOT NULL |
| `unit_id` | FK → `medicine_units.id` | NOT NULL |
| `qty_in_unit` | INT | NOT NULL, CHECK `> 0` |
| `bonus_qty_base` | INT | NOT NULL, DEFAULT 0 (free/bonus pcs from supplier) |
| `total_qty_base` | INT | NOT NULL (`(qty_in_unit * conversion_factor) + bonus_qty_base`) |
| `purchase_price_per_unit` | DECIMAL(12,2) | NOT NULL |
| `mrp_per_unit` | DECIMAL(12,2) | NOT NULL |
| `discount_amount` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `tax_amount` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `line_total` | DECIMAL(12,2) | NOT NULL |

### `purchase_returns`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `return_no` | VARCHAR(40) | UNIQUE, NOT NULL |
| `purchase_id` | FK → `purchases.id` | NULL |
| `supplier_id` | FK → `suppliers.id` | NOT NULL, INDEX |
| `total_amount` | DECIMAL(12,2) | NOT NULL |
| `reason` | TEXT | NOT NULL |
| `created_by` | FK → `users.id` | NOT NULL |
| `created_at` | TIMESTAMP | NOT NULL |

### `purchase_return_items`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `purchase_return_id` | FK → `purchase_returns.id` | NOT NULL |
| `medicine_id` | FK → `medicines.id` | NOT NULL |
| `batch_id` | FK → `medicine_batches.id` | NOT NULL |
| `qty_base` | INT | NOT NULL, CHECK `> 0` |
| `unit_cost_base` | DECIMAL(12,4) | NOT NULL |
| `line_total` | DECIMAL(12,2) | NOT NULL |

### `supplier_ledger`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `supplier_id` | FK → `suppliers.id` | NOT NULL, INDEX |
| `entry_type` | ENUM | `OPENING`, `PURCHASE`, `PAYMENT`, `PURCHASE_RETURN`, `ADJUSTMENT` |
| `debit` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 (reduces payable: payment/return) |
| `credit` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 (increases payable: purchase) |
| `balance_after` | DECIMAL(12,2) | NOT NULL |
| `payment_method` | ENUM | `CASH`, `BANK`, `BKASH`, `NAGAD`, `CHEQUE`, NULL |
| `shift_id` | FK → `cash_register_shifts.id` | NULL (set if paid from cash drawer) |
| `transaction_ref` | VARCHAR(100) | NULL |
| `reference_id` | BIGINT / UUID | NULL |
| `notes` | TEXT | NULL |
| `created_by` | FK → `users.id` | NOT NULL |
| `created_at` | TIMESTAMP | NOT NULL, INDEX |

---

## 5. Customers, Prescriptions & Due Ledger

### `customers`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `full_name` | VARCHAR(120) | NOT NULL |
| `phone` | VARCHAR(30) | UNIQUE, NOT NULL, INDEX |
| `address` | TEXT | NULL |
| `notes` | TEXT | NULL (chronic illness / allergies) |
| `current_due` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `created_at` | TIMESTAMP | NOT NULL |
| `updated_at` | TIMESTAMP | NOT NULL |
| `deleted_at` | TIMESTAMP | NULL |

### `prescriptions`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `customer_id` | FK → `customers.id` | NULL |
| `doctor_name` | VARCHAR(120) | NULL |
| `hospital_name` | VARCHAR(150) | NULL |
| `prescription_date` | DATE | NULL |
| `file_url` | VARCHAR(500) | NOT NULL (image/PDF path) |
| `notes` | TEXT | NULL |
| `uploaded_by` | FK → `users.id` | NOT NULL |
| `created_at` | TIMESTAMP | NOT NULL |

### `customer_ledger` (Due / Baki & Credit History)
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `customer_id` | FK → `customers.id` | NOT NULL, INDEX |
| `entry_type` | ENUM | `SALE_DUE`, `PAYMENT_RECEIVED`, `SALE_RETURN_CREDIT`, `ADJUSTMENT` |
| `debit` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 (increases customer due) |
| `credit` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 (reduces customer due / payment) |
| `balance_after` | DECIMAL(12,2) | NOT NULL |
| `payment_method` | ENUM | `CASH`, `CARD`, `BKASH`, `NAGAD`, `BANK`, NULL |
| `shift_id` | FK → `cash_register_shifts.id` | NULL (required if collected in cash) |
| `transaction_ref` | VARCHAR(100) | NULL |
| `reference_id` | BIGINT / UUID | NULL |
| `notes` | TEXT | NULL |
| `created_by` | FK → `users.id` | NOT NULL |
| `created_at` | TIMESTAMP | NOT NULL, INDEX |

---

## 6. POS, Sales, Payments, Returns & Medicine Exchange

### `sales`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `invoice_no` | VARCHAR(40) | UNIQUE, NOT NULL, INDEX |
| `customer_id` | FK → `customers.id` | NULL (NULL = walk-in customer) |
| `prescription_id` | FK → `prescriptions.id` | NULL (required if any item has `is_controlled_drug = true`) |
| `shift_id` | FK → `cash_register_shifts.id` | NOT NULL, INDEX |
| `cashier_id` | FK → `users.id` | NOT NULL, INDEX |
| `status` | ENUM | `HOLD`, `COMPLETED`, `PARTIAL_RETURN`, `RETURNED`, `VOID` |
| `subtotal` | DECIMAL(12,2) | NOT NULL |
| `item_discount_total` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `invoice_discount` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `tax_total` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `grand_total` | DECIMAL(12,2) | NOT NULL |
| `paid_amount` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 (includes `EXCHANGE_CREDIT` + cash/digital) |
| `due_amount` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 (`grand_total - paid_amount`; requires `customer_id IS NOT NULL` if > 0) |
| `change_amount` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `notes` | TEXT | NULL |
| `sold_at` | TIMESTAMP | NOT NULL, INDEX |
| `created_at` | TIMESTAMP | NOT NULL |
| `updated_at` | TIMESTAMP | NOT NULL |

### `sale_items`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `sale_id` | FK → `sales.id` | NOT NULL, INDEX |
| `medicine_id` | FK → `medicines.id` | NOT NULL, INDEX |
| `batch_id` | FK → `medicine_batches.id` | NOT NULL |
| `unit_id` | FK → `medicine_units.id` | NOT NULL |
| `qty_in_unit` | INT | NOT NULL, CHECK `> 0` |
| `qty_base` | INT | NOT NULL (`qty_in_unit * conversion_factor`) |
| `unit_price` | DECIMAL(12,2) | NOT NULL |
| `cost_price_base_snapshot` | DECIMAL(12,4) | NOT NULL (copied from `medicine_batches.purchase_price_base`) |
| `discount_amount` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `tax_amount` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 |
| `line_total` | DECIMAL(12,2) | NOT NULL |

### `sale_returns` (Supports Partial Return, Restock, Exchange & No-Invoice Return)
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `return_no` | VARCHAR(40) | UNIQUE, NOT NULL |
| `sale_id` | FK → `sales.id` | NULL (NULL only for manager-approved no-invoice returns) |
| `exchange_sale_id` | FK → `sales.id` | NULL (links to the new invoice when customer exchanges for other medicine) |
| `customer_id` | FK → `customers.id` | NULL |
| `shift_id` | FK → `cash_register_shifts.id` | NOT NULL |
| `refund_method` | ENUM | `CASH`, `BKASH`, `NAGAD`, `CUSTOMER_CREDIT`, `EXCHANGE`, `EXCHANGE_WITH_CASH_BACK` |
| `total_return_value` | DECIMAL(12,2) | NOT NULL (total value of returned items) |
| `exchange_applied_amount` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 (portion applied to new exchange invoice) |
| `cash_refunded` | DECIMAL(12,2) | NOT NULL, DEFAULT 0.00 (actual cash/digital refunded to customer) |
| `reason` | TEXT | NULL |
| `approved_by` | FK → `users.id` | NULL (required if `sale_id IS NULL`) |
| `created_by` | FK → `users.id` | NOT NULL |
| `created_at` | TIMESTAMP | NOT NULL, INDEX |

### `sale_return_items`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `sale_return_id` | FK → `sale_returns.id` | NOT NULL, INDEX |
| `sale_item_id` | FK → `sale_items.id` | NULL (NULL only for no-invoice returns) |
| `medicine_id` | FK → `medicines.id` | NOT NULL |
| `batch_id` | FK → `medicine_batches.id` | NOT NULL |
| `qty_returned_base` | INT | NOT NULL, CHECK `> 0` (e.g., `5` pcs out of `10` pcs) |
| `unit_refund_price_base` | DECIMAL(12,4) | NOT NULL |
| `cost_price_base_snapshot` | DECIMAL(12,4) | NOT NULL (reverses COGS accurately in P&L) |
| `refund_amount` | DECIMAL(12,2) | NOT NULL |
| `restock` | BOOLEAN | NOT NULL, DEFAULT true (`false` if torn/damaged/expired) |

### `sale_payments` (Supports Split Payments + Exchange Credit)
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `sale_id` | FK → `sales.id` | NOT NULL, INDEX |
| `payment_method` | ENUM | `CASH`, `CARD`, `BKASH`, `NAGAD`, `BANK`, `EXCHANGE_CREDIT` |
| `sale_return_id` | FK → `sale_returns.id` | NULL (NOT NULL when `payment_method = 'EXCHANGE_CREDIT'`) |
| `amount` | DECIMAL(12,2) | NOT NULL, CHECK `> 0` |
| `transaction_ref` | VARCHAR(100) | NULL (bKash/Nagad/Card TrxID) |
| `paid_at` | TIMESTAMP | NOT NULL, INDEX |

---

## 7. Cash Register Shifts, Expenses, Audit & Backups

### `cash_register_shifts`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `opened_by` | FK → `users.id` | NOT NULL |
| `closed_by` | FK → `users.id` | NULL |
| `opened_at` | TIMESTAMP | NOT NULL, INDEX |
| `closed_at` | TIMESTAMP | NULL |
| `opening_cash` | DECIMAL(12,2) | NOT NULL |
| `expected_cash` | DECIMAL(12,2) | NULL (computed on close) |
| `actual_cash` | DECIMAL(12,2) | NULL (counted by cashier on close) |
| `variance` | DECIMAL(12,2) | NULL (`actual_cash - expected_cash`) |
| `status` | ENUM | `OPEN`, `CLOSED` |
| `notes` | TEXT | NULL |

### `expense_categories`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `name` | VARCHAR(80) | UNIQUE, NOT NULL (Rent, Electricity, Salary, Transport, Misc) |

### `expenses`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `category_id` | FK → `expense_categories.id` | NOT NULL |
| `shift_id` | FK → `cash_register_shifts.id` | NULL (set if paid from cash drawer) |
| `amount` | DECIMAL(12,2) | NOT NULL, CHECK `> 0` |
| `payment_method` | ENUM | `CASH`, `BANK`, `BKASH`, `NAGAD` |
| `expense_date` | DATE | NOT NULL, INDEX |
| `description` | TEXT | NOT NULL |
| `receipt_url` | VARCHAR(500) | NULL |
| `created_by` | FK → `users.id` | NOT NULL |
| `created_at` | TIMESTAMP | NOT NULL |

### `audit_logs`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `user_id` | FK → `users.id` | NOT NULL, INDEX |
| `action` | VARCHAR(80) | NOT NULL (e.g., `SALE_VOIDED`, `RETURN_NO_INVOICE`, `PRICE_CHANGED`, `STOCK_ADJUSTED`, `AUDIT_APPROVED`, `ROLE_UPDATED`) |
| `entity_type` | VARCHAR(60) | NOT NULL |
| `entity_id` | BIGINT / UUID | NOT NULL |
| `old_values` | JSONB | NULL |
| `new_values` | JSONB | NULL |
| `ip_address` | VARCHAR(64) | NULL |
| `created_at` | TIMESTAMP | NOT NULL, INDEX |

### `backup_logs`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | BIGINT / UUID | PK |
| `file_name` | VARCHAR(255) | NOT NULL |
| `storage_path` | VARCHAR(500) | NOT NULL |
| `size_bytes` | BIGINT | NOT NULL |
| `backup_type` | ENUM | `AUTO`, `MANUAL` |
| `status` | ENUM | `SUCCESS`, `FAILED` |
| `error_message` | TEXT | NULL |
| `created_by` | FK → `users.id` | NULL (NULL for scheduled auto-backup) |
| `created_at` | TIMESTAMP | NOT NULL, INDEX |

---

## 8. Critical ACID Transaction Recipes (Reference for Implementation)

### A. Purchase Stock-In
1. Insert `purchases` + `purchase_items`.
2. Upsert `medicine_batches` (`+total_qty_base`, set `status = 'ACTIVE'`).
3. Insert `stock_movements` (`PURCHASE`, `+total_qty_base`).
4. Insert `supplier_ledger` (`PURCHASE` credit `grand_total`; if `paid_amount > 0`, also insert `PAYMENT` debit `paid_amount`) & update `suppliers.current_due`.
5. If linked to a PO, update `purchase_order_items.qty_received` & `purchase_orders.status`.

### B. POS Sale (`COMPLETED`)
1. Verify open `cash_register_shifts` exists; verify prescription if any item is `is_controlled_drug`; verify discount `<= role.max_discount_percent`.
2. Lock selected `medicine_batches` rows (`SELECT ... FOR UPDATE`), confirm `expiry_date > CURRENT_DATE` and `qty_available >= qty_base`.
3. Insert `sales`, `sale_items` (with `cost_price_base_snapshot`), and `sale_payments`.
4. Deduct `medicine_batches.qty_available -= qty_base` (set `DEPLETED` if 0) and insert `stock_movements` (`SALE`, `-qty_base`).
5. If `due_amount > 0`, require `customer_id`, insert `customer_ledger` (`SALE_DUE`), and update `customers.current_due`.

### C. Partial Return + Restock + Medicine Exchange (Single Atomic Transaction)
1. Validate return limit (`returned_so_far + qty_returned_base <= sold_qty_base`) or verify manager approval if `sale_id IS NULL`.
2. Insert `sale_returns` + `sale_return_items`.
3. For each returned item where `restock = true` (must be unexpired): `medicine_batches.qty_available += qty_returned_base` (reactivate if `DEPLETED`) + insert `stock_movements` (`SALE_RETURN`, `+qty_returned_base`).
4. Update original `sales.status` (`PARTIAL_RETURN` or `RETURNED`).
5. **If Exchange:** Create the new `sales` + `sale_items` (deducting new batches via FEFO), insert `sale_payments` with `payment_method = 'EXCHANGE_CREDIT'` (`amount = MIN(total_return_value, new_sale.grand_total)`, `sale_return_id = return.id`), plus any extra `CASH/BKASH/CARD` payment if `new_sale.grand_total > total_return_value`, OR record `cash_refunded = total_return_value - new_sale.grand_total` if returning change. Link `sale_returns.exchange_sale_id = new_sale.id`.

### D. Cash Register Shift Close Formula
```text
expected_cash =
    opening_cash
  + SUM(sale_payments.amount WHERE shift_id = X AND payment_method = 'CASH')
  + SUM(customer_ledger.credit WHERE shift_id = X AND entry_type = 'PAYMENT_RECEIVED' AND payment_method = 'CASH')
  - SUM(sale_returns.cash_refunded WHERE shift_id = X AND refund_method IN ('CASH', 'EXCHANGE_WITH_CASH_BACK'))
  - SUM(expenses.amount WHERE shift_id = X AND payment_method = 'CASH')
  - SUM(supplier_ledger.debit WHERE shift_id = X AND entry_type = 'PAYMENT' AND payment_method = 'CASH')
```

### E. Net Profit & Loss Formula (Date Range)
```text
Net Sales     = SUM(sales.grand_total [COMPLETED/PARTIAL_RETURN/RETURNED]) - SUM(sale_returns.total_return_value)
Net COGS      = SUM(sale_items.qty_base * sale_items.cost_price_base_snapshot) - SUM(sale_return_items.qty_returned_base * sale_return_items.cost_price_base_snapshot [WHERE restock = true])
Gross Profit  = Net Sales - Net COGS
Net Profit    = Gross Profit - SUM(expenses.amount) - SUM(stock_adjustments.loss_value)
```
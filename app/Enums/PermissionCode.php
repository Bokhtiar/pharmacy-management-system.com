<?php

namespace App\Enums;

enum PermissionCode: string
{
    case CatalogManage = 'catalog.manage';
    case PosCreate = 'pos.create';
    case PosVoid = 'pos.void';
    case PosReturnNoInvoice = 'pos.return_no_invoice';
    case PurchaseCreate = 'purchase.create';
    case StockAdjust = 'stock.adjust';
    case StockAuditApprove = 'stock.audit_approve';
    case ExpenseManage = 'expense.manage';
    case ReportView = 'report.view';
    case ReportProfit = 'report.profit';
    case SettingsManage = 'settings.manage';
    case AuditView = 'audit.view';
    case BackupManage = 'backup.manage';
    case UserManage = 'user.manage';
    case RoleManage = 'role.manage';

    public function module(): string
    {
        return explode('.', $this->value)[0];
    }

    public function description(): string
    {
        return match ($this) {
            self::CatalogManage => 'Manage medicines, manufacturers, categories and racks',
            self::PosCreate => 'Create sales at the POS',
            self::PosVoid => 'Void completed sales',
            self::PosReturnNoInvoice => 'Accept returns without an invoice',
            self::PurchaseCreate => 'Record purchases (stock-in)',
            self::StockAdjust => 'Adjust stock for damage, loss or expiry',
            self::StockAuditApprove => 'Approve physical stock audits',
            self::ExpenseManage => 'Record expenses',
            self::ReportView => 'View reports and all cash shifts',
            self::ReportProfit => 'View profit reports',
            self::SettingsManage => 'Change shop settings',
            self::AuditView => 'View audit logs and login history',
            self::BackupManage => 'Create and download backups',
            self::UserManage => 'Manage staff accounts',
            self::RoleManage => 'Manage role permissions and discount limits',
        };
    }

    /**
     * The sidebar group this permission belongs to.
     */
    public function group(): string
    {
        return match ($this) {
            self::PosCreate, self::PosVoid, self::PosReturnNoInvoice => 'Counter',
            self::CatalogManage, self::StockAdjust, self::StockAuditApprove => 'Inventory',
            self::PurchaseCreate => 'Purchasing',
            default => 'Office',
        };
    }

    /**
     * The sidebar menus this permission opens, with their icons. RoleManagementTest
     * compares this with the real sidebar.
     *
     * @return array<string, string>
     */
    public function menus(): array
    {
        return match ($this) {
            self::PosCreate => ['POS' => 'pos', 'Sales' => 'sales', 'Returns' => 'returns', 'Customers' => 'customers', 'Cash shifts' => 'shifts'],
            self::PosVoid, self::PosReturnNoInvoice => [],
            self::CatalogManage => ['Medicines' => 'medicines', 'System settings' => 'settings'],
            self::StockAdjust => ['Stock' => 'stock', 'Expiry' => 'expiry', 'Adjustments' => 'adjustments', 'Stock audits' => 'audits'],
            self::StockAuditApprove => ['Stock audits' => 'audits'],
            self::PurchaseCreate => ['Stock' => 'stock', 'Purchases' => 'purchases', 'Purchase orders' => 'orders', 'Purchase returns' => 'purchase-returns', 'Suppliers' => 'suppliers'],
            self::ExpenseManage => ['Expenses' => 'expenses', 'System settings' => 'settings'],
            self::ReportView => ['Sales' => 'sales', 'Cash shifts' => 'shifts', 'Reports' => 'reports'],
            self::ReportProfit => ['Reports' => 'reports'],
            self::SettingsManage => ['System settings' => 'settings'],
            self::AuditView => ['Audit logs' => 'audit', 'Login history' => 'history'],
            self::BackupManage => ['Backups' => 'backups'],
            self::UserManage => ['Staff' => 'staff'],
            self::RoleManage => ['Roles' => 'roles'],
        };
    }
}

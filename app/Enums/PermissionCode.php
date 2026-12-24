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
}

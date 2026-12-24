<aside class="sidebar" id="sidebar">
    <div class="sidebar-top">
        <div class="sidebar-brand">
            <span class="sidebar-mark" aria-hidden="true">Rx</span>
            <div>
                <strong>Pharmacy</strong>
                <span>Workspace</span>
            </div>
        </div>
        <button class="sidebar-close" type="button" data-close-sidebar>Close</button>
    </div>

    <nav aria-label="Main">
        <div class="nav-group">
            <p class="nav-label">Counter</p>
            <x-nav-link route="home" icon="dashboard">Dashboard</x-nav-link>
            @can('pos.create')
                <x-nav-link route="pos" icon="pos">POS</x-nav-link>
            @endcan
            @canany(['pos.create', 'report.view'])
                <x-nav-link route="sales.index" active="sales.*" icon="sales">Sales</x-nav-link>
            @endcanany
            @can('pos.create')
                <x-nav-link route="returns.index" active="returns.*" icon="returns">Returns</x-nav-link>
                <x-nav-link route="customers.index" active="customers.*" icon="customers">Customers</x-nav-link>
            @endcan
            @canany(['pos.create', 'report.view'])
                <x-nav-link route="shifts.index" active="shifts.*" icon="shifts">Cash shifts</x-nav-link>
            @endcanany
        </div>

        @canany(['catalog.manage', 'purchase.create', 'stock.adjust', 'stock.audit_approve'])
            <div class="nav-group">
                <p class="nav-label">Inventory</p>
                @can('catalog.manage')
                    <x-nav-link route="medicines.index" active="medicines.*" icon="medicines">Medicines</x-nav-link>
                @endcan
                @canany(['purchase.create', 'stock.adjust'])
                    <x-nav-link route="stock.index" :active="['stock.*', 'batches.*']" icon="stock">Stock</x-nav-link>
                @endcanany
                @can('stock.adjust')
                    <x-nav-link route="expiry.index" active="expiry.*" icon="expiry">Expiry</x-nav-link>
                    <x-nav-link route="adjustments.index" active="adjustments.*" icon="adjustments">Adjustments</x-nav-link>
                @endcan
                @canany(['stock.adjust', 'stock.audit_approve'])
                    <x-nav-link route="stock-audits.index" active="stock-audits.*" icon="audits">Stock audits</x-nav-link>
                @endcanany
            </div>
        @endcanany

        @can('purchase.create')
            <div class="nav-group">
                <p class="nav-label">Purchasing</p>
                <x-nav-link route="purchases.index" active="purchases.*" icon="purchases">Purchases</x-nav-link>
                <x-nav-link route="purchase-orders.index" active="purchase-orders.*" icon="orders">Purchase orders</x-nav-link>
                <x-nav-link route="purchase-returns.index" active="purchase-returns.*" icon="purchase-returns">Purchase returns</x-nav-link>
                <x-nav-link route="suppliers.index" active="suppliers.*" icon="suppliers">Suppliers</x-nav-link>
            </div>
        @endcan

        @canany(['catalog.manage', 'expense.manage', 'report.view', 'report.profit', 'user.manage', 'role.manage', 'settings.manage', 'audit.view', 'backup.manage'])
            <div class="nav-group">
                <p class="nav-label">Office</p>
                @can('expense.manage')
                    <x-nav-link route="expenses.index" active="expenses.*" icon="expenses">Expenses</x-nav-link>
                @endcan
                @canany(['report.view', 'report.profit'])
                    <x-nav-link route="reports.index" active="reports.*" icon="reports">Reports</x-nav-link>
                @endcanany
                @can('user.manage')
                    <x-nav-link route="staff.index" active="staff.*" icon="staff">Staff</x-nav-link>
                @endcan
                @can('role.manage')
                    <x-nav-link route="roles.edit" active="roles.*" icon="roles">Roles</x-nav-link>
                @endcan
                @can('catalog.manage')
                    <x-nav-link route="masters.index" :params="['type' => 'manufacturers']" :active="['masters.*', 'settings.*']" icon="settings">System settings</x-nav-link>
                @elsecan('settings.manage')
                    <x-nav-link route="settings.edit" :active="['masters.*', 'settings.*']" icon="settings">System settings</x-nav-link>
                @elsecan('expense.manage')
                    <x-nav-link route="masters.index" :params="['type' => 'expense-categories']" active="masters.*" icon="settings">System settings</x-nav-link>
                @endcan
                @can('audit.view')
                    <x-nav-link route="audit-logs.index" icon="audit">Audit logs</x-nav-link>
                    <x-nav-link route="login-history.index" icon="history">Login history</x-nav-link>
                @endcan
                @can('backup.manage')
                    <x-nav-link route="backups.index" icon="backups">Backups</x-nav-link>
                @endcan
            </div>
        @endcanany
    </nav>
</aside>

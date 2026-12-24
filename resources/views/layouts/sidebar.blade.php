<aside class="sidebar">
    <p class="brand">{{ config('app.name') }}</p>

    <nav aria-label="Main">
        <x-nav-link route="home">Dashboard</x-nav-link>
        @can('pos.create')
            <x-nav-link route="pos">POS</x-nav-link>
        @endcan
        @canany(['pos.create', 'report.view'])
            <x-nav-link route="sales.index" active="sales.*">Sales</x-nav-link>
        @endcanany
        @can('pos.create')
            <x-nav-link route="returns.index" active="returns.*">Returns</x-nav-link>
            <x-nav-link route="customers.index" active="customers.*">Customers</x-nav-link>
        @endcan
        @canany(['pos.create', 'report.view'])
            <x-nav-link route="shifts.index" active="shifts.*">Cash shifts</x-nav-link>
        @endcanany
        @can('catalog.manage')
            <x-nav-link route="medicines.index" active="medicines.*">Medicines</x-nav-link>
            <x-nav-link route="masters.index" :params="['type' => 'manufacturers']" active="masters.*">Catalog setup</x-nav-link>
        @endcan
        @canany(['purchase.create', 'stock.adjust'])
            <x-nav-link route="batches.index" active="batches.*">Stock</x-nav-link>
        @endcanany
        @can('stock.adjust')
            <x-nav-link route="expiry.index" active="expiry.*">Expiry</x-nav-link>
            <x-nav-link route="adjustments.index" active="adjustments.*">Adjustments</x-nav-link>
        @endcan
        @canany(['stock.adjust', 'stock.audit_approve'])
            <x-nav-link route="stock-audits.index" active="stock-audits.*">Stock audits</x-nav-link>
        @endcanany
        @can('expense.manage')
            <x-nav-link route="expenses.index" active="expenses.*">Expenses</x-nav-link>
        @endcan
        @can('purchase.create')
            <x-nav-link route="purchases.index" active="purchases.*">Purchases</x-nav-link>
            <x-nav-link route="purchase-orders.index" active="purchase-orders.*">Purchase orders</x-nav-link>
            <x-nav-link route="purchase-returns.index" active="purchase-returns.*">Purchase returns</x-nav-link>
            <x-nav-link route="suppliers.index" active="suppliers.*">Suppliers</x-nav-link>
        @endcan
        @canany(['report.view', 'report.profit'])
            <x-nav-link route="reports.index" active="reports.*">Reports</x-nav-link>
        @endcanany
        @can('user.manage')
            <x-nav-link route="staff.index" active="staff.*">Staff</x-nav-link>
        @endcan
        @can('role.manage')
            <x-nav-link route="roles.edit" active="roles.*">Roles</x-nav-link>
        @endcan
        @can('settings.manage')
            <x-nav-link route="settings.edit" active="settings.*">Shop settings</x-nav-link>
        @endcan
        @can('audit.view')
            <x-nav-link route="audit-logs.index">Audit logs</x-nav-link>
            <x-nav-link route="login-history.index">Login history</x-nav-link>
        @endcan
        @can('backup.manage')
            <x-nav-link route="backups.index">Backups</x-nav-link>
        @endcan
    </nav>

    <div class="sidebar-user">
        <strong>{{ auth()->user()->full_name }}</strong>
        <span class="muted">{{ ucfirst(auth()->user()->role->name) }}</span>
        <x-nav-link route="password.edit">Change password</x-nav-link>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="button button-secondary">Log out</button>
        </form>
    </div>
</aside>

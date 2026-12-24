<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Permission catalog
    |--------------------------------------------------------------------------
    | Format: module.action, following the Lamaa RBAC convention described in
    | the system manual. Every resource gets view/create/update/delete plus
    | any special actions (post, approve, cancel, print ...).
    */
    'permissions' => [
        'dashboard.view',
        'dashboard.view_financials',
        'pos.operate',

        'invoices.view', 'invoices.create', 'invoices.update', 'invoices.delete',
        'invoices.cancel', 'invoices.print', 'invoices.refund',

        'customers.view', 'customers.create', 'customers.update', 'customers.delete',
        'vehicles.view', 'vehicles.create', 'vehicles.update', 'vehicles.delete',

        'services.view', 'services.create', 'services.update', 'services.delete',
        'bundles.view', 'bundles.create', 'bundles.update', 'bundles.delete',

        'inventory.view', 'inventory.create', 'inventory.update', 'inventory.delete',
        'inventory.post', 'inventory.issue',
        'purchases.view', 'purchases.create', 'purchases.update', 'purchases.delete', 'purchases.post',
        'transfers.view', 'transfers.create', 'transfers.update', 'transfers.delete', 'transfers.receive',

        'expenses.view', 'expenses.create', 'expenses.update', 'expenses.delete',
        'incomes.view', 'incomes.create', 'incomes.update', 'incomes.delete',
        'shifts.view', 'shifts.open', 'shifts.close',

        'employees.view', 'employees.create', 'employees.update', 'employees.delete',
        'payroll.view', 'payroll.create', 'payroll.update', 'payroll.delete', 'payroll.approve',
        'advances.view', 'advances.create', 'advances.delete',
        'commissions.view', 'commissions.approve',

        'subscriptions.view', 'subscriptions.create', 'subscriptions.update', 'subscriptions.delete',
        'bookings.view', 'bookings.create', 'bookings.update', 'bookings.delete',
        'discounts.view', 'discounts.create', 'discounts.update', 'discounts.delete',

        'reports.view',
        'accounting.view', 'accounting.close', 'accounting.reopen',
        'users.view', 'users.create', 'users.update', 'users.delete', 'users.set_discount_limit',
        'branches.view', 'branches.create', 'branches.update', 'branches.delete',
        'settings.view', 'settings.update',
        'audit.view',
        'support.view', 'support.create',
    ],

    /*
    |--------------------------------------------------------------------------
    | Preset roles
    |--------------------------------------------------------------------------
    | '*' means every permission. These roles are created per company.
    */
    'roles' => [
        'owner' => ['*'],
        'branch_manager' => [
            'dashboard.view',
            'pos.operate',
            'invoices.view', 'invoices.create', 'invoices.update', 'invoices.cancel', 'invoices.print',
            'customers.view', 'customers.create', 'customers.update',
            'vehicles.view', 'vehicles.create', 'vehicles.update',
            'services.view', 'bundles.view',
            'inventory.view', 'inventory.post', 'inventory.issue',
            'purchases.view', 'transfers.view', 'transfers.create', 'transfers.receive',
            'expenses.view', 'expenses.create',
            'shifts.view', 'shifts.open', 'shifts.close',
            'employees.view', 'commissions.view', 'commissions.approve',
            'subscriptions.view', 'subscriptions.create', 'subscriptions.update',
            'bookings.view', 'bookings.create', 'bookings.update',
            'discounts.view', 'discounts.create',
            'reports.view',
        ],
        'cashier' => [
            'dashboard.view',
            'pos.operate',
            'invoices.view', 'invoices.create', 'invoices.print',
            'customers.view', 'customers.create', 'customers.update',
            'vehicles.view', 'vehicles.create', 'vehicles.update',
            'subscriptions.view',
            'bookings.view', 'bookings.create',
            'shifts.open', 'shifts.close',
        ],
        'accountant' => [
            'dashboard.view', 'dashboard.view_financials',
            'invoices.view', 'invoices.print',
            'customers.view',
            'expenses.view', 'expenses.create', 'expenses.update', 'expenses.delete',
            'incomes.view', 'incomes.create', 'incomes.update', 'incomes.delete',
            'purchases.view',
            'payroll.view', 'payroll.approve',
            'commissions.view',
            'subscriptions.view',
            'reports.view',
            'accounting.view', 'accounting.close',
        ],
        'storekeeper' => [
            'dashboard.view',
            'inventory.view', 'inventory.create', 'inventory.update', 'inventory.delete',
            'inventory.post', 'inventory.issue',
            'purchases.view', 'purchases.create', 'purchases.update', 'purchases.delete', 'purchases.post',
            'transfers.view', 'transfers.create', 'transfers.update', 'transfers.delete', 'transfers.receive',
            'employees.view',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Demo accounts (shown as a hint on the login screen)
    |--------------------------------------------------------------------------
    */
    'demo_accounts' => [
        'alwaha' => [
            'password' => 'password',
            'accounts' => [
                'owner@alwaha.sa' => 'مالك',
                'cashier@alwaha.sa' => 'كاشير',
                'accountant@alwaha.sa' => 'محاسب',
            ],
        ],
        'bareeq' => [
            'password' => 'password',
            'accounts' => [
                'owner@bareeq.sa' => 'مالك',
                'cashier@bareeq.sa' => 'كاشير',
            ],
        ],
        'sahel' => [
            'password' => 'password',
            'accounts' => [
                'owner@sahel.sa' => 'مالك',
                'cashier@sahel.sa' => 'كاشير',
            ],
        ],
        'autolux' => [
            'password' => 'password',
            'accounts' => [
                'owner@autolux.sa' => 'مالك',
                'cashier@autolux.sa' => 'كاشير',
            ],
        ],
    ],

    'loyalty' => [
        'points_per_currency' => 0.1, // 1 point per 10 SAR
        'currency_per_point' => 0.1,
    ],
];

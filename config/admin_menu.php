<?php

return [
    'standalone' => [
        'dashboard',
    ],

    'groups' => [
        'orders' => [
            'label' => 'Order Management',
            'icon' => 'fas fa-shopping-cart',
            'items' => [
                'orders_create',
                'orders_list',
                'wishlists',
            ],
        ],
        'account' => [
            'label' => 'Account',
            'icon' => 'fas fa-calculator',
            'items' => [
                'bank_payments',
                'bank_inter_transfers',
                'account_heads_list',
                'account_types_list',
                'account_expenses',
            ],
        ],
        'payment' => [
            'label' => 'Payment Settings',
            'icon' => 'fas fa-credit-card',
            'items' => [
                'payment_banks',
                'customer_ledgers',
                'transactions',
            ],
        ],
        'customers' => [
            'label' => 'Customers',
            'icon' => 'fas fa-users',
            'items' => [
                'customers',
            ],
        ],
        'product_content' => [
            'label' => 'Ecommerce',
            'icon' => 'fas fa-box-open',
            'items' => [
                'products',
                'products_custom',
                'products_bulk',
                'products_bulk_l2d',
                'products_bulk_ka2d',
                'products_bulk_manual',
                'categories',
                'shipping_charges',
                'api_brands',
                'api_content',
                'api_processed',
            ],
        ],
        'marketing' => [
            'label' => 'Marketing',
            'icon' => 'fas fa-bullhorn',
            'items' => [
                'shop_page',
                'shop_page_products',
                'shop_page_brands',
                'coupons',
            ],
        ],
        'finance' => [
            'label' => 'Reports',
            'icon' => 'fas fa-chart-line',
            'items' => [
                'reports_overview',
                'reports_profit',
                'reports_sales',
                'reports_ledger',
                'reports_balance_sheet',
                'reports_bank_balance',
            ],
        ],
        'api' => [
            'label' => 'API Settings',
            'icon' => 'fas fa-plug',
            'items' => [
                'order_api_settings',
                'api_settings',
                'ssl_settings',
            ],
        ],
        'settings' => [
            'label' => 'Settings',
            'icon' => 'fas fa-cog',
            'items' => [
                'homepage',
                'pages',
                'settings_branding',
                'settings_watermark',
                'settings_footer',
                'settings_top_bar',
                'settings_website_colors',
                'settings_gtm',
                'shipping',
            ],
        ],
        'users' => [
            'label' => 'Users',
            'icon' => 'fas fa-user-cog',
            'items' => [
                'users',
                'roles',
                'activity_logs',
            ],
        ],
        'terminal' => [
            'label' => 'Terminal',
            'icon' => 'fas fa-terminal',
            'items' => [
                'terminal',
                'database_migration',
                'cache_clear',
                'database_reset',
                'npm_build',
                'storage_link',
            ],
        ],
    ],
];

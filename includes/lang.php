<?php
/**
 * Multi-Language Helper (English / Bengali) - ShopEase
 */
if (!function_exists('currentLang')) {
    function currentLang(): string {
        if (!empty($_GET['lang']) && in_array($_GET['lang'], ['en', 'bn'], true)) {
            $_SESSION['shopease_lang'] = $_GET['lang'];
        }
        return $_SESSION['shopease_lang'] ?? ($_COOKIE['shopease_lang'] ?? 'en');
    }
}

if (!function_exists('__')) {
    function __(string $key): string {
        static $dict = [
            'en' => [
                'sec_operations'   => 'OPERATIONS',
                'sec_inventory'    => 'INVENTORY & SUPPLY',
                'sec_finance'      => 'FINANCE & ANALYTICS',
                'sec_system'       => 'SYSTEM',
                'dashboard'        => 'Executive Dashboard',
                'pos_terminal'     => 'POS Terminal',
                'customers_due'    => 'Customers & Due Ledger',
                'sales_returns'    => 'Returns',
                'products_3d'      => 'Products',
                'categories'       => 'Categories',
                'barcode_qr'       => 'Barcode Labels',
                'purchase_in'      => 'Purchase Orders',
                'suppliers'        => 'Suppliers',
                'sales_invoices'   => 'Sales History',
                'profit_loss'      => 'Profit & Loss',
                'ai_forecast'      => 'AI Forecast',
                'expenses'         => 'Expenses',
                'daily_closing'    => 'Daily Closing',
                'showroom_3d'      => '3D Showroom',
                'branches'         => 'Branches',
                'audit_log'        => 'Audit Logs',
                'cloud_backup'     => 'Backups',
                'profile_settings' => 'Profile & Settings',
                'held_bills'       => 'Held Bills',
                'current_order'    => 'Current Order',
                'total_payable'    => 'Total Payable',
                'confirm_sale'     => 'Confirm Sale',
                'hold_bill'        => 'Hold Bill',
                'clear'            => 'Clear',
                'point_of_sale'    => 'Point of Sale',
                'scan_barcode'     => 'Scan Barcode / QR',
                'search_ph'        => 'Search products, invoices, or SKU...',
            ],
            'bn' => [
                'sec_operations'   => 'অপারেশনস',
                'sec_inventory'    => 'ইনভেন্টরি ও সাপ্লাই',
                'sec_finance'      => 'ফাইন্যান্স ও অ্যানালিটিক্স',
                'sec_system'       => 'সিস্টেম',
                'dashboard'        => 'এক্সিকিউটিভ ড্যাশবোর্ড',
                'pos_terminal'     => 'POS টার্মিনাল',
                'customers_due'    => 'কাস্টমার ও বাকি লেজার',
                'sales_returns'    => 'রিটার্ন',
                'products_3d'      => 'প্রোডাক্ট',
                'categories'       => 'ক্যাটাগরি',
                'barcode_qr'       => 'বারকোড লেবেল',
                'purchase_in'      => 'পারচেজ অর্ডার',
                'suppliers'        => 'সাপ্লায়ার',
                'sales_invoices'   => 'সেলস হিস্ট্রি',
                'profit_loss'      => 'লাভ-ক্ষতি',
                'ai_forecast'      => 'AI ফোরকাস্ট',
                'expenses'         => 'খরচ',
                'daily_closing'    => 'ডেইলি ক্লোজিং',
                'showroom_3d'      => '3D শোরুম',
                'branches'         => 'ব্রাঞ্চসমূহ',
                'audit_log'        => 'অডিট লগ',
                'cloud_backup'     => 'ব্যাকআপ',
                'profile_settings' => 'প্রোফাইল ও সেটিংস',
                'held_bills'       => 'হোল্ড বিল',
                'current_order'    => 'বর্তমান অর্ডার',
                'total_payable'    => 'মোট প্রদেয়',
                'confirm_sale'     => 'বিক্রি নিশ্চিত করুন',
                'hold_bill'        => 'বিল হোল্ড করুন',
                'clear'            => 'মুছুন',
                'point_of_sale'    => 'পয়েন্ট অফ সেল (POS)',
                'scan_barcode'     => 'বারকোড / QR স্ক্যান',
                'search_ph'        => 'প্রোডাক্ট, ইনভয়েস বা SKU খুঁজুন...',
            ],
        ];
        $lang = currentLang();
        return $dict[$lang][$key] ?? $dict['en'][$key] ?? $key;
    }
}

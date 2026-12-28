<?php

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\FirewallRule;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\WafRule;

return [

    /*
    |--------------------------------------------------------------------------
    | Modules
    |--------------------------------------------------------------------------
    |
    | Every module and the actions it offers. "produk" with "view" becomes the
    | permission "produk.view". After a change here, run:
    | php artisan db:seed --class=AccessSeeder
    |
    */

    'modules' => [
        'product' => ['label' => 'Produk', 'abilities' => ['view', 'create', 'update', 'delete', 'restore', 'purge', 'export', 'import']],
        'category' => ['label' => 'Kategori', 'abilities' => ['view', 'create', 'update', 'delete', 'restore', 'purge', 'export', 'import']],
        'order' => ['label' => 'Pesanan', 'abilities' => ['view', 'update', 'delete', 'restore', 'purge', 'export']],
        'contact-message' => ['label' => 'Pesan', 'abilities' => ['view', 'delete', 'restore', 'purge']],
        'user' => ['label' => 'Pengguna', 'abilities' => ['view', 'create', 'update', 'delete', 'restore', 'purge']],
        'role' => ['label' => 'Peran', 'abilities' => ['view', 'create', 'update', 'delete']],
        'firewall-rule' => ['label' => 'Daftar hitam IP', 'abilities' => ['view', 'create', 'update', 'delete']],
        'waf-rule' => ['label' => 'Aturan WAF', 'abilities' => ['view', 'create', 'update', 'delete', 'restore', 'purge']],
        'firewall-event' => ['label' => 'Serangan', 'abilities' => ['view', 'export']],
        'system-log' => ['label' => 'Log sistem', 'abilities' => ['view']],
        'activity' => ['label' => 'Riwayat aktivitas', 'abilities' => ['view', 'export']],
    ],

    'abilities' => [
        'view' => 'Lihat',
        'create' => 'Tambah',
        'update' => 'Ubah',
        'delete' => 'Hapus',
        'restore' => 'Kembalikan',
        'purge' => 'Hapus permanen',
        'export' => 'Ekspor',
        'import' => 'Impor',
    ],

    /*
    |--------------------------------------------------------------------------
    | Search in the top bar
    |--------------------------------------------------------------------------
    |
    | Looks in the columns each model lists in $searchable. "route" is the module's
    | route name without .index or .show; "detail" is the column shown beside the
    | title. People only get results from modules they may open.
    |
    */

    'search' => [
        ['model' => Product::class, 'label' => 'Produk', 'icon' => 'box', 'route' => 'admin.products', 'detail' => 'sku'],
        ['model' => Category::class, 'label' => 'Kategori', 'icon' => 'box', 'route' => 'admin.categories', 'detail' => 'description'],
        ['model' => Order::class, 'label' => 'Pesanan', 'icon' => 'cart', 'route' => 'admin.orders', 'detail' => 'customer'],
        ['model' => ContactMessage::class, 'label' => 'Pesan', 'icon' => 'mail', 'route' => 'admin.contact-messages', 'detail' => 'email'],
        ['model' => User::class, 'label' => 'Pengguna', 'icon' => 'users', 'route' => 'admin.users', 'detail' => 'email'],
        ['model' => FirewallRule::class, 'label' => 'Daftar hitam IP', 'icon' => 'shield', 'route' => 'admin.firewall-rules', 'detail' => 'reason'],
        ['model' => WafRule::class, 'label' => 'Aturan WAF', 'icon' => 'shield', 'route' => 'admin.waf-rules', 'detail' => 'pattern'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Sidebar
    |--------------------------------------------------------------------------
    |
    | Two levels: the group is the icon bar, its items are the panel beside it.
    | Items without the permission are left out, and so are groups with no items.
    | Icons are listed in resources/js/components/Icon.svelte.
    |
    */

    'menu' => [
        ['label' => 'Beranda', 'icon' => 'home', 'items' => [
            ['label' => 'Dashboard', 'route' => 'admin.dashboard'],
        ]],
        ['label' => 'Katalog', 'icon' => 'box', 'items' => [
            ['label' => 'Produk', 'route' => 'admin.products.index', 'permission' => 'product.view'],
            ['label' => 'Kategori', 'route' => 'admin.categories.index', 'permission' => 'category.view'],
        ]],
        ['label' => 'Penjualan', 'icon' => 'cart', 'items' => [
            ['label' => 'Pesanan', 'route' => 'admin.orders.index', 'permission' => 'order.view'],
        ]],
        ['label' => 'Pesan', 'icon' => 'mail', 'items' => [
            ['label' => 'Semua pesan', 'route' => 'admin.contact-messages.index', 'permission' => 'contact-message.view'],
            ['label' => 'Terhapus', 'route' => 'admin.contact-messages.index', 'query' => ['trashed' => 1], 'permission' => 'contact-message.restore'],
        ]],
        ['label' => 'Akses', 'icon' => 'users', 'items' => [
            ['label' => 'Pengguna', 'route' => 'admin.users.index', 'permission' => 'user.view'],
            ['label' => 'Peran', 'route' => 'admin.roles.index', 'permission' => 'role.view'],
        ]],
        ['label' => 'Keamanan', 'icon' => 'shield', 'items' => [
            ['label' => 'Serangan', 'route' => 'admin.firewall-events.index', 'permission' => 'firewall-event.view'],
            ['label' => 'Aturan WAF', 'route' => 'admin.waf-rules.index', 'permission' => 'waf-rule.view'],
            ['label' => 'Daftar hitam IP', 'route' => 'admin.firewall-rules.index', 'permission' => 'firewall-rule.view'],
            ['label' => 'Riwayat aktivitas', 'route' => 'admin.activities.index', 'permission' => 'activity.view'],
            ['label' => 'Log sistem', 'route' => 'admin.system-logs.index', 'permission' => 'system-log.view'],
        ]],
    ],

];

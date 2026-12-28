<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\FirewallEvent;
use App\Models\FirewallRule;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Made-up records that show what the panel looks like when it is in use. Never runs in production.
 */
class DemoSeeder extends Seeder
{
    private const array CATALOG = [
        'Kopi' => ['Kopi Gayo', 'Kopi Toraja', 'Kopi Kintamani', 'Kopi Flores Bajawa'],
        'Teh' => ['Teh Melati', 'Teh Hijau', 'Teh Hitam Kayu Aro', 'Teh Rosela'],
        'Cokelat' => ['Cokelat Batang 70%', 'Cokelat Bubuk', 'Cokelat Mete', 'Cokelat Susu'],
        'Camilan' => ['Keripik Tempe', 'Keripik Singkong Balado', 'Kacang Bali', 'Rempeyek'],
        'Bumbu' => ['Sambal Roa', 'Sambal Matah', 'Bumbu Rendang', 'Garam Laut Amed'],
        'Alat Seduh' => ['Saringan V60', 'Ketel Leher Angsa', 'Penggiling Manual', 'Teko Tanah Liat'],
    ];

    private const array SIZES = ['100 g', '250 g', '500 g'];

    private const array MESSAGES = [
        'Halo, apakah produk ini masih tersedia? Saya mau pesan untuk acara kantor minggu depan.',
        'Pesanan saya belum sampai padahal sudah lima hari. Mohon dibantu cek statusnya.',
        'Apakah bisa kirim ke Papua? Berapa kira-kira ongkos kirimnya?',
        'Saya tertarik menjadi reseller. Boleh minta daftar harganya?',
        'Terima kasih, barangnya bagus dan pengirimannya cepat.',
        'Alamat pengiriman saya salah ketik, apakah masih bisa diganti?',
    ];

    public function run(): void
    {
        $this->access();
        $this->catalog();

        Order::factory(420)->state(fn (): array => self::recentDate(60))->create();
        ContactMessage::factory(140)->state(fn (): array => [
            'message' => fake()->randomElement(self::MESSAGES),
            ...self::recentDate(60),
        ])->create();
        ContactMessage::query()->inRandomOrder()->limit(4)->get()->each->delete();
        FirewallEvent::factory(260)->state(fn (): array => self::recentDate(29))->create();
        // Addresses from the attacks above, so their page has a place on the map.
        FirewallEvent::query()->distinct()->limit(6)->pluck('ip')->each(fn (string $ip) => FirewallRule::factory()->create(['ip' => $ip]));
        $this->activities();
    }

    private function activities(): void
    {
        $users = User::all();

        for ($number = 0; $number < 80; $number++) {
            $user = $users->random();

            ActivityService::write([
                'id' => (string) Str::ulid(),
                'at' => Carbon::instance(self::recentDate()['created_at'])->toIso8601String(),
                'user_id' => $user->id,
                'user' => $user->name,
                'action' => 'updated',
                'subject_id' => null,
                'fields' => [],
                ...fake()->randomElement([
                    ['subject' => 'product', 'title' => 'Kopi Gayo 250 g', 'fields' => ['price', 'stock']],
                    ['subject' => 'product', 'title' => 'Teh Melati 100 g', 'fields' => ['status']],
                    ['subject' => 'order', 'title' => 'ORD-204518', 'fields' => ['status']],
                    ['subject' => 'category', 'title' => 'Camilan', 'fields' => ['description']],
                    ['action' => 'created', 'subject' => 'product', 'title' => 'Sambal Roa 100 g'],
                    ['action' => 'deleted', 'subject' => 'contact-message', 'title' => 'Sari Wulandari'],
                    ['action' => 'exported', 'subject' => 'order', 'title' => ''],
                ]),
            ]);
        }
    }

    private function access(): void
    {
        $roles = [
            'Kasir' => ['order.view', 'order.update', 'product.view'],
            'Gudang' => ['product.view', 'product.create', 'product.update', 'category.view'],
            'Layanan pelanggan' => ['contact-message.view', 'order.view'],
        ];

        foreach ($roles as $name => $permissions) {
            $role = Role::findOrCreate($name);
            $role->syncPermissions($permissions);
            User::factory(8)->state(fn (): array => self::recentDate())->create()
                ->each(fn (User $user) => $user->assignRole($role));
        }
    }

    private function catalog(): void
    {
        $number = 0;

        foreach (self::CATALOG as $name => $products) {
            $category = Category::factory()->create(['name' => $name, 'description' => 'Semua produk '.mb_strtolower($name)]);
            $sizes = $name === 'Alat Seduh' ? ['kecil', 'besar'] : self::SIZES;

            foreach ($products as $product) {
                foreach ($sizes as $size) {
                    Product::factory()->for($category)->create([
                        'sku' => sprintf('PRD-%04d', ++$number),
                        'name' => "{$product} {$size}",
                        'status' => fake()->randomElement(['active', 'active', 'active', 'draft', 'archived']),
                        ...self::recentDate(),
                    ]);
                }
            }
        }
    }

    /**
     * @return array{created_at: \DateTime, updated_at: \DateTime}
     */
    private static function recentDate(int $days = 20): array
    {
        $date = fake()->dateTimeBetween("-{$days} days");

        return ['created_at' => $date, 'updated_at' => $date];
    }
}

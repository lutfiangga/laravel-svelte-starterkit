<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\FirewallEvent;
use App\Models\FirewallRule;
use App\Models\Order;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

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
        FirewallRule::factory(6)->create();
        Activity::factory(80)->recycle(User::all())->state(fn (): array => self::recentDate())->create();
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

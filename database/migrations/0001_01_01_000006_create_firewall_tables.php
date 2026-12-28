<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('firewall_rules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('ip', 50)->index();
            $table->string('action', 10);
            $table->string('reason')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->logs();
        });

        Schema::create('waf_rules', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name', 100);
            $table->string('target', 20);
            $table->string('type', 20);
            $table->string('pattern', 500);
            $table->string('action', 10)->default('block');
            $table->string('status', 10);
            $table->logs();
        });

        // Here and not in a seeder, so the site is protected from its first request.
        foreach ([
            'Mencari file rahasia' => '(?:^|/)(?:\.env|\.git|\.aws|\.ssh|\.htpasswd|composer\.(?:json|lock)|id_rsa)(?:$|[/.?])',
            'Mencari celah aplikasi lain' => '(?:^|/)(?:wp-(?:admin|login|content|includes|config)|xmlrpc\.php|phpmyadmin|pma|cgi-bin|phpunit|eval-stdin)(?:$|[/.?\d])',
            'Keluar dari folder' => '\.\.[/\\\\]|/etc/passwd|\x00',
            'SQL injection' => '\bunion\b.{1,40}\bselect\b|[\'"]\s*(?:or|and)\s+[\'"\d]+\s*=|;\s*(?:drop|truncate|alter)\s+table\b|\b(?:sleep|benchmark|pg_sleep)\s*\(\s*\d',
            'Script injection' => '<\s*script\b|javascript:|\bon(?:error|load)\s*=',
            'Menjalankan perintah' => '(?:php|data|expect|phar)://|\$\{jndi:|[;|`]\s*(?:wget|curl|bash|nc)\s',
        ] as $name => $pattern) {
            DB::table('waf_rules')->insert([
                'id' => strtolower((string) Str::ulid()),
                'name' => $name,
                'target' => 'address',
                'type' => 'regex',
                'pattern' => $pattern,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::create('firewall_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('ip', 45)->index();
            $table->string('reason', 100)->index();
            $table->string('method', 10);
            $table->string('path');
            $table->string('user_agent')->nullable();
            $table->string('country', 2)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->decimal('latitude', 8, 5)->nullable();
            $table->decimal('longitude', 8, 5)->nullable();
            $table->logs();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('firewall_events');
        Schema::dropIfExists('waf_rules');
        Schema::dropIfExists('firewall_rules');
    }
};

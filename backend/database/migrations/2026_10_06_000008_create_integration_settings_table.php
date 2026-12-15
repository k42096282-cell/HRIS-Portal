<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('integration_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->unique(); // 'odoo', 'biometric'
            $table->string('label');
            $table->json('config_json'); // Stores all API keys, endpoints, etc.
            $table->string('status')->default('inactive'); // active|inactive|error
            $table->timestamp('last_tested_at')->nullable();
            $table->string('last_test_result', 500)->nullable();
            $table->timestamps();
        });

        // Seed default configurations
        DB::table('integration_settings')->insert([
            [
                'provider' => 'odoo',
                'label' => 'Odoo Financial ERP',
                'config_json' => json_encode([
                    'api_url' => '',
                    'database_name' => '',
                    'api_key' => '',
                    'api_secret' => '',
                ]),
                'status' => 'inactive',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'provider' => 'biometric',
                'label' => 'Biometric Hardware Gateway',
                'config_json' => json_encode([
                    'provider_name' => 'ZKTeco',
                    'product_key' => 'TBH-BIO-9A7B3C4D',
                    'api_token' => '',
                    'webhook_url' => '/api/v1/integrations/biometric/sync',
                ]),
                'status' => 'inactive',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_settings');
    }
};

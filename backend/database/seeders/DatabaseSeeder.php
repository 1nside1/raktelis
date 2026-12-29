<?php

namespace Database\Seeders;

use App\Models\ProductKey;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Existing keys must be readable. If not, stop before writing keys with a different APP_KEY.
        $this->checkOneKey();

        // All or nothing: an error undoes everything the seeder wrote.
        DB::transaction(function () {
            $this->call([CatalogSeeder::class, HomeSeeder::class, DemoUserSeeder::class]);
            $this->checkOneKey();
        });
    }

    /** Reads the newest product key, which decrypts it. */
    private function checkOneKey(): void
    {
        try {
            ProductKey::latest('id')->first()?->code;
        } catch (DecryptException) {
            throw new RuntimeException('Seeding stopped: existing product keys cannot be decrypted. Was APP_KEY changed?');
        }
    }
}

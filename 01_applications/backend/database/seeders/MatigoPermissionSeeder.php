<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * @deprecated Utiliser DatabaseSeeder ou MatigoRbacSeeder.
 * Conservé comme alias de compatibilité sans conserver un ancien catalogue partiel.
 */
final class MatigoPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MatigoRbacSeeder::class);
    }
}

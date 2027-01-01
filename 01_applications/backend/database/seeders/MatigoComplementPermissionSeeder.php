<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * @deprecated Utiliser DatabaseSeeder ou MatigoRbacSeeder.
 * Conservé pour compatibilité : les permissions complémentaires sont désormais centralisées.
 */
final class MatigoComplementPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MatigoRbacSeeder::class);
    }
}

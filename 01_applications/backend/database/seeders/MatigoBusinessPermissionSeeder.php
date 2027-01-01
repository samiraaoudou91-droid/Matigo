<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * @deprecated Utiliser DatabaseSeeder ou MatigoRbacSeeder.
 * Conservé comme point d'entrée rétrocompatible ; la matrice centrale est l'unique source de vérité.
 */
final class MatigoBusinessPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MatigoRbacSeeder::class);
    }
}

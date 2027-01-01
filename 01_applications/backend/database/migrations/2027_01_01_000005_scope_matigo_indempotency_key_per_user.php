<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

return new class extends Migration
{
    public function up(): void
    {
        $table = 'MATIGO_IDEMPOTENCY_KEY';

        if (!Schema::hasTable($table)) {
            throw new RuntimeException(
                'La table MATIGO_IDEMPOTENCY_KEY est absente.'
            );
        }

        $primaryKey = DB::selectOne(
            "SELECT conname
             FROM pg_constraint
             WHERE conrelid = to_regclass(?)
             AND contype = 'p'",
            ['"MATIGO_IDEMPOTENCY_KEY"']
        );

        if (!$primaryKey || empty($primaryKey->conname)) {
            throw new RuntimeException(
                'Clé primaire actuelle introuvable.'
            );
        }

        $constraint = str_replace(
            '"',
            '""',
            (string) $primaryKey->conname
        );

        DB::statement(
            'ALTER TABLE "MATIGO_IDEMPOTENCY_KEY"
             DROP CONSTRAINT "'.$constraint.'"'
        );

        DB::statement(
            'ALTER TABLE "MATIGO_IDEMPOTENCY_KEY"
             ADD CONSTRAINT "matigo_idempotency_user_key_pkey"
             PRIMARY KEY ("id_user", "cle")'
        );
    }

    public function down(): void
    {
        $table = 'MATIGO_IDEMPOTENCY_KEY';

        if (!Schema::hasTable($table)) {
            return;
        }

        $duplicates = DB::table($table)
            ->select('cle')
            ->groupBy('cle')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicates) {
            throw new RuntimeException(
                'Rollback impossible : plusieurs utilisateurs '
                .'possèdent désormais la même clé.'
            );
        }

        DB::statement(
            'ALTER TABLE "MATIGO_IDEMPOTENCY_KEY"
             DROP CONSTRAINT "matigo_idempotency_user_key_pkey"'
        );

        DB::statement(
            'ALTER TABLE "MATIGO_IDEMPOTENCY_KEY"
             ADD CONSTRAINT "matigo_idempotency_key_pkey"
             PRIMARY KEY ("cle")'
        );
    }
};
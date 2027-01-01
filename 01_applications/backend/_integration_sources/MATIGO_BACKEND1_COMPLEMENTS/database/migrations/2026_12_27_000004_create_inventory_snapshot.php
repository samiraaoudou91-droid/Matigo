<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new \RuntimeException('MATIGO exige PostgreSQL pour créer le snapshot d’inventaire.');
        }

        foreach (['CAMPAGNE_INVENTAIRE', 'BIEN', 'ARTICLE', 'CATEGORIE', 'MATIGO_INVENTAIRE_BIEN'] as $table) {
            if (!Schema::hasTable($table)) {
                throw new \RuntimeException("La table métier {$table} est absente. Vérifiez le schéma avant cette migration.");
            }
        }

        if (Schema::hasTable('MATIGO_INVENTAIRE_CIBLE')) {
            throw new \RuntimeException('La table MATIGO_INVENTAIRE_CIBLE existe déjà : vérifier son origine avant de poursuivre.');
        }

        Schema::create('MATIGO_INVENTAIRE_CIBLE', function (Blueprint $table): void {
            $table->bigIncrements('id_cible');
            $table->unsignedInteger('id_campagne');
            $table->unsignedInteger('id_bien');
            $table->unsignedInteger('id_categorie');
            $table->string('code_inventaire', 60);
            $table->string('designation', 150);
            $table->string('etat_initial', 40)->nullable();
            $table->string('statut_initial', 40);
            $table->timestampTz('snapshot_at')->useCurrent();

            $table->unique(['id_campagne', 'id_bien'], 'uq_matigo_cible_campagne_bien');
            $table->index(['id_campagne', 'id_categorie'], 'ix_matigo_cible_campagne_categorie');
            $table->foreign('id_campagne', 'fk_matigo_cible_campagne')
                ->references('id_campagne')->on('CAMPAGNE_INVENTAIRE');
            $table->foreign('id_bien', 'fk_matigo_cible_bien')
                ->references('id_bien')->on('BIEN');
            $table->foreign('id_categorie', 'fk_matigo_cible_categorie')
                ->references('id_categorie')->on('CATEGORIE');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('MATIGO_INVENTAIRE_CIBLE')) {
            return;
        }

        if (DB::table('MATIGO_INVENTAIRE_CIBLE')->exists()) {
            throw new \RuntimeException('Rollback refusé : le snapshot contient des données historiques. Une procédure de conservation dédiée est nécessaire.');
        }

        Schema::drop('MATIGO_INVENTAIRE_CIBLE');
    }
};

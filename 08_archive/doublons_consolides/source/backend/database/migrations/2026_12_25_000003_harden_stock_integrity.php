<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            throw new RuntimeException('MATIGO exige PostgreSQL pour appliquer les protections de stock.');
        }

        foreach (['ARTICLE', 'MOUVEMENT_STOCK', 'LIGNE_DEMANDE', 'UTILISATEUR', 'MATIGO_WORKFLOW_INSTANCE', 'MATIGO_WORKFLOW_STEP', 'MATIGO_WORKFLOW_ACTION', 'JOURNAL_AUDIT'] as $table) {
            if (!Schema::hasTable($table)) {
                throw new RuntimeException("La table métier {$table} est absente. Importez/contrôlez le MPD avant cette migration.");
            }
        }

        $duplicates = DB::selectOne(<<<'SQL'
            SELECT COUNT(*) AS total
            FROM (
                SELECT LOWER("email")
                FROM "UTILISATEUR"
                GROUP BY LOWER("email")
                HAVING COUNT(*) > 1
            ) d
        SQL);
        if ((int) $duplicates->total > 0) {
            throw new RuntimeException('Des adresses e-mail dupliquées sans distinction de casse existent. Réconciliez-les avant la migration.');
        }

        $mismatches = DB::select(<<<'SQL'
            SELECT ld."id_ligne_demande"
            FROM "LIGNE_DEMANDE" ld
            LEFT JOIN (
                SELECT "id_ligne_demande", COALESCE(SUM("quantite"), 0) AS total_servi
                FROM "MOUVEMENT_STOCK"
                WHERE "type_mouvement" = 'SORTIE_DEMANDE'
                GROUP BY "id_ligne_demande"
            ) ms ON ms."id_ligne_demande" = ld."id_ligne_demande"
            WHERE ld."quantite_servie" <> COALESCE(ms.total_servi, 0)
            LIMIT 10
        SQL);
        if ($mismatches !== []) {
            throw new RuntimeException('Des écarts existent entre quantite_servie et le journal des sorties. Réconciliez les lignes concernées avant la migration.');
        }

        $workflowMismatches = DB::select(<<<'SQL'
            SELECT a."id_action"
            FROM "MATIGO_WORKFLOW_ACTION" a
            JOIN "MATIGO_WORKFLOW_INSTANCE" i ON i."id_instance" = a."id_instance"
            JOIN "MATIGO_WORKFLOW_STEP" s ON s."id_step" = a."id_step"
            WHERE i."id_workflow" <> s."id_workflow"
            LIMIT 10
        SQL);
        if ($workflowMismatches !== []) {
            throw new RuntimeException('Des actions de workflow pointent vers une étape appartenant à un autre workflow. Réconciliez-les avant la migration.');
        }

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS "ux_utilisateur_email_ci" ON "UTILISATEUR" (LOWER("email"))');

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_matigo_proteger_stock_initial()
            RETURNS TRIGGER
            LANGUAGE plpgsql
            AS $function$
            BEGIN
                IF NEW."stock_initial" IS DISTINCT FROM OLD."stock_initial"
                   AND EXISTS (
                       SELECT 1 FROM "MOUVEMENT_STOCK" ms
                       WHERE ms."id_article" = OLD."id_article"
                   ) THEN
                    RAISE EXCEPTION 'Le stock initial est immuable après le premier mouvement. Enregistrer un ajustement tracé.';
                END IF;
                RETURN NEW;
            END;
            $function$;

            DROP TRIGGER IF EXISTS trg_matigo_proteger_stock_initial ON "ARTICLE";
            CREATE TRIGGER trg_matigo_proteger_stock_initial
            BEFORE UPDATE OF "stock_initial" ON "ARTICLE"
            FOR EACH ROW EXECUTE FUNCTION fn_matigo_proteger_stock_initial();

            CREATE OR REPLACE FUNCTION fn_matigo_maj_quantite_servie()
            RETURNS TRIGGER
            LANGUAGE plpgsql
            AS $function$
            BEGIN
                IF NEW."type_mouvement" = 'SORTIE_DEMANDE' THEN
                    UPDATE "LIGNE_DEMANDE"
                       SET "quantite_servie" = "quantite_servie" + NEW."quantite"
                     WHERE "id_ligne_demande" = NEW."id_ligne_demande"
                       AND "quantite_servie" + NEW."quantite" <= "quantite_approuvee";

                    IF NOT FOUND THEN
                        RAISE EXCEPTION 'Impossible de synchroniser quantite_servie : ligne absente ou quantité approuvée dépassée.';
                    END IF;
                END IF;
                RETURN NEW;
            END;
            $function$;

            DROP TRIGGER IF EXISTS trg_matigo_maj_quantite_servie ON "MOUVEMENT_STOCK";
            CREATE TRIGGER trg_matigo_maj_quantite_servie
            AFTER INSERT ON "MOUVEMENT_STOCK"
            FOR EACH ROW EXECUTE FUNCTION fn_matigo_maj_quantite_servie();

            CREATE OR REPLACE FUNCTION fn_matigo_verifier_action_workflow()
            RETURNS TRIGGER
            LANGUAGE plpgsql
            AS $function$
            DECLARE
                v_instance_workflow BIGINT;
                v_step_workflow BIGINT;
            BEGIN
                SELECT i."id_workflow" INTO v_instance_workflow
                FROM "MATIGO_WORKFLOW_INSTANCE" i
                WHERE i."id_instance" = NEW."id_instance";

                SELECT s."id_workflow" INTO v_step_workflow
                FROM "MATIGO_WORKFLOW_STEP" s
                WHERE s."id_step" = NEW."id_step";

                IF v_instance_workflow IS NULL OR v_step_workflow IS NULL
                   OR v_instance_workflow <> v_step_workflow THEN
                    RAISE EXCEPTION 'L’étape doit appartenir au workflow de l’instance concernée.';
                END IF;
                RETURN NEW;
            END;
            $function$;

            DROP TRIGGER IF EXISTS trg_matigo_verifier_action_workflow ON "MATIGO_WORKFLOW_ACTION";
            CREATE TRIGGER trg_matigo_verifier_action_workflow
            BEFORE INSERT OR UPDATE OF "id_instance", "id_step" ON "MATIGO_WORKFLOW_ACTION"
            FOR EACH ROW EXECUTE FUNCTION fn_matigo_verifier_action_workflow();

            CREATE OR REPLACE FUNCTION fn_matigo_audit_append_only()
            RETURNS TRIGGER
            LANGUAGE plpgsql
            AS $function$
            BEGIN
                RAISE EXCEPTION 'Le journal d’audit est append-only : aucune modification ou suppression autorisée.';
            END;
            $function$;

            DROP TRIGGER IF EXISTS trg_matigo_audit_append_only ON "JOURNAL_AUDIT";
            CREATE TRIGGER trg_matigo_audit_append_only
            BEFORE UPDATE OR DELETE ON "JOURNAL_AUDIT"
            FOR EACH ROW EXECUTE FUNCTION fn_matigo_audit_append_only();
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_matigo_audit_append_only ON "JOURNAL_AUDIT";
            DROP FUNCTION IF EXISTS fn_matigo_audit_append_only();
            DROP TRIGGER IF EXISTS trg_matigo_verifier_action_workflow ON "MATIGO_WORKFLOW_ACTION";
            DROP FUNCTION IF EXISTS fn_matigo_verifier_action_workflow();
            DROP TRIGGER IF EXISTS trg_matigo_maj_quantite_servie ON "MOUVEMENT_STOCK";
            DROP FUNCTION IF EXISTS fn_matigo_maj_quantite_servie();
            DROP TRIGGER IF EXISTS trg_matigo_proteger_stock_initial ON "ARTICLE";
            DROP FUNCTION IF EXISTS fn_matigo_proteger_stock_initial();
            DROP INDEX IF EXISTS "ux_utilisateur_email_ci";
        SQL);
    }
};

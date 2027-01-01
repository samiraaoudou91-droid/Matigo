<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Initialise uniquement un brouillon explicitement fourni par l'établissement. */
final class MatigoWorkflowConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        $raw = trim((string) env('MATIGO_WORKFLOW_DEMANDE_STEPS', ''));
        if ($raw === '') {
            $this->command?->warn('Workflow non initialisé : MATIGO_WORKFLOW_DEMANDE_STEPS est vide. Aucun circuit institutionnel n’est présumé.');
            return;
        }

        try {
            $steps = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new RuntimeException('MATIGO_WORKFLOW_DEMANDE_STEPS doit être un tableau JSON valide.', previous: $exception);
        }
        if (!is_array($steps) || !array_is_list($steps) || $steps === []) {
            throw new RuntimeException('Le workflow de demande doit être une liste JSON non vide d’étapes.');
        }

        $normalized = [];
        $seenCodes = [];
        foreach ($steps as $index => $step) {
            if (!is_array($step)) {
                throw new RuntimeException('Chaque étape du workflow doit être un objet JSON.');
            }
            foreach (['code', 'label', 'permission'] as $field) {
                if (!isset($step[$field]) || !is_string($step[$field]) || trim($step[$field]) === '') {
                    throw new RuntimeException("Champ {$field} obligatoire à l’étape ".($index + 1).'.');
                }
            }

            $code = trim($step['code']);
            $label = trim($step['label']);
            $permission = trim($step['permission']);
            if (mb_strlen($code) > 80 || preg_match('/\A[A-Z0-9_]+\z/D', $code) !== 1) {
                throw new RuntimeException('Le code de chaque étape doit respecter A-Z, 0-9 et underscore, sur 80 caractères maximum.');
            }
            if (mb_strlen($label) > 160 || mb_strlen($permission) > 120) {
                throw new RuntimeException('Libellé ou permission trop long à l’étape '.($index + 1).'.');
            }
            if (isset($seenCodes[$code])) {
                throw new RuntimeException('Code d’étape dupliqué : '.$code);
            }
            $seenCodes[$code] = true;
            if (!DB::table('MATIGO_PERMISSION')->where('code_permission', $permission)->where('actif', true)->exists()) {
                throw new RuntimeException('Permission de workflow inconnue ou inactive : '.$permission);
            }

            $conditions = $step['conditions'] ?? null;
            if ($conditions !== null && !is_array($conditions)) {
                throw new RuntimeException('Le champ conditions doit être un objet ou tableau JSON à l’étape '.($index + 1).'.');
            }
            $normalized[] = [
                'ordre' => $index + 1,
                'code_etape' => $code,
                'libelle' => $label,
                'permission_requise' => $permission,
                'obligatoire' => true,
                'conditions' => $conditions === null ? null : json_encode($conditions, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ];
        }

        DB::transaction(function () use ($normalized): void {
            $code = 'DEMANDE_STANDARD_V1';
            if (DB::table('MATIGO_WORKFLOW_DEFINITION')->where('code', $code)->exists()) {
                $this->command?->warn('Le workflow DEMANDE_STANDARD_V1 existe déjà : aucune modification automatique appliquée.');
                return;
            }

            $workflowId = (int) DB::table('MATIGO_WORKFLOW_DEFINITION')->insertGetId([
                'code' => $code,
                'libelle' => 'Circuit de validation des demandes (brouillon institutionnel)',
                'type_entite' => 'DEMANDE',
                'actif' => false,
                'version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_workflow');

            foreach ($normalized as $step) {
                DB::table('MATIGO_WORKFLOW_STEP')->insert([
                    'id_workflow' => $workflowId,
                    ...$step,
                ]);
            }
        }, 3);
    }
}

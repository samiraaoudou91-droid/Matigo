<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Ajoute les permissions métier sans attribuer arbitrairement des droits aux rôles. */
final class MatigoBusinessPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            'supplier.read' => 'Consulter les fournisseurs', 'supplier.manage' => 'Gérer les fournisseurs',
            'inventory.read' => 'Consulter les stocks et inventaires', 'inventory.read.all' => 'Consulter tous les inventaires', 'inventory.manage' => 'Gérer les articles et inventaires',
            'asset.read' => 'Consulter le patrimoine', 'asset.manage' => 'Créer et modifier les biens', 'asset.assign' => 'Affecter et restituer les biens',
            'maintenance.read' => 'Consulter ses incidents et maintenances', 'maintenance.read.all' => 'Consulter tous les incidents et maintenances', 'maintenance.manage' => 'Gérer les incidents et maintenances',
            'procurement.read' => 'Consulter les approvisionnements', 'procurement.manage' => 'Gérer les approvisionnements', 'order.read' => 'Consulter les commandes', 'order.manage' => 'Gérer les commandes',
            'receiving.read' => 'Consulter les réceptions', 'receiving.manage' => 'Gérer et valider les réceptions',
            'stock.read' => 'Consulter les stocks et mouvements', 'stock.entry' => 'Enregistrer une entrée de stock', 'stock.exit' => 'Enregistrer une sortie de stock', 'stock.adjust' => 'Ajuster les stocks',
            'request.create' => 'Créer une demande', 'request.update' => 'Corriger une demande en brouillon ou retournée', 'request.update.any' => 'Corriger toute demande en brouillon ou retournée', 'request.read' => 'Consulter ses demandes', 'request.read.all' => 'Consulter toutes les demandes', 'request.submit' => 'Soumettre une demande', 'request.submit.any' => 'Soumettre toute demande',
            'workflow.read.all' => 'Consulter tous les circuits de validation', 'workflow.manage' => 'Configurer les circuits de validation',
            'loan.read' => 'Consulter ses prêts', 'loan.read.all' => 'Consulter tous les prêts', 'loan.manage' => 'Gérer les prêts et restitutions',
            'document.manage' => 'Déposer des documents', 'document.read.all' => 'Consulter tous les documents',
            'communication.use' => 'Utiliser la messagerie interne', 'user.manage' => 'Gérer les utilisateurs', 'role.manage' => 'Gérer les rôles et habilitations', 'audit.read' => 'Consulter le journal d’audit',
        ];
        $now = now();
        foreach ($items as $code => $label) {
            DB::table('MATIGO_PERMISSION')->insertOrIgnore([
                'code_permission' => $code, 'libelle' => $label, 'description' => null,
                'actif' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
}

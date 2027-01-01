<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application;

/** Catalogue RBAC unique de MATIGO. Backend 1 est l'autorité des habilitations. */
final class MatigoRbacCatalog
{
    public static function roles(): array
    {
        return [
            'Administrateur technique' => 'Administration technique de la plateforme, sans privilège métier implicite.',
            'Représentant résident' => 'Supervision institutionnelle et décision de direction selon les circuits approuvés.',
            'Directeur administratif et financier' => 'Contrôle administratif et financier des opérations autorisées.',
            'Sous-directrice comptabilité matières et patrimoine' => 'Pilotage et validation du processus comptabilité-matières et patrimoine.',
            'Chef de service comptabilité matières et patrimoine' => 'Exécution opérationnelle du processus comptabilité-matières et patrimoine.',
            'Requérant' => 'Création et suivi de ses demandes et signalements personnels.',
        ];
    }

    /** @return array<string,string> code_permission => libellé */
    public static function permissions(): array
    {
        return [
            'user.manage' => 'Administrer les comptes utilisateurs',
            'role.manage' => 'Administrer les rôles et leurs habilitations',
            'profile.update.self' => 'Modifier son profil non sensible',
            'workflow.manage' => 'Configurer les circuits de validation',
            'workflow.read.all' => 'Consulter les circuits et historiques globaux',
            'workflow.demande.validation_service' => 'Valider une demande au niveau du service',
            'workflow.demande.validation_patrimoine' => 'Valider une demande au niveau du patrimoine',
            'workflow.demande.validation_financiere' => 'Valider une demande au niveau financier',
            'workflow.demande.validation_direction' => 'Prendre la décision de direction sur une demande',
            'audit.read' => 'Consulter le journal d’audit',
            'communication.use' => 'Utiliser la messagerie interne',
            'supplier.read' => 'Consulter les fournisseurs',
            'supplier.manage' => 'Créer et modifier les fournisseurs',
            'referential.read' => 'Consulter les référentiels services et organismes',
            'referential.manage' => 'Administrer les référentiels services et organismes',
            'inventory.read' => 'Consulter le catalogue et les données d’inventaire autorisées',
            'inventory.read.all' => 'Consulter toutes les campagnes et données d’inventaire',
            'inventory.manage' => 'Gérer les articles, catégories et campagnes',
            'inventory.scan.record' => 'Enregistrer les relevés physiques d’inventaire',
            'inventory.campaign.close' => 'Clôturer une campagne d’inventaire',
            'stock.read' => 'Consulter les stocks et mouvements',
            'stock.entry' => 'Enregistrer les entrées de stock',
            'stock.exit' => 'Enregistrer les sorties de stock',
            'stock.adjust' => 'Effectuer les ajustements de stock',
            'asset.read' => 'Consulter le patrimoine global',
            'asset.read.own' => 'Consulter uniquement ses biens affectés',
            'asset.manage' => 'Créer et modifier les biens patrimoniaux',
            'asset.assign' => 'Affecter et restituer les biens',
            'maintenance.read' => 'Consulter ses incidents et opérations',
            'maintenance.read.all' => 'Consulter tous les incidents et opérations',
            'maintenance.manage' => 'Gérer les incidents et opérations de maintenance',
            'maintenance.report' => 'Signaler un incident sans administrer la maintenance',
            'procurement.read' => 'Consulter les approvisionnements',
            'procurement.manage' => 'Gérer les approvisionnements',
            'order.read' => 'Consulter les commandes',
            'order.manage' => 'Créer et gérer les commandes',
            'receiving.read' => 'Consulter les réceptions',
            'receiving.manage' => 'Droit métier de compatibilité pour les réceptions',
            'receiving.record' => 'Enregistrer une réception',
            'receiving.validate' => 'Valider une réception',
            'request.create' => 'Créer une demande personnelle',
            'request.update' => 'Modifier sa demande en brouillon ou retournée',
            'request.read' => 'Consulter ses propres demandes',
            'request.read.all' => 'Consulter toutes les demandes',
            'request.submit' => 'Soumettre sa propre demande',
            'request.update.any' => 'Modifier une demande appartenant à un tiers',
            'request.submit.any' => 'Soumettre une demande appartenant à un tiers',
            'request.approve' => 'Permission historique de validation de demande',
            'request.reject' => 'Permission historique de rejet de demande',
            'loan.read' => 'Consulter ses prêts autorisés',
            'loan.read.all' => 'Consulter tous les prêts',
            'loan.manage' => 'Créer et gérer les prêts et restitutions',
            'document.manage' => 'Déposer des documents pour les entités autorisées',
            'document.read.all' => 'Consulter et télécharger tous les documents',
            'document.upload.own.request' => 'Joindre un document à sa propre demande',
            'document.read.own.request' => 'Consulter les documents de ses propres demandes',
        ];
    }

    /** @return array<string,list<string>> rôle => permissions */
    public static function grants(): array
    {
        return [
            'Administrateur technique' => [
                'user.manage', 'role.manage', 'profile.update.self',
            ],
            'Représentant résident' => [
                'workflow.read.all', 'workflow.demande.validation_direction', 'audit.read', 'communication.use',
                'supplier.read', 'referential.read', 'inventory.read', 'inventory.read.all', 'stock.read', 'asset.read',
                'maintenance.read.all', 'procurement.read', 'order.read', 'receiving.read', 'request.read.all',
                'loan.read', 'loan.read.all', 'document.read.all', 'profile.update.self',
            ],
            'Directeur administratif et financier' => [
                'workflow.read.all', 'workflow.demande.validation_financiere', 'audit.read', 'communication.use',
                'supplier.read', 'referential.read', 'inventory.read', 'inventory.read.all', 'stock.read', 'asset.read',
                'maintenance.read.all', 'procurement.read', 'order.read', 'receiving.read', 'request.read.all',
                'loan.read', 'loan.read.all', 'document.read.all', 'profile.update.self',
            ],
            'Sous-directrice comptabilité matières et patrimoine' => [
                'workflow.manage', 'workflow.read.all', 'workflow.demande.validation_patrimoine', 'audit.read', 'communication.use',
                'supplier.read', 'supplier.manage', 'referential.read', 'referential.manage',
                'inventory.read', 'inventory.read.all', 'inventory.manage', 'inventory.campaign.close',
                'stock.read', 'stock.entry', 'stock.exit', 'stock.adjust',
                'asset.read', 'asset.manage', 'asset.assign',
                'maintenance.read', 'maintenance.read.all', 'maintenance.manage', 'maintenance.report',
                'procurement.read', 'procurement.manage', 'order.read', 'order.manage',
                'receiving.read', 'receiving.manage', 'receiving.validate',
                'request.read.all', 'loan.read', 'loan.read.all', 'loan.manage',
                'document.manage', 'document.read.all', 'profile.update.self',
            ],
            'Chef de service comptabilité matières et patrimoine' => [
                'workflow.read.all', 'workflow.demande.validation_service', 'communication.use',
                'supplier.read', 'referential.read', 'inventory.read', 'inventory.read.all', 'inventory.manage', 'inventory.scan.record',
                'stock.read', 'stock.entry', 'stock.exit',
                'asset.read', 'asset.manage', 'asset.assign',
                'maintenance.read', 'maintenance.read.all', 'maintenance.manage', 'maintenance.report',
                'procurement.read', 'procurement.manage', 'order.read', 'order.manage',
                'receiving.read', 'receiving.manage', 'receiving.record',
                'request.read.all', 'loan.read', 'loan.read.all', 'loan.manage',
                'document.manage', 'document.read.all', 'profile.update.self',
            ],
            'Requérant' => [
                'request.create', 'request.update', 'request.read', 'request.submit',
                'inventory.read', 'maintenance.read', 'maintenance.report', 'asset.read.own',
                'document.upload.own.request', 'document.read.own.request', 'communication.use', 'profile.update.self',
            ],
        ];
    }

    public static function permissionCandidates(string $permission): array
    {
        $candidates = [$permission];
        if (str_ends_with($permission, '.read')) {
            $globalRead = substr($permission, 0, -strlen('.read')).'.read.all';
            if (array_key_exists($globalRead, self::permissions())) {
                $candidates[] = $globalRead;
            }
        }
        return array_values(array_unique($candidates));
    }
}

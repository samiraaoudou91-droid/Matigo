<?php

declare(strict_types=1);

namespace App\Modules\Shared\Application;

/** Allowlist explicite des ressources exposées par l'API. Aucune table arbitraire n'est accessible. */
final class BusinessResourceCatalog
{
    public static function get(string $name): ?array
    {
        $catalog = [
            'categories' => [
                'table' => 'CATEGORIE', 'key' => 'id_categorie',
                'read' => 'inventory.read', 'create' => 'inventory.manage', 'update' => 'inventory.manage',
                'fields' => ['nom_categorie', 'description', 'type_gestion', 'statut'], 'filters' => ['statut'],
                'create_rules' => ['nom_categorie' => ['required','string','max:100','unique:CATEGORIE,nom_categorie'], 'description' => ['nullable','string','max:500'], 'type_gestion' => ['required','in:BIEN_DURABLE,CONSOMMABLE']],
                'update_rules' => ['nom_categorie' => ['sometimes','required','string','max:100'], 'description' => ['sometimes','nullable','string','max:500'], 'type_gestion' => ['sometimes','in:BIEN_DURABLE,CONSOMMABLE']],
                'search' => ['nom_categorie'],
            ],
            'articles' => [
                'table' => 'ARTICLE', 'key' => 'id_article',
                'read' => 'inventory.read', 'create' => 'inventory.manage', 'update' => 'inventory.manage',
                'fields' => ['reference_article','designation','description','unite_mesure','seuil_alert','statut','id_categorie'], 'filters' => ['statut'],
                'create_rules' => ['reference_article' => ['required','string','max:50'], 'designation' => ['required','string','max:150'], 'description' => ['nullable','string','max:500'], 'unite_mesure' => ['required','string','max:50'], 'seuil_alert' => ['sometimes','numeric','min:0'], 'id_categorie' => ['required','integer','exists:CATEGORIE,id_categorie']],
                'update_rules' => ['designation' => ['sometimes','required','string','max:150'], 'description' => ['sometimes','nullable','string','max:500'], 'unite_mesure' => ['sometimes','required','string','max:50'], 'seuil_alert' => ['sometimes','numeric','min:0']],
                'search' => ['reference_article','designation'],
            ],
            'fournisseurs' => [
                'table' => 'FOURNISSEUR', 'key' => 'id_fournisseur',
                'read' => 'supplier.read', 'create' => 'supplier.manage', 'update' => 'supplier.manage',
                'fields' => ['raison_sociale','nom_entreprise','adresse','telephone','email','statut'], 'filters' => ['statut'],
                'create_rules' => ['raison_sociale' => ['nullable','string','max:100'], 'nom_entreprise' => ['required','string','max:150'], 'adresse' => ['nullable','string','max:150'], 'telephone' => ['nullable','string','max:30'], 'email' => ['nullable','email','max:100']],
                'update_rules' => ['raison_sociale' => ['sometimes','nullable','string','max:100'], 'nom_entreprise' => ['sometimes','required','string','max:150'], 'adresse' => ['sometimes','nullable','string','max:150'], 'telephone' => ['sometimes','nullable','string','max:30'], 'email' => ['sometimes','nullable','email','max:100']],
                'search' => ['raison_sociale','nom_entreprise','email'],
            ],
            'biens' => [
                'table' => 'BIEN', 'key' => 'id_bien',
                'read' => 'asset.read', 'create' => 'asset.manage', 'update' => 'asset.manage',
                'fields' => ['code_inventaire','designation','marque','description','modele','numero_serie','date_acquisition','valeur_acquisition','etat_actuel','code_qr','date_mise_service','id_ligne_reception','id_article'], 'filters' => ['statut'],
                'create_rules' => ['code_inventaire' => ['required','string','max:60','unique:BIEN,code_inventaire'], 'designation' => ['required','string','max:150'], 'marque' => ['nullable','string','max:80'], 'description' => ['nullable','string'], 'modele' => ['nullable','string','max:80'], 'numero_serie' => ['nullable','string','max:100'], 'date_acquisition' => ['nullable','date'], 'valeur_acquisition' => ['nullable','numeric','min:0'], 'etat_actuel' => ['nullable','string','max:40'], 'code_qr' => ['nullable','string','max:255','unique:BIEN,code_qr'], 'date_mise_service' => ['nullable','date'], 'id_ligne_reception' => ['nullable','integer','exists:LIGNE_RECEPTION,id_ligne_reception'], 'id_article' => ['required','integer','exists:ARTICLE,id_article']],
                'update_rules' => ['designation' => ['sometimes','required','string','max:150'], 'marque' => ['sometimes','nullable','string','max:80'], 'description' => ['sometimes','nullable','string'], 'modele' => ['sometimes','nullable','string','max:80'], 'numero_serie' => ['sometimes','nullable','string','max:100'], 'etat_actuel' => ['sometimes','nullable','string','max:40']],
                'search' => ['code_inventaire','designation','numero_serie'],
            ],
            'incidents' => [
                'table' => 'INCIDENT', 'key' => 'id_incident',
                'read' => 'maintenance.read', 'create' => 'maintenance.manage', 'update' => 'maintenance.manage', 'owner' => 'id_user',
                'fields' => ['nature_incident','description','niveau_urgence','id_bien'], 'filters' => ['statut'],
                'create_rules' => ['nature_incident' => ['required','string','max:80'], 'description' => ['nullable','string'], 'niveau_urgence' => ['nullable','string','max:30'], 'id_bien' => ['nullable','integer','exists:BIEN,id_bien']],
                'update_rules' => ['description' => ['sometimes','nullable','string'], 'niveau_urgence' => ['sometimes','nullable','string','max:30']],
                'search' => ['nature_incident','description'],
            ],
            'campagnes-inventaire' => [
                'table' => 'CAMPAGNE_INVENTAIRE', 'key' => 'id_campagne',
                'read' => 'inventory.read', 'create' => 'inventory.manage', 'update' => 'inventory.manage', 'owner' => 'id_user',
                'fields' => ['date_debut','objectif','observation'], 'filters' => ['statut'],
                'create_rules' => ['date_debut' => ['required','date'], 'objectif' => ['nullable','string','max:250'], 'observation' => ['nullable','string']],
                'update_rules' => ['objectif' => ['sometimes','nullable','string','max:250'], 'observation' => ['sometimes','nullable','string']],
                'search' => ['objectif','statut'],
            ],
            'operations-maintenance' => [
                'table' => 'OPERATION_MAINTENANCE', 'key' => 'id_operation',
                'read' => 'maintenance.read', 'create' => 'maintenance.manage', 'update' => 'maintenance.manage', 'owner' => 'id_user',
                'fields' => ['date_planification','cout_estime','id_incident','id_resultat','id_categorie'], 'filters' => ['statut'],
                'create_rules' => ['date_planification' => ['required','date'], 'cout_estime' => ['nullable','numeric','min:0'], 'id_incident' => ['required_without:id_resultat','nullable','integer','exists:INCIDENT,id_incident'], 'id_resultat' => ['required_without:id_incident','nullable','integer','exists:RESULTAT_INVENTAIRE,id_resultat'], 'id_categorie' => ['required','integer','exists:CATEGORIE,id_categorie']],
                'update_rules' => ['cout_estime' => ['sometimes','nullable','numeric','min:0']],
                'search' => ['statut'],
            ],
        ];

        return $catalog[$name] ?? null;
    }

    public static function names(): array
    {
        return ['categories','articles','fournisseurs','biens','incidents','campagnes-inventaire','operations-maintenance'];
    }
}

-- Diagnostic uniquement : ce script ne modifie aucune donnée.
-- À exécuter sur une COPIE de la base avant la migration 000003.

-- 1. E-mails qui entreraient en conflit avec l'index unique insensible à la casse.
SELECT LOWER("email") AS email_normalise, COUNT(*) AS nombre
FROM "UTILISATEUR"
GROUP BY LOWER("email")
HAVING COUNT(*) > 1;

-- 2. Lignes où quantite_servie ne correspond pas au cumul du journal des sorties.
SELECT
    ld."id_ligne_demande",
    ld."quantite_servie" AS quantite_servie_enregistree,
    COALESCE(ms.total_servi, 0) AS quantite_servie_calculee
FROM "LIGNE_DEMANDE" ld
LEFT JOIN (
    SELECT "id_ligne_demande", SUM("quantite") AS total_servi
    FROM "MOUVEMENT_STOCK"
    WHERE "type_mouvement" = 'SORTIE_DEMANDE'
    GROUP BY "id_ligne_demande"
) ms ON ms."id_ligne_demande" = ld."id_ligne_demande"
WHERE ld."quantite_servie" <> COALESCE(ms.total_servi, 0);

-- 3. Actions de workflow dont l'étape appartient à une autre définition.
SELECT
    a."id_action",
    a."id_instance",
    i."id_workflow" AS workflow_instance,
    a."id_step",
    s."id_workflow" AS workflow_etape
FROM "MATIGO_WORKFLOW_ACTION" a
JOIN "MATIGO_WORKFLOW_INSTANCE" i ON i."id_instance" = a."id_instance"
JOIN "MATIGO_WORKFLOW_STEP" s ON s."id_step" = a."id_step"
WHERE i."id_workflow" <> s."id_workflow";

-- Jusqu'ici, l'ecran "Etat de la flotte" (Flotte::__construct()) ne verifiait que le role
-- de session ('Admin'/'super_admin'/'PDG' en dur), sans passer par le systeme de permissions :
-- un Admin n'avait donc aucun moyen d'accorder cet ecran a un chef d'escale, meme via
-- "Gerer les permissions". Remplace par la permission nommee Flotte_apercue (cf.
-- Permission::NOMS_PERMISSIONS_PAR_DEFAUT), desormais assignable comme n'importe quelle
-- autre permission. Ce backfill l'accorde retroactivement aux comptes Admin/super_admin/PDG
-- deja crees avant ce correctif, pour qu'ils ne perdent pas l'acces qu'ils avaient implicitement
-- (meme principe que ajout_salaires.sql pour Salaire_apercu).
--
-- A executer une seule fois.

INSERT INTO permision (nom_permission)
SELECT 'Flotte_apercue' WHERE NOT EXISTS (
    SELECT 1 FROM permision WHERE nom_permission = 'Flotte_apercue'
);

INSERT INTO user_permission (user_id, permission_id)
SELECT u.idUser, p.id_permision
FROM utilisateur u
JOIN permision p ON p.nom_permission = 'Flotte_apercue'
WHERE u.droit IN ('Admin', 'super_admin', 'PDG')
AND NOT EXISTS (
    SELECT 1 FROM user_permission up
    WHERE up.user_id = u.idUser AND up.permission_id = p.id_permision
);

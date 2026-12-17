-- Module "Compte rendu journalier des departs" (cf. app/controllers/admin/Comptes_rendus.php).
--
-- Module volontairement independant : il ne lit ni n'ecrit aucune autre table metier
-- (caisse, depense, billets, banque...). Tout est saisi a la main dans le formulaire, car
-- la compagnie peut produire ses comptes rendus avant meme d'utiliser le reste de
-- l'application. Le detail (bus -> points d'embarquement -> lignes de billets / depenses)
-- est stocke en JSON dans la colonne contenu ; les totaux sont recalcules cote serveur a
-- chaque enregistrement et recopies dans des colonnes pour la liste et la reprise du solde.
--
-- A executer une seule fois.

CREATE TABLE IF NOT EXISTS compte_rendu_journalier (
    id_compte_rendu INT(11) NOT NULL AUTO_INCREMENT,
    id_compagnie    INT(11) NOT NULL,
    date_rapport    DATE NOT NULL,
    ville_depart    VARCHAR(120) NOT NULL DEFAULT '',
    destinations    VARCHAR(255) NOT NULL DEFAULT '',
    redige_par      VARCHAR(150) NOT NULL DEFAULT '',
    pour_compte_de  VARCHAR(150) NOT NULL DEFAULT '',
    ancien_solde    BIGINT NOT NULL DEFAULT 0,
    contenu         LONGTEXT NOT NULL,
    total_recettes  BIGINT NOT NULL DEFAULT 0,
    total_depenses  BIGINT NOT NULL DEFAULT 0,
    benefice        BIGINT NOT NULL DEFAULT 0,
    nouveau_solde   BIGINT NOT NULL DEFAULT 0,
    cree_par        INT(11) NULL DEFAULT NULL,
    date_creation   DATETIME NOT NULL,
    modifie_par     INT(11) NULL DEFAULT NULL,
    date_modification DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id_compte_rendu),
    KEY idx_crj_compagnie_date (id_compagnie, date_rapport)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Permission (cf. Permission::NOMS_PERMISSIONS_PAR_DEFAUT) + attribution retroactive aux
-- comptes Admin/super_admin/PDG deja crees (meme principe que ajout_flotte_apercue_permission.sql).
-- Le PDG reste en lecture seule (liste + PDF) via le verrou central App::isEcritureBloqueePourPDG().
INSERT INTO permision (nom_permission)
SELECT 'CompteRendu_gestion' WHERE NOT EXISTS (
    SELECT 1 FROM permision WHERE nom_permission = 'CompteRendu_gestion'
);

INSERT INTO user_permission (user_id, permission_id)
SELECT u.idUser, p.id_permision
FROM utilisateur u
JOIN permision p ON p.nom_permission = 'CompteRendu_gestion'
WHERE u.droit IN ('Admin', 'super_admin', 'PDG')
AND NOT EXISTS (
    SELECT 1 FROM user_permission up
    WHERE up.user_id = u.idUser AND up.permission_id = p.id_permision
);

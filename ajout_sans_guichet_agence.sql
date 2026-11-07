-- Permet de declarer une agence "sans guichet" : une localite desservie par un trajet
-- (vente de billets depuis une vraie gare vers cet endroit, et retour) mais sans agent
-- ni compte utilisateur sur place. Les ventes du retour y sont faites a la main par le
-- gerant local sur le modele papier du Bordereau d'escale (cf. ajout_bordereau_escale.sql),
-- puis ressaisies au retour du car dans une vraie gare. Cette agence reste une ligne
-- `agence` normale (le trajet, la vente, le suivi du car fonctionnent sans modification) ;
-- seul ce drapeau change, pour l'exclure des ecrans qui supposent un agent sur place
-- (creation de compte utilisateur rattache a une gare).
--
-- A executer une seule fois.

ALTER TABLE `agence`
  ADD COLUMN IF NOT EXISTS `sans_guichet` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`;

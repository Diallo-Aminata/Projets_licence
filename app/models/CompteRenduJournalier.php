<?php
/**
 * Compte rendu journalier des departs (module independant, cf. ajout_compte_rendu_journalier.sql).
 *
 * Structure du contenu (JSON) :
 *   bus[] = {
 *     nom,
 *     points[] = {
 *       nom,
 *       lignes[]   = { libelle, places, prix, montant },   // montant saisi ou places x prix
 *       bagages,                                            // montant des bagages du point
 *       depenses[] = { categorie, libelle, montant },       // ration, pourcentage...
 *     },
 *     depenses[] = { categorie, libelle, montant },         // carburant, frais de route...
 *   }
 *
 * Tous les totaux sont recalcules ici (jamais repris du navigateur).
 */
class CompteRenduJournalier extends Model
{
    public const CATEGORIES = [
        'carburant'   => 'Carburant',
        'frais_route' => 'Frais de route',
        'pourcentage' => 'Pourcentage / Commission',
        'ration'      => 'Ration',
        'lavage'      => 'Lavage',
        'autre'       => 'Autre',
    ];

    private const MAX_BUS = 30;
    private const MAX_POINTS = 30;
    private const MAX_LIGNES = 60;
    private const MAX_MONTANT = 100000000000; // garde-fou contre une saisie aberrante

    // ---------------------------------------------------------------- lecture

    public function getListe(?string $dateDebut = null, ?string $dateFin = null): array
    {
        $sql = "SELECT id_compte_rendu, date_rapport, ville_depart, destinations, redige_par,
                       total_recettes, total_depenses, benefice, nouveau_solde, contenu
                FROM compte_rendu_journalier
                WHERE id_compagnie = :ic";
        $params = [':ic' => (int)($_SESSION['id_compagnie'] ?? 0)];

        if ($dateDebut) {
            $sql .= " AND date_rapport >= :debut";
            $params[':debut'] = $dateDebut;
        }
        if ($dateFin) {
            $sql .= " AND date_rapport <= :fin";
            $params[':fin'] = $dateFin;
        }
        $sql .= " ORDER BY date_rapport DESC, id_compte_rendu DESC";

        $lignes = $this->fetchAll($sql, $params);
        foreach ($lignes as &$ligne) {
            $contenu = json_decode($ligne['contenu'] ?? '', true);
            $ligne['nb_bus'] = is_array($contenu['bus'] ?? null) ? count($contenu['bus']) : 0;
            unset($ligne['contenu']);
        }
        return $lignes;
    }

    // Toujours limite a la compagnie de la session (pas d'acces par id d'une autre compagnie).
    public function getById($id)
    {
        $ligne = $this->fetchOne(
            "SELECT * FROM compte_rendu_journalier WHERE id_compte_rendu = :id AND id_compagnie = :ic",
            [':id' => (int)$id, ':ic' => (int)($_SESSION['id_compagnie'] ?? 0)]
        );
        if (!$ligne) {
            return false;
        }
        $ligne['contenu'] = self::normaliserContenu(json_decode($ligne['contenu'] ?? '', true));
        return $ligne;
    }

    // Dernier compte rendu de la compagnie (pour reprendre l'ancien solde et la structure).
    public function getDernier(?int $saufId = null)
    {
        $sql = "SELECT * FROM compte_rendu_journalier WHERE id_compagnie = :ic";
        $params = [':ic' => (int)($_SESSION['id_compagnie'] ?? 0)];
        if ($saufId) {
            $sql .= " AND id_compte_rendu <> :sauf";
            $params[':sauf'] = $saufId;
        }
        $sql .= " ORDER BY date_rapport DESC, id_compte_rendu DESC LIMIT 1";

        $ligne = $this->fetchOne($sql, $params);
        if (!$ligne) {
            return false;
        }
        $ligne['contenu'] = self::normaliserContenu(json_decode($ligne['contenu'] ?? '', true));
        return $ligne;
    }

    public function getCompagnie(): array
    {
        $ligne = $this->fetchOne(
            "SELECT nom_compagnie, libele, slogant, logo FROM compagnie WHERE id_compagnie = :ic",
            [':ic' => (int)($_SESSION['id_compagnie'] ?? 0)]
        );
        return $ligne ?: [];
    }

    // ---------------------------------------------------------------- ecriture

    /**
     * Cree (id null) ou met a jour un compte rendu. $entete vient deja nettoye par
     * normaliserEntete(), $contenu par normaliserContenu().
     * Retourne l'id enregistre, ou false si l'id a modifier n'appartient pas a la compagnie.
     */
    public function enregistrer(?int $id, array $entete, array $contenu)
    {
        $calcul = self::calculer($contenu, $entete['ancien_solde']);
        $params = [
            ':date'        => $entete['date_rapport'],
            ':ville'       => $entete['ville_depart'],
            ':dest'        => $entete['destinations'],
            ':redige'      => $entete['redige_par'],
            ':pour'        => $entete['pour_compte_de'],
            ':ancien'      => $entete['ancien_solde'],
            ':contenu'     => json_encode($contenu, JSON_UNESCAPED_UNICODE),
            ':recettes'    => $calcul['total_recettes'],
            ':depenses'    => $calcul['total_depenses'],
            ':benefice'    => $calcul['benefice'],
            ':nouveau'     => $calcul['nouveau_solde'],
            ':user'        => $_SESSION['id_utilisateur'] ?? null,
            ':ic'          => (int)($_SESSION['id_compagnie'] ?? 0),
        ];

        if ($id) {
            if (!$this->getById($id)) {
                return false;
            }
            $params[':id'] = $id;
            $this->insertion_update_simples(
                "UPDATE compte_rendu_journalier SET
                    date_rapport = :date, ville_depart = :ville, destinations = :dest,
                    redige_par = :redige, pour_compte_de = :pour, ancien_solde = :ancien,
                    contenu = :contenu, total_recettes = :recettes, total_depenses = :depenses,
                    benefice = :benefice, nouveau_solde = :nouveau,
                    modifie_par = :user, date_modification = NOW()
                 WHERE id_compte_rendu = :id AND id_compagnie = :ic",
                $params
            );
            return $id;
        }

        return (int)$this->insertion_update_simple(
            "INSERT INTO compte_rendu_journalier
                (id_compagnie, date_rapport, ville_depart, destinations, redige_par, pour_compte_de,
                 ancien_solde, contenu, total_recettes, total_depenses, benefice, nouveau_solde,
                 cree_par, date_creation)
             VALUES
                (:ic, :date, :ville, :dest, :redige, :pour,
                 :ancien, :contenu, :recettes, :depenses, :benefice, :nouveau,
                 :user, NOW())",
            $params
        );
    }

    public function supprimer($id): bool
    {
        $q = $this->insertion_update_simples(
            "DELETE FROM compte_rendu_journalier WHERE id_compte_rendu = :id AND id_compagnie = :ic",
            [':id' => (int)$id, ':ic' => (int)($_SESSION['id_compagnie'] ?? 0)]
        );
        return $q->rowCount() > 0;
    }

    // ---------------------------------------------------------------- nettoyage

    public static function normaliserEntete(array $post): array
    {
        $date = (string)($post['date_rapport'] ?? '');
        $d = DateTime::createFromFormat('Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date) {
            $date = '';
        }

        return [
            'date_rapport'   => $date,
            'ville_depart'   => self::texte($post['ville_depart'] ?? '', 120),
            'destinations'   => self::texte($post['destinations'] ?? '', 255),
            'redige_par'     => self::texte($post['redige_par'] ?? '', 150),
            'pour_compte_de' => self::texte($post['pour_compte_de'] ?? '', 150),
            'ancien_solde'   => self::montant($post['ancien_solde'] ?? 0, true),
        ];
    }

    // Ne garde que les champs attendus, avec les bons types ; retire les elements vides.
    public static function normaliserContenu($brut): array
    {
        $resultat = ['bus' => []];
        if (!is_array($brut) || !is_array($brut['bus'] ?? null)) {
            return $resultat;
        }

        foreach (array_slice($brut['bus'], 0, self::MAX_BUS) as $bus) {
            if (!is_array($bus)) {
                continue;
            }
            $points = [];
            foreach (array_slice(is_array($bus['points'] ?? null) ? $bus['points'] : [], 0, self::MAX_POINTS) as $point) {
                if (!is_array($point)) {
                    continue;
                }
                $lignes = [];
                foreach (array_slice(is_array($point['lignes'] ?? null) ? $point['lignes'] : [], 0, self::MAX_LIGNES) as $l) {
                    if (!is_array($l)) {
                        continue;
                    }
                    $ligne = [
                        'libelle' => self::texte($l['libelle'] ?? '', 150),
                        'places'  => min(self::montant($l['places'] ?? 0), 100000),
                        'prix'    => self::montant($l['prix'] ?? 0),
                        'montant' => self::montant($l['montant'] ?? 0),
                    ];
                    if ($ligne['libelle'] === '' && !$ligne['places'] && !$ligne['prix'] && !$ligne['montant']) {
                        continue;
                    }
                    $lignes[] = $ligne;
                }
                $nouveauPoint = [
                    'nom'      => self::texte($point['nom'] ?? '', 150),
                    'lignes'   => $lignes,
                    'bagages'  => self::montant($point['bagages'] ?? 0),
                    'depenses' => self::normaliserDepenses($point['depenses'] ?? []),
                ];
                if ($nouveauPoint['nom'] === '' && !$lignes && !$nouveauPoint['bagages'] && !$nouveauPoint['depenses']) {
                    continue;
                }
                $points[] = $nouveauPoint;
            }

            $nouveauBus = [
                'nom'      => self::texte($bus['nom'] ?? '', 100),
                'points'   => $points,
                'depenses' => self::normaliserDepenses($bus['depenses'] ?? []),
            ];
            if ($nouveauBus['nom'] === '' && !$points && !$nouveauBus['depenses']) {
                continue;
            }
            $resultat['bus'][] = $nouveauBus;
        }

        return $resultat;
    }

    private static function normaliserDepenses($brut): array
    {
        $depenses = [];
        foreach (array_slice(is_array($brut) ? $brut : [], 0, self::MAX_LIGNES) as $d) {
            if (!is_array($d)) {
                continue;
            }
            $categorie = (string)($d['categorie'] ?? 'autre');
            $depense = [
                'categorie' => array_key_exists($categorie, self::CATEGORIES) ? $categorie : 'autre',
                'libelle'   => self::texte($d['libelle'] ?? '', 150),
                'montant'   => self::montant($d['montant'] ?? 0),
            ];
            if ($depense['libelle'] === '' && !$depense['montant']) {
                continue;
            }
            $depenses[] = $depense;
        }
        return $depenses;
    }

    private static function texte($valeur, int $max): string
    {
        $valeur = trim(preg_replace('/\s+/u', ' ', (string)$valeur));
        return mb_substr($valeur, 0, $max);
    }

    // Accepte "56.500", "56 500", "56500f"... ; entier positif (ou signe si $signe).
    private static function montant($valeur, bool $signe = false): int
    {
        if (is_int($valeur) || is_float($valeur)) {
            $n = (int)round($valeur);
        } else {
            $texte = (string)$valeur;
            $negatif = $signe && preg_match('/^\s*-/', $texte);
            $chiffres = preg_replace('/\D/', '', $texte);
            $n = $chiffres === '' ? 0 : (int)substr($chiffres, 0, 12);
            if ($negatif) {
                $n = -$n;
            }
        }
        if (!$signe && $n < 0) {
            $n = 0;
        }
        return max(-self::MAX_MONTANT, min(self::MAX_MONTANT, $n));
    }

    // ---------------------------------------------------------------- calculs

    public static function montantLigne(array $ligne): int
    {
        if ($ligne['montant'] > 0) {
            return $ligne['montant'];
        }
        return $ligne['places'] * $ligne['prix'];
    }

    /**
     * Calcule tous les sous-totaux. Le contenu doit deja etre normalise.
     * Retourne le detail par bus/point (pour le PDF) et le bilan du jour.
     */
    public static function calculer(array $contenu, int $ancienSolde = 0): array
    {
        $bilan = [
            'bus'            => [],
            'places'         => 0,
            'total_billets'  => 0,
            'total_bagages'  => 0,
            'total_recettes' => 0,
            'carburant'      => 0,
            'frais_route'    => 0,
            'autres'         => 0,
            'total_depenses' => 0,
            'benefice'       => 0,
            'ancien_solde'   => $ancienSolde,
            'nouveau_solde'  => $ancienSolde,
        ];

        $ajouterDepense = function (array $d) use (&$bilan) {
            if ($d['categorie'] === 'carburant') {
                $bilan['carburant'] += $d['montant'];
            } elseif ($d['categorie'] === 'frais_route') {
                $bilan['frais_route'] += $d['montant'];
            } else {
                $bilan['autres'] += $d['montant'];
            }
        };

        foreach ($contenu['bus'] as $bus) {
            $detailBus = ['nom' => $bus['nom'], 'points' => [], 'places' => 0, 'recettes' => 0,
                          'depenses_points' => 0, 'depenses_bus' => 0, 'resultat' => 0];

            foreach ($bus['points'] as $point) {
                $places = 0;
                $billets = 0;
                foreach ($point['lignes'] as $ligne) {
                    $places += $ligne['places'];
                    $billets += self::montantLigne($ligne);
                }
                $depenses = 0;
                foreach ($point['depenses'] as $d) {
                    $depenses += $d['montant'];
                    $ajouterDepense($d);
                }
                $recettes = $billets + $point['bagages'];

                $detailBus['points'][] = [
                    'places' => $places, 'billets' => $billets, 'recettes' => $recettes,
                    'depenses' => $depenses, 'resultat' => $recettes - $depenses,
                ];
                $detailBus['places'] += $places;
                $detailBus['recettes'] += $recettes;
                $detailBus['depenses_points'] += $depenses;

                $bilan['places'] += $places;
                $bilan['total_billets'] += $billets;
                $bilan['total_bagages'] += $point['bagages'];
            }

            foreach ($bus['depenses'] as $d) {
                $detailBus['depenses_bus'] += $d['montant'];
                $ajouterDepense($d);
            }

            $detailBus['depenses'] = $detailBus['depenses_points'] + $detailBus['depenses_bus'];
            $detailBus['resultat'] = $detailBus['recettes'] - $detailBus['depenses'];
            $bilan['bus'][] = $detailBus;
        }

        $bilan['total_recettes'] = $bilan['total_billets'] + $bilan['total_bagages'];
        $bilan['total_depenses'] = $bilan['carburant'] + $bilan['frais_route'] + $bilan['autres'];
        $bilan['benefice'] = $bilan['total_recettes'] - $bilan['total_depenses'];
        $bilan['nouveau_solde'] = $ancienSolde + $bilan['benefice'];

        return $bilan;
    }

    // 56500 -> "56.500 F" (format des comptes rendus manuscrits de la compagnie)
    public static function f($montant): string
    {
        return number_format((int)$montant, 0, ',', '.') . ' F';
    }
}

<?php
/**
 * PDF A4 du compte rendu journalier (Comptes_rendus::pdf()).
 * Variables : $compteRendu (contenu normalise), $bilan (CompteRenduJournalier::calculer()),
 *             $compagnie, $categories.
 *
 * Mise en page "tableau" : chaque bus est un tableau quadrille avec une ligne de titre
 * coloree, une ligne d'en-tete de colonnes, puis une ligne de section par point
 * d'embarquement.
 */
$h = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$f = function ($v) { return CompteRenduJournalier::f($v); };

$jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$mois = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$ts = strtotime($compteRendu['date_rapport']);
$dateLongue = $jours[(int)date('w', $ts)] . ' ' . (int)date('j', $ts) . ' ' . $mois[(int)date('n', $ts)] . ' ' . date('Y', $ts);

$nomCompagnie = $compagnie['nom_compagnie'] ?? '';
$logoPath = !empty($compagnie['logo']) ? ROOT . '/public/images/logos/' . $compagnie['logo'] : null;
$afficherLogo = $logoPath && is_file($logoPath) && extension_loaded('gd');

$busListe = $compteRendu['contenu']['bus'];
$nomsBus = array_values(array_filter(array_map(function ($b) { return $b['nom']; }, $busListe)));
$libelleDepense = function ($d) use ($categories, $h) {
    return $h($d['libelle'] !== '' ? $d['libelle'] : $categories[$d['categorie']]);
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 13mm 12mm 17mm 12mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111827; margin: 0; }

    .footer { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 7px; color: #6b7280;
              border-top: 0.5px solid #9ca3af; padding-top: 2px; }

    table { border-collapse: collapse; width: 100%; }
    .num { text-align: right; white-space: nowrap; }
    .centre { text-align: center; }

    /* En-tete du document */
    .entete td { vertical-align: middle; }
    .entete img { max-height: 48px; max-width: 90px; }
    .nom-compagnie { font-size: 15px; font-weight: bold; color: #0f3b5e; text-transform: uppercase; }
    .slogan { font-size: 7.5px; color: #6b7280; }
    .titre-doc { font-size: 13px; font-weight: bold; color: #0f3b5e; }
    .date-doc { font-size: 9.5px; font-weight: bold; color: #15803d; }
    .filet { border-bottom: 2px solid #0f3b5e; margin: 6px 0 8px; }

    /* Tableau quadrille commun */
    table.grille { margin-bottom: 8px; }
    table.grille th, table.grille td { border: 0.6px solid #9ca3af; padding: 3px 6px; }
    table.grille th { font-weight: bold; }

    /* Lignes de titre / en-tete colorees */
    tr.titre th   { background: #15803d; color: #fff; font-size: 10.5px; text-align: left; padding: 5px 6px; }
    tr.titre th .info { font-size: 8px; font-weight: normal; float: right; }
    tr.colonnes th { background: #0f3b5e; color: #fff; font-size: 8px; text-transform: uppercase; text-align: left; }
    tr.colonnes th.num { text-align: right; }
    tr.section td  { background: #e5e7eb; font-weight: bold; text-transform: uppercase; font-size: 8.5px; }
    tr.section-dep td { background: #fee2e2; color: #991b1b; font-weight: bold; text-transform: uppercase; font-size: 8.5px; }

    tr.total-recette td { background: #e0f2fe; color: #075985; font-weight: bold; }
    tr.depense td.num { color: #b91c1c; }
    tr.reste td { font-weight: bold; background: #f9fafb; }

    tr.synthese td { font-weight: bold; background: #f3f4f6; }
    tr.benefice td { font-weight: bold; font-size: 10px; background: #dcfce7; color: #14532d; }
    tr.reliquat td { font-weight: bold; font-size: 10px; background: #fee2e2; color: #7f1d1d; }

    tr.total td { font-weight: bold; background: #f3f4f6; }

    .bleu { color: #075985; }
    .rouge { color: #b91c1c; }
    .vert { color: #15803d; }

    h2.section { font-size: 11px; color: #0f3b5e; text-transform: uppercase; margin: 8px 0 5px; }

    .signature { margin-top: 8px; page-break-inside: avoid; }
    .signature td { vertical-align: top; }
    .signature .bloc { text-align: center; color: #0f3b5e; }
    .signature .ligne-sign { margin-top: 24px; border-top: 0.6px solid #6b7280; width: 70%; margin-left: 15%; }
</style>
</head>
<body>

<div class="footer"><?= $h($nomCompagnie) ?> — Compte rendu du <?= date('d/m/Y', $ts) ?></div>

<!-- En-tete -->
<table class="entete">
    <tr>
        <?php if ($afficherLogo): ?>
            <td style="width:96px"><img src="file://<?= $h(realpath($logoPath)) ?>" alt=""></td>
        <?php endif; ?>
        <td>
            <div class="nom-compagnie"><?= $h($nomCompagnie) ?></div>
            <?php if (!empty($compagnie['slogant'])): ?><div class="slogan"><?= $h($compagnie['slogant']) ?></div><?php endif; ?>
        </td>
        <td class="num">
            <div class="titre-doc">COMPTE RENDU DES DÉPARTS</div>
            <div class="date-doc"><?= $h(ucfirst($dateLongue)) ?></div>
        </td>
    </tr>
</table>
<div class="filet"></div>

<!-- Informations generales -->
<table class="grille">
    <tr class="colonnes">
        <th style="width:16%">Date</th>
        <th style="width:18%">Départ</th>
        <th>Destinations</th>
        <th>Bus</th>
        <th class="num" style="width:12%">Places</th>
    </tr>
    <tr>
        <td><?= date('d/m/Y', $ts) ?></td>
        <td><?= $h($compteRendu['ville_depart'] !== '' ? mb_strtoupper($compteRendu['ville_depart']) : '—') ?></td>
        <td><?= $h($compteRendu['destinations'] !== '' ? $compteRendu['destinations'] : '—') ?></td>
        <td><?= $nomsBus ? $h(implode(', ', $nomsBus)) : count($busListe) ?></td>
        <td class="num"><?= (int)$bilan['places'] ?></td>
    </tr>
</table>

<?php foreach ($busListe as $bi => $bus): $db = $bilan['bus'][$bi]; ?>
<!-- Un bus reste entier sur une page s'il y tient (sinon Dompdf le coupe en repetant l'en-tete) -->
<table class="grille" style="page-break-inside: avoid">
    <thead>
        <tr class="titre">
            <th colspan="4">
                <span class="info"><?= (int)$db['places'] ?> places · <?= count($bus['points']) ?> point(s) d'embarquement</span>
                <?= $h($bus['nom'] !== '' ? mb_strtoupper($bus['nom']) : 'BUS ' . ($bi + 1)) ?>
            </th>
        </tr>
        <tr class="colonnes">
            <th>Désignation</th>
            <th class="num" style="width:11%">Places</th>
            <th class="num" style="width:17%">Prix unitaire</th>
            <th class="num" style="width:19%">Montant</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($bus['points'] as $pi => $point): $dp = $db['points'][$pi]; ?>
            <tr class="section">
                <td colspan="4"><?= $h($point['nom'] !== '' ? $point['nom'] : 'Point ' . ($pi + 1)) ?> — <?= (int)$dp['places'] ?> places</td>
            </tr>
            <?php foreach ($point['lignes'] as $ligne): ?>
                <tr>
                    <td><?= $h($ligne['libelle']) ?></td>
                    <td class="num"><?= $ligne['places'] ? (int)$ligne['places'] : '' ?></td>
                    <td class="num"><?= $ligne['prix'] ? $f($ligne['prix']) : '' ?></td>
                    <td class="num"><?= $f(CompteRenduJournalier::montantLigne($ligne)) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($point['bagages']): ?>
                <tr><td>Bagages</td><td></td><td></td><td class="num"><?= $f($point['bagages']) ?></td></tr>
            <?php endif; ?>
            <tr class="total-recette">
                <td colspan="3">Total <?= $point['bagages'] ? 'des billets et bagages' : 'des billets' ?></td>
                <td class="num"><?= $f($dp['recettes']) ?></td>
            </tr>
            <?php foreach ($point['depenses'] as $d): ?>
                <tr class="depense">
                    <td colspan="3">Dépense : <?= $libelleDepense($d) ?></td>
                    <td class="num">− <?= $f($d['montant']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($point['depenses']): ?>
                <tr class="reste">
                    <td colspan="3">Reste du point</td>
                    <td class="num <?= $dp['resultat'] >= 0 ? 'bleu' : 'rouge' ?>"><?= $f($dp['resultat']) ?></td>
                </tr>
            <?php endif; ?>
        <?php endforeach; ?>

        <?php if ($bus['depenses']): ?>
            <tr class="section-dep"><td colspan="4">Dépenses du bus</td></tr>
            <?php foreach ($bus['depenses'] as $d): ?>
                <tr class="depense">
                    <td colspan="3"><?= $libelleDepense($d) ?></td>
                    <td class="num">− <?= $f($d['montant']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>

        <tr class="synthese">
            <td colspan="3">Total des recettes</td>
            <td class="num bleu"><?= $f($db['recettes']) ?></td>
        </tr>
        <tr class="synthese">
            <td colspan="3">Total des dépenses</td>
            <td class="num rouge"><?= $f($db['depenses']) ?></td>
        </tr>
        <tr class="<?= $db['resultat'] >= 0 ? 'benefice' : 'reliquat' ?>">
            <td colspan="3"><?= $db['resultat'] >= 0 ? 'Bénéfice du bus' : 'Reliquat du bus' ?></td>
            <td class="num"><?= $f($db['resultat']) ?></td>
        </tr>
    </tbody>
</table>
<?php endforeach; ?>

<!-- Bilan du jour -->
<div style="page-break-inside: avoid">
    <h2 class="section">Bilan du jour</h2>
    <table class="grille">
        <thead>
            <tr class="colonnes">
                <th>Bus</th>
                <th class="num" style="width:11%">Places</th>
                <th class="num" style="width:19%">Recettes</th>
                <th class="num" style="width:19%">Dépenses</th>
                <th class="num" style="width:19%">Résultat</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bilan['bus'] as $bi => $db): ?>
                <tr>
                    <td><?= $h($busListe[$bi]['nom'] !== '' ? $busListe[$bi]['nom'] : 'Bus ' . ($bi + 1)) ?></td>
                    <td class="num"><?= (int)$db['places'] ?></td>
                    <td class="num bleu"><?= $f($db['recettes']) ?></td>
                    <td class="num rouge"><?= $f($db['depenses']) ?></td>
                    <td class="num <?= $db['resultat'] >= 0 ? 'vert' : 'rouge' ?>"><b><?= $f($db['resultat']) ?></b></td>
                </tr>
            <?php endforeach; ?>
            <tr class="total">
                <td>TOTAL</td>
                <td class="num"><?= (int)$bilan['places'] ?></td>
                <td class="num bleu"><?= $f($bilan['total_recettes']) ?></td>
                <td class="num rouge"><?= $f($bilan['total_depenses']) ?></td>
                <td class="num <?= $bilan['benefice'] >= 0 ? 'vert' : 'rouge' ?>"><?= $f($bilan['benefice']) ?></td>
            </tr>
        </tbody>
    </table>

    <table style="width:100%">
        <tr>
            <!-- Recapitulatif -->
            <td style="width:52%; vertical-align:top; padding-right:6px">
                <table class="grille">
                    <tr class="colonnes"><th>Récapitulatif</th><th class="num" style="width:40%">Montant</th></tr>
                    <tr><td>Total billets<?= $bilan['total_bagages'] ? ' + bagages' : '' ?></td><td class="num bleu"><b><?= $f($bilan['total_recettes']) ?></b></td></tr>
                    <?php if ($bilan['total_bagages']): ?>
                        <tr><td>&nbsp;&nbsp;dont bagages</td><td class="num"><?= $f($bilan['total_bagages']) ?></td></tr>
                    <?php endif; ?>
                    <tr><td>Carburant total</td><td class="num"><?= $f($bilan['carburant']) ?></td></tr>
                    <tr><td>Frais de route total</td><td class="num"><?= $f($bilan['frais_route']) ?></td></tr>
                    <tr><td>Autres dépenses</td><td class="num"><?= $f($bilan['autres']) ?></td></tr>
                    <tr class="total"><td>Dépenses totales</td><td class="num rouge"><?= $f($bilan['total_depenses']) ?></td></tr>
                    <tr class="<?= $bilan['benefice'] >= 0 ? 'benefice' : 'reliquat' ?>">
                        <td><?= $bilan['benefice'] >= 0 ? 'BÉNÉFICE DU JOUR' : 'PERTE DU JOUR' ?></td>
                        <td class="num"><?= $f($bilan['benefice']) ?></td>
                    </tr>
                </table>
            </td>
            <!-- Compte de la societe -->
            <td style="width:48%; vertical-align:top; padding-left:6px">
                <table class="grille">
                    <tr class="colonnes"><th>Compte de la société</th><th class="num" style="width:45%">Montant</th></tr>
                    <tr><td>Ancien solde</td><td class="num"><?= $f($compteRendu['ancien_solde']) ?></td></tr>
                    <tr>
                        <td><?= $bilan['benefice'] >= 0 ? '+ Bénéfice du jour' : '− Perte du jour' ?></td>
                        <td class="num <?= $bilan['benefice'] >= 0 ? 'vert' : 'rouge' ?>"><?= $f($bilan['benefice']) ?></td>
                    </tr>
                    <tr class="total" style="font-size:10.5px">
                        <td style="background:#0f3b5e; color:#fff">NOUVEAU SOLDE</td>
                        <td class="num" style="background:#0f3b5e; color:#fff"><?= $f($bilan['nouveau_solde']) ?></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</div>

<!-- Signature -->
<table class="signature">
    <tr>
        <td style="width:50%"></td>
        <td class="bloc">
            <?php if ($compteRendu['ville_depart'] !== ''): ?>
                Fait à <?= $h($compteRendu['ville_depart']) ?>, le <?= date('d/m/Y', $ts) ?><br>
            <?php endif; ?>
            <?php if ($compteRendu['redige_par'] !== '' || $compteRendu['pour_compte_de'] !== ''): ?>
                <b>
                    <?= $compteRendu['redige_par'] !== '' ? 'Par ' . $h($compteRendu['redige_par']) : '' ?>
                    <?= $compteRendu['pour_compte_de'] !== '' ? ' pour ' . $h($compteRendu['pour_compte_de']) : '' ?>
                </b>
            <?php endif; ?>
            <div class="ligne-sign"></div>
            <span style="font-size:7px; color:#6b7280">Signature</span>
        </td>
    </tr>
</table>

</body>
</html>

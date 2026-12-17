<?php
$cr = $compteRendu;
$estModification = !empty($cr['id_compte_rendu']);
$donneesJs = [
    'contenu'    => $cr['contenu'],
    'dernier'    => $dernier ? $dernier['contenu'] : null,
    'categories' => $categories,
];
?>
<?php $this->view('admin/partials/header') ?>

<style>
    .cr-bus { border: 1px solid #cfe3d6; border-left: 5px solid #16a34a; border-radius: 10px; background: #fff; }
    .cr-bus-header { background: #f0fdf4; border-radius: 10px 10px 0 0; }
    .cr-point { border: 1px dashed #c7d2fe; border-radius: 8px; background: #fafbff; }
    .cr-sub { font-size: .78rem; text-transform: uppercase; letter-spacing: .04em; color: #64748b; font-weight: 600; }
    .cr-table td, .cr-table th { padding: .3rem .35rem; vertical-align: middle; }
    .cr-table input, .cr-table select { min-width: 70px; }
    .cr-montant { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .cr-recette { color: #0284c7; }
    .cr-depense { color: #dc2626; }
    .cr-benef { color: #16a34a; }
    .cr-bilan { position: sticky; top: 80px; }
    .cr-bilan .ligne { display: flex; justify-content: space-between; padding: .3rem 0; border-bottom: 1px dotted #e2e8f0; }
    .cr-bilan .ligne:last-child { border-bottom: 0; }
    .cr-total-grand { font-size: 1.35rem; font-weight: 700; }
</style>

<body>
    <div class="wrapper">
        <?php $this->view('admin/partials/navbar') ?>
        <?php $this->view('admin/partials/sidebar') ?>

        <main class="page-content">
            <div class="page-breadcrumb d-flex flex-wrap align-items-center mb-3">
                <div class="breadcrumb-title pe-3">Rapports</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><a href="javascript:;"><i class="bx bx-home-alt"></i></a></li>
                            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/Comptes_rendus">Comptes rendus</a></li>
                            <li class="breadcrumb-item active" aria-current="page"><?= $estModification ? 'Modifier' : 'Nouveau' ?></li>
                        </ol>
                    </nav>
                </div>
                <div class="ms-auto">
                    <a href="<?= BASE_URL ?>/admin/Comptes_rendus" class="btn btn-outline-primary d-flex align-items-center gap-2 shadow-sm">
                        <i class="bx bx-left-arrow-alt fs-5"></i> Retour
                    </a>
                </div>
            </div>

            <?php $this->view("admin/set_flash") ?>

            <form method="post" action="<?= BASE_URL ?>/admin/Comptes_rendus/enregistrer" id="formCompteRendu">
                <?= csrf_field() ?>
                <input type="hidden" name="id_compte_rendu" value="<?= (int)($cr['id_compte_rendu'] ?? 0) ?: '' ?>">
                <input type="hidden" name="contenu" id="champContenu">
                <input type="hidden" name="apres" id="champApres" value="">

                <div class="row g-3">
                    <div class="col-lg-8">
                        <!-- En-tete -->
                        <div class="card mb-3">
                            <div class="card-header fw-bold"><i class="bx bx-info-circle me-1"></i> Informations du compte rendu</div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Date <span class="text-danger">*</span></label>
                                        <input type="date" name="date_rapport" class="form-control" required value="<?= htmlspecialchars($cr['date_rapport']) ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Ville de départ</label>
                                        <input type="text" name="ville_depart" class="form-control" placeholder="ex : BAMAKO" value="<?= htmlspecialchars($cr['ville_depart']) ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Destinations</label>
                                        <input type="text" name="destinations" class="form-control" placeholder="ex : Kayes, Yelimane & Kenieba" value="<?= htmlspecialchars($cr['destinations']) ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Rédigé par</label>
                                        <input type="text" name="redige_par" class="form-control" placeholder="ex : HAMARA DIARRA" value="<?= htmlspecialchars($cr['redige_par']) ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Pour le compte de</label>
                                        <input type="text" name="pour_compte_de" class="form-control" placeholder="ex : MOUSSA ANN" value="<?= htmlspecialchars($cr['pour_compte_de']) ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Ancien solde du compte société</label>
                                        <input type="number" step="1" name="ancien_solde" id="champAncienSolde" class="form-control" value="<?= (int)$cr['ancien_solde'] ?>">
                                        <?php if ($dernier && !$estModification): ?>
                                            <div class="form-text">Repris du compte rendu du <?= date('d/m/Y', strtotime($dernier['date_rapport'])) ?>.</div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bus -->
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <h5 class="mb-0 fw-bold me-auto"><i class="bx bx-bus me-1"></i> Bus du jour</h5>
                            <?php if ($dernier): ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnReprendre"
                                    title="Recopie les bus, points d'embarquement, destinations et prix du dernier compte rendu, sans les montants">
                                    <i class="bx bx-copy"></i> Reprendre la structure du <?= date('d/m/Y', strtotime($dernier['date_rapport'])) ?>
                                </button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-sm btn-success" id="btnAjouterBus"><i class="bx bx-plus"></i> Ajouter un bus</button>
                        </div>
                        <div id="listeBus"></div>
                        <div id="aucunBus" class="text-center text-muted border rounded py-4 bg-light">
                            Aucun bus pour l'instant. Cliquez sur <strong>« Ajouter un bus »</strong> pour commencer.
                        </div>
                    </div>

                    <!-- Bilan en direct -->
                    <div class="col-lg-4">
                        <div class="card cr-bilan">
                            <div class="card-header fw-bold"><i class="bx bx-calculator me-1"></i> Bilan du jour</div>
                            <div class="card-body">
                                <div id="bilanParBus" class="mb-2"></div>
                                <div class="ligne"><span>Total billets + bagages</span><strong class="cr-recette cr-montant" data-bilan="total_recettes"></strong></div>
                                <div class="ligne"><span>Carburant total</span><span class="cr-montant" data-bilan="carburant"></span></div>
                                <div class="ligne"><span>Frais de route total</span><span class="cr-montant" data-bilan="frais_route"></span></div>
                                <div class="ligne"><span>Autres dépenses</span><span class="cr-montant" data-bilan="autres"></span></div>
                                <div class="ligne"><span>Dépenses totales</span><strong class="cr-depense cr-montant" data-bilan="total_depenses"></strong></div>
                                <div class="ligne align-items-center"><span class="fw-bold">Bénéfice du jour</span><span class="cr-total-grand cr-montant" data-bilan="benefice"></span></div>
                                <hr>
                                <div class="ligne"><span>Ancien solde</span><span class="cr-montant" data-bilan="ancien_solde"></span></div>
                                <div class="ligne align-items-center"><span class="fw-bold">Nouveau solde</span><span class="cr-total-grand text-primary cr-montant" data-bilan="nouveau_solde"></span></div>
                            </div>
                            <div class="card-footer d-grid gap-2">
                                <button type="submit" class="btn btn-primary" data-apres=""><i class="bx bx-save me-1"></i> Enregistrer</button>
                                <button type="submit" class="btn btn-outline-primary" data-apres="pdf"><i class="bx bxs-file-pdf me-1"></i> Enregistrer et générer le PDF</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </main>

        <div class="overlay nav-toggle-icon"></div>
        <a href="javaScript:;" class="back-to-top"><i class='bx bxs-up-arrow-alt'></i></a>
    </div>

    <?php $this->view('admin/partials/foot') ?>
    <script>
        window.COMPTE_RENDU = <?= json_encode($donneesJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="<?= ASSET_URL ?>/mon_js/compte_rendu.js?v=1"></script>
</body>

</html>

<?php $this->view('admin/partials/header') ?>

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
                            <li class="breadcrumb-item active" aria-current="page">Comptes rendus journaliers</li>
                        </ol>
                    </nav>
                </div>
                <?php if ($peutModifier): ?>
                    <div class="ms-auto">
                        <a href="<?= BASE_URL ?>/admin/Comptes_rendus/nouveau" class="btn btn-primary d-flex align-items-center gap-2 shadow-sm">
                            <i class="bx bx-plus fs-5"></i> Nouveau compte rendu
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <?php $this->view("admin/set_flash") ?>

            <?php $idPdf = (int)($_GET['pdf'] ?? 0); ?>
            <?php if ($idPdf): ?>
                <div class="alert alert-success d-flex flex-wrap align-items-center gap-2">
                    <i class="bx bx-check-circle fs-4"></i>
                    <span class="me-auto">Le compte rendu est enregistré. Le PDF est prêt.</span>
                    <a href="<?= BASE_URL ?>/admin/Comptes_rendus/pdf/<?= $idPdf ?>" target="_blank" class="btn btn-sm btn-success">
                        <i class="bx bx-show me-1"></i> Voir le PDF
                    </a>
                    <a href="<?= BASE_URL ?>/admin/Comptes_rendus/pdf/<?= $idPdf ?>?telecharger=1" class="btn btn-sm btn-outline-success">
                        <i class="bx bx-download me-1"></i> Télécharger
                    </a>
                </div>
            <?php endif; ?>

            <div class="card config-card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0 fw-bold"><i class="bx bx-file me-2"></i>Comptes rendus des départs</h5>
                    <form method="get" action="<?= BASE_URL ?>/admin/Comptes_rendus" class="d-flex flex-wrap align-items-center gap-2">
                        <label class="small text-muted mb-0">Du</label>
                        <input type="date" name="debut" value="<?= htmlspecialchars($debut ?? '') ?>" class="form-control form-control-sm" style="width:auto">
                        <label class="small text-muted mb-0">au</label>
                        <input type="date" name="fin" value="<?= htmlspecialchars($fin ?? '') ?>" class="form-control form-control-sm" style="width:auto">
                        <button class="btn btn-sm btn-outline-primary"><i class="bx bx-filter-alt"></i> Filtrer</button>
                        <?php if ($debut || $fin): ?>
                            <a href="<?= BASE_URL ?>/admin/Comptes_rendus" class="btn btn-sm btn-link">Tout afficher</a>
                        <?php endif; ?>
                    </form>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover-effect table-custom-header text-center mobile-card-table align-middle" style="width:100%">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Départ</th>
                                    <th>Destinations</th>
                                    <th>Bus</th>
                                    <th>Recettes</th>
                                    <th>Dépenses</th>
                                    <th>Bénéfice</th>
                                    <th>Nouveau solde</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($comptesRendus as $cr): ?>
                                    <tr>
                                        <td data-label="Date" class="fw-semibold"><?= date('d/m/Y', strtotime($cr['date_rapport'])) ?></td>
                                        <td data-label="Départ"><?= htmlspecialchars($cr['ville_depart']) ?></td>
                                        <td data-label="Destinations"><?= htmlspecialchars($cr['destinations']) ?></td>
                                        <td data-label="Bus"><?= (int)$cr['nb_bus'] ?></td>
                                        <td data-label="Recettes"><?= CompteRenduJournalier::f($cr['total_recettes']) ?></td>
                                        <td data-label="Dépenses" class="text-danger"><?= CompteRenduJournalier::f($cr['total_depenses']) ?></td>
                                        <td data-label="Bénéfice" class="fw-bold <?= $cr['benefice'] >= 0 ? 'text-success' : 'text-danger' ?>">
                                            <?= CompteRenduJournalier::f($cr['benefice']) ?>
                                        </td>
                                        <td data-label="Nouveau solde"><?= CompteRenduJournalier::f($cr['nouveau_solde']) ?></td>
                                        <td data-label="Actions">
                                            <div class="d-flex justify-content-center flex-wrap gap-1">
                                                <a href="<?= BASE_URL ?>/admin/Comptes_rendus/pdf/<?= $cr['id_compte_rendu'] ?>" target="_blank" class="btn btn-sm btn-outline-primary" title="Voir le PDF">
                                                    <i class="bx bxs-file-pdf"></i> PDF
                                                </a>
                                                <?php if ($peutModifier): ?>
                                                    <a href="<?= BASE_URL ?>/admin/Comptes_rendus/modifier/<?= $cr['id_compte_rendu'] ?>" class="btn btn-sm btn-outline-secondary" title="Modifier">
                                                        <i class="bx bx-edit"></i>
                                                    </a>
                                                    <form method="post" action="<?= BASE_URL ?>/admin/Comptes_rendus/supprimer/<?= $cr['id_compte_rendu'] ?>" class="d-inline"
                                                        onsubmit="return confirm('Supprimer le compte rendu du <?= date('d/m/Y', strtotime($cr['date_rapport'])) ?> ?');">
                                                        <?= csrf_field() ?>
                                                        <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bx bx-trash"></i></button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($comptesRendus)): ?>
                                    <tr>
                                        <td colspan="9" class="text-muted py-4">Aucun compte rendu pour le moment.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>

        <div class="overlay nav-toggle-icon"></div>
        <a href="javaScript:;" class="back-to-top"><i class='bx bxs-up-arrow-alt'></i></a>
    </div>

    <?php $this->view('admin/partials/foot') ?>
</body>

</html>

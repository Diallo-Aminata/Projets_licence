<?php
/**
 * Compte rendu journalier des departs : formulaire saisi a la main + PDF A4.
 *
 * Module independant : n'utilise aucune donnee metier de l'application (billets, caisse,
 * depenses...), pour pouvoir servir meme si la compagnie n'utilise pas encore le reste.
 * Le PDG garde la lecture seule (liste + PDF) : les actions enregistrer/supprimer/modifier
 * lui sont refusees par le verrou central App::isEcritureBloqueePourPDG().
 */
class Comptes_rendus extends Controller
{
    public function __construct()
    {
        $this->requirePermission('CompteRendu_gestion');
    }

    public function index()
    {
        $model = new CompteRenduJournalier();
        $debut = $this->dateValide($_GET['debut'] ?? '');
        $fin = $this->dateValide($_GET['fin'] ?? '');

        $this->view('admin/comptes_rendus', [
            'comptesRendus' => $model->getListe($debut, $fin),
            'debut'         => $debut,
            'fin'           => $fin,
            'peutModifier'  => ($_SESSION['droit'] ?? null) !== 'PDG',
        ]);
    }

    public function nouveau()
    {
        $model = new CompteRenduJournalier();
        $dernier = $model->getDernier();

        $this->view('admin/compte_rendu_formulaire', [
            'compteRendu' => [
                'id_compte_rendu' => null,
                'date_rapport'    => date('Y-m-d'),
                'ville_depart'    => $dernier['ville_depart'] ?? '',
                'destinations'    => $dernier['destinations'] ?? '',
                'redige_par'      => $dernier['redige_par'] ?? '',
                'pour_compte_de'  => $dernier['pour_compte_de'] ?? '',
                // L'ancien solde du jour = nouveau solde du dernier compte rendu (modifiable).
                'ancien_solde'    => $dernier ? (int)$dernier['nouveau_solde'] : 0,
                'contenu'         => ['bus' => []],
            ],
            'dernier'     => $dernier,
            'categories'  => CompteRenduJournalier::CATEGORIES,
        ]);
    }

    public function modifier($id = null)
    {
        $model = new CompteRenduJournalier();
        $compteRendu = $model->getById($id);
        if (!$compteRendu) {
            $model->set_flash("Compte rendu introuvable.", "danger");
            $this->redirect('admin/Comptes_rendus');
        }

        $this->view('admin/compte_rendu_formulaire', [
            'compteRendu' => $compteRendu,
            'dernier'     => $model->getDernier((int)$compteRendu['id_compte_rendu']),
            'categories'  => CompteRenduJournalier::CATEGORIES,
        ]);
    }

    public function enregistrer()
    {
        $model = new CompteRenduJournalier();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            $model->set_flash("Requête invalide, veuillez réessayer.", "danger");
            $this->redirect('admin/Comptes_rendus');
        }

        $id = !empty($_POST['id_compte_rendu']) ? (int)$_POST['id_compte_rendu'] : null;
        $entete = CompteRenduJournalier::normaliserEntete($_POST);
        $contenu = CompteRenduJournalier::normaliserContenu(json_decode($_POST['contenu'] ?? '', true));

        $retour = $id ? 'admin/Comptes_rendus/modifier/' . $id : 'admin/Comptes_rendus/nouveau';
        if ($entete['date_rapport'] === '') {
            $model->set_flash("La date du compte rendu est obligatoire.", "danger");
            $this->redirect($retour);
        }
        if (empty($contenu['bus'])) {
            $model->set_flash("Ajoutez au moins un bus avant d'enregistrer.", "danger");
            $this->redirect($retour);
        }

        $idEnregistre = $model->enregistrer($id, $entete, $contenu);
        if (!$idEnregistre) {
            $model->set_flash("Compte rendu introuvable.", "danger");
            $this->redirect('admin/Comptes_rendus');
        }

        $model->set_flash("Compte rendu enregistré.", "success");
        if (($_POST['apres'] ?? '') === 'pdf') {
            $this->redirect('admin/Comptes_rendus/index?pdf=' . $idEnregistre);
        }
        $this->redirect('admin/Comptes_rendus');
    }

    public function supprimer($id = null)
    {
        $model = new CompteRenduJournalier();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
            $model->set_flash("Requête invalide, veuillez réessayer.", "danger");
            $this->redirect('admin/Comptes_rendus');
        }

        if ($model->supprimer($id)) {
            $model->set_flash("Compte rendu supprimé.", "success");
        } else {
            $model->set_flash("Compte rendu introuvable.", "danger");
        }
        $this->redirect('admin/Comptes_rendus');
    }

    public function pdf($id = null)
    {
        $model = new CompteRenduJournalier();
        $compteRendu = $model->getById($id);
        if (!$compteRendu) {
            $model->set_flash("Compte rendu introuvable.", "danger");
            $this->redirect('admin/Comptes_rendus');
        }

        $compagnie = $model->getCompagnie();
        $bilan = CompteRenduJournalier::calculer($compteRendu['contenu'], (int)$compteRendu['ancien_solde']);
        $categories = CompteRenduJournalier::CATEGORIES;

        ob_start();
        include ROOT . '/app/views/admin/pdf/compte_rendu_journalier.php';
        $html = ob_get_clean();

        $options = new \Dompdf\Options();
        $options->setChroot(ROOT);
        $options->setIsRemoteEnabled(true);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Numerotation "Page x / y" en bas a droite (le CSS counter(pages) n'est pas gere par Dompdf)
        $canvas = $dompdf->getCanvas();
        $police = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $canvas->page_text($canvas->get_width() - 85, $canvas->get_height() - 29, 'Page {PAGE_NUM} / {PAGE_COUNT}', $police, 7, [0.58, 0.64, 0.72]);

        $nomFichier = 'compte_rendu_' . $compteRendu['date_rapport'] . '.pdf';
        $dompdf->stream($nomFichier, ['Attachment' => !empty($_GET['telecharger'])]);
        exit;
    }

    private function dateValide(string $date): ?string
    {
        $d = DateTime::createFromFormat('Y-m-d', $date);
        return ($d && $d->format('Y-m-d') === $date) ? $date : null;
    }
}

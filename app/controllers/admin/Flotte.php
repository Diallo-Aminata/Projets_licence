<?php

class Flotte extends Controller
{

    public function __construct()
    {
        // Permission nommee (pas un role code en dur) : sans ca, un Admin n'a aucun moyen
        // d'accorder cet ecran a un chef d'escale, meme via "Gerer les permissions" --
        // accordee par defaut a Admin/super_admin/PDG a la creation de compte (cf.
        // Permission::NOMS_PERMISSIONS_PAR_DEFAUT), backfillee pour les comptes deja
        // existants (cf. ajout_flotte_apercue_permission.sql).
        $this->requirePermission('Flotte_apercue');
    }

    public function index()
    {
        $programmation_voyage = new Programmation_voyage();
        $camion = new Camion();

        $this->view('admin/flotte', [
            'cars' => $programmation_voyage->getEtatFlotte(),
            'camions' => $camion->getTousPourFlotte(),
        ]);
    }
}

/*
 * Formulaire "Compte rendu journalier des departs" (app/views/admin/compte_rendu_formulaire.view.php).
 * L'etat complet (bus -> points -> lignes / depenses) vit dans l'objet `etat` ; il est envoye
 * en JSON dans le champ cache "contenu" a l'enregistrement. Les totaux affiches ici ne sont
 * qu'un apercu : le serveur les recalcule (CompteRenduJournalier::calculer()).
 */
(function () {
    'use strict';

    var donnees = window.COMPTE_RENDU || {};
    var categories = donnees.categories || {};
    var etat = normaliser(donnees.contenu);

    var listeBus = document.getElementById('listeBus');
    var aucunBus = document.getElementById('aucunBus');
    var champAncienSolde = document.getElementById('champAncienSolde');
    var form = document.getElementById('formCompteRendu');
    var modifie = false;

    // ------------------------------------------------------------ modele

    function nouvelleLigne() { return { libelle: '', places: '', prix: '', montant: '' }; }
    function nouvelleDepense(categorie, libelle) { return { categorie: categorie || 'autre', libelle: libelle || '', montant: '' }; }
    function nouveauPoint() { return { nom: '', lignes: [nouvelleLigne()], bagages: '', depenses: [] }; }
    function nouveauBus(numero) {
        return {
            nom: 'BUS N°' + (numero < 10 ? '0' + numero : numero),
            points: [nouveauPoint()],
            depenses: [nouvelleDepense('carburant', 'Carburant'), nouvelleDepense('frais_route', 'Frais de route')]
        };
    }

    function normaliser(contenu) {
        var res = { bus: [] };
        if (!contenu || !Array.isArray(contenu.bus)) { return res; }
        contenu.bus.forEach(function (b) {
            res.bus.push({
                nom: b.nom || '',
                points: (b.points || []).map(function (p) {
                    return {
                        nom: p.nom || '',
                        lignes: (p.lignes || []).map(function (l) {
                            return { libelle: l.libelle || '', places: vide(l.places), prix: vide(l.prix), montant: vide(l.montant) };
                        }),
                        bagages: vide(p.bagages),
                        depenses: (p.depenses || []).map(copieDepense)
                    };
                }),
                depenses: (b.depenses || []).map(copieDepense)
            });
        });
        return res;
    }
    function copieDepense(d) { return { categorie: d.categorie || 'autre', libelle: d.libelle || '', montant: vide(d.montant) }; }
    function vide(v) { return (v === 0 || v === '0' || v === null || v === undefined) ? '' : v; }

    // Structure du dernier compte rendu, sans les quantites ni les montants (seuls les prix
    // unitaires sont gardes : ils changent rarement d'un jour a l'autre).
    function structureSansMontants(contenu) {
        var copie = normaliser(contenu);
        copie.bus.forEach(function (b) {
            b.points.forEach(function (p) {
                p.lignes.forEach(function (l) { l.places = ''; l.montant = ''; });
                p.bagages = '';
                p.depenses.forEach(function (d) { d.montant = ''; });
            });
            b.depenses.forEach(function (d) { d.montant = ''; });
        });
        return copie;
    }

    // ------------------------------------------------------------ calculs (miroir du PHP)

    function n(v) {
        var s = String(v === undefined || v === null ? '' : v).replace(/\D/g, '');
        return s === '' ? 0 : parseInt(s, 10);
    }
    function montantLigne(l) { return n(l.montant) > 0 ? n(l.montant) : n(l.places) * n(l.prix); }

    function calculer() {
        var bilan = { bus: [], total_recettes: 0, carburant: 0, frais_route: 0, autres: 0 };
        function ajouterDepense(d) {
            if (d.categorie === 'carburant') { bilan.carburant += n(d.montant); }
            else if (d.categorie === 'frais_route') { bilan.frais_route += n(d.montant); }
            else { bilan.autres += n(d.montant); }
        }
        etat.bus.forEach(function (b) {
            var db = { points: [], places: 0, recettes: 0, depenses: 0 };
            b.points.forEach(function (p) {
                var places = 0, billets = 0, depenses = 0;
                p.lignes.forEach(function (l) { places += n(l.places); billets += montantLigne(l); });
                p.depenses.forEach(function (d) { depenses += n(d.montant); ajouterDepense(d); });
                var recettes = billets + n(p.bagages);
                db.points.push({ places: places, recettes: recettes, depenses: depenses, resultat: recettes - depenses });
                db.places += places; db.recettes += recettes; db.depenses += depenses;
            });
            var depBus = 0;
            b.depenses.forEach(function (d) { depBus += n(d.montant); ajouterDepense(d); });
            db.depenses_bus = depBus;
            db.depenses += depBus;
            db.resultat = db.recettes - db.depenses;
            bilan.total_recettes += db.recettes;
            bilan.bus.push(db);
        });
        bilan.total_depenses = bilan.carburant + bilan.frais_route + bilan.autres;
        bilan.benefice = bilan.total_recettes - bilan.total_depenses;
        bilan.ancien_solde = parseInt(champAncienSolde.value || '0', 10) || 0;
        bilan.nouveau_solde = bilan.ancien_solde + bilan.benefice;
        return bilan;
    }

    function f(montant) {
        var signe = montant < 0 ? '-' : '';
        return signe + String(Math.abs(montant)).replace(/\B(?=(\d{3})+(?!\d))/g, '.') + ' F';
    }

    // ------------------------------------------------------------ rendu

    function esc(v) {
        return String(v === undefined || v === null ? '' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function optionsCategories(choisie) {
        return Object.keys(categories).map(function (k) {
            return '<option value="' + k + '"' + (k === choisie ? ' selected' : '') + '>' + esc(categories[k]) + '</option>';
        }).join('');
    }

    function tableDepenses(depenses, chemin, titreVide) {
        var lignes = depenses.map(function (d, i) {
            var c = chemin + '.depenses.' + i;
            return '<tr>' +
                '<td style="width:30%"><select class="form-select form-select-sm" data-champ="' + c + '.categorie">' + optionsCategories(d.categorie) + '</select></td>' +
                '<td><input class="form-control form-control-sm" data-champ="' + c + '.libelle" value="' + esc(d.libelle) + '" placeholder="Libellé (ex : Ration convoyeur)"></td>' +
                '<td style="width:22%"><input type="number" min="0" class="form-control form-control-sm text-end" data-champ="' + c + '.montant" value="' + esc(d.montant) + '" placeholder="Montant"></td>' +
                '<td style="width:36px"><button type="button" class="btn btn-sm btn-link text-danger p-0" data-action="supprimer" data-cible="' + c + '" title="Retirer"><i class="bx bx-x fs-5"></i></button></td>' +
                '</tr>';
        }).join('');
        return '<table class="table table-sm cr-table mb-1"><tbody>' +
            (lignes || '<tr><td class="text-muted small">' + titreVide + '</td></tr>') +
            '</tbody></table>' +
            '<button type="button" class="btn btn-sm btn-outline-danger" data-action="ajouter-depense" data-cible="' + chemin + '"><i class="bx bx-plus"></i> Dépense</button>';
    }

    function rendrePoint(p, bi, pi) {
        var c = 'bus.' + bi + '.points.' + pi;
        var lignes = p.lignes.map(function (l, li) {
            var lc = c + '.lignes.' + li;
            return '<tr>' +
                '<td><input class="form-control form-control-sm" data-champ="' + lc + '.libelle" value="' + esc(l.libelle) + '" placeholder="Destination (ex : Kayes)"></td>' +
                '<td style="width:14%"><input type="number" min="0" class="form-control form-control-sm text-end" data-champ="' + lc + '.places" value="' + esc(l.places) + '" placeholder="Places"></td>' +
                '<td style="width:20%"><input type="number" min="0" class="form-control form-control-sm text-end" data-champ="' + lc + '.prix" value="' + esc(l.prix) + '" placeholder="Prix unit."></td>' +
                '<td style="width:22%"><input type="number" min="0" class="form-control form-control-sm text-end" data-champ="' + lc + '.montant" data-auto="' + lc + '" value="' + esc(l.montant) + '" placeholder="' + esc(n(l.places) * n(l.prix) || 'Montant') + '"></td>' +
                '<td style="width:36px"><button type="button" class="btn btn-sm btn-link text-danger p-0" data-action="supprimer" data-cible="' + lc + '" title="Retirer"><i class="bx bx-x fs-5"></i></button></td>' +
                '</tr>';
        }).join('');

        return '<div class="cr-point p-2 mb-2">' +
            '<div class="d-flex align-items-center gap-2 mb-2">' +
            '<i class="bx bx-map-pin text-primary"></i>' +
            '<input class="form-control form-control-sm fw-bold" style="max-width:280px" data-champ="' + c + '.nom" value="' + esc(p.nom) + '" placeholder="Point d\'embarquement (ex : Sougounikoura)">' +
            '<span class="ms-auto small text-muted cr-montant" data-total="point.' + bi + '.' + pi + '"></span>' +
            '<button type="button" class="btn btn-sm btn-link text-danger p-0" data-action="supprimer" data-cible="' + c + '" title="Retirer ce point"><i class="bx bx-trash"></i></button>' +
            '</div>' +
            '<div class="cr-sub">Billets</div>' +
            '<table class="table table-sm cr-table mb-1"><thead><tr class="small text-muted"><th>Destination / libellé</th><th class="text-end">Places</th><th class="text-end">Prix unit.</th><th class="text-end">Montant</th><th></th></tr></thead><tbody>' +
            (lignes || '<tr><td colspan="5" class="text-muted small">Aucune ligne.</td></tr>') +
            '</tbody></table>' +
            '<div class="d-flex flex-wrap align-items-center gap-2 mb-2">' +
            '<button type="button" class="btn btn-sm btn-outline-primary" data-action="ajouter-ligne" data-cible="' + c + '"><i class="bx bx-plus"></i> Ligne billets</button>' +
            '<span class="small text-muted ms-auto">Le montant se calcule (places × prix) si vous le laissez vide.</span>' +
            '</div>' +
            '<div class="row g-2 align-items-center mb-2">' +
            '<div class="col-auto cr-sub">Bagages</div>' +
            '<div class="col-5 col-md-3"><input type="number" min="0" class="form-control form-control-sm text-end" data-champ="' + c + '.bagages" value="' + esc(p.bagages) + '" placeholder="Montant"></div>' +
            '</div>' +
            '<div class="cr-sub">Dépenses du point (ration, pourcentage…)</div>' +
            tableDepenses(p.depenses, c, 'Aucune dépense sur ce point.') +
            '</div>';
    }

    function rendreBus(b, bi) {
        var c = 'bus.' + bi;
        return '<div class="cr-bus mb-3">' +
            '<div class="cr-bus-header d-flex flex-wrap align-items-center gap-2 p-2">' +
            '<i class="bx bx-bus fs-4 text-success"></i>' +
            '<input class="form-control form-control-sm fw-bold text-success" style="max-width:200px" data-champ="' + c + '.nom" value="' + esc(b.nom) + '" placeholder="ex : BUS N°09">' +
            '<span class="ms-auto fw-bold cr-montant" data-total="bus.' + bi + '"></span>' +
            '<button type="button" class="btn btn-sm btn-outline-danger" data-action="supprimer" data-cible="' + c + '" data-confirmer="1" title="Retirer ce bus"><i class="bx bx-trash"></i></button>' +
            '</div>' +
            '<div class="p-2">' +
            b.points.map(function (p, pi) { return rendrePoint(p, bi, pi); }).join('') +
            '<button type="button" class="btn btn-sm btn-outline-primary mb-3" data-action="ajouter-point" data-cible="' + c + '"><i class="bx bx-plus"></i> Point d\'embarquement</button>' +
            '<div class="cr-sub">Dépenses du bus (carburant, frais de route…)</div>' +
            tableDepenses(b.depenses, c, 'Aucune dépense pour ce bus.') +
            '</div></div>';
    }

    function rendre() {
        listeBus.innerHTML = etat.bus.map(rendreBus).join('');
        aucunBus.style.display = etat.bus.length ? 'none' : '';
        majTotaux();
    }

    function majTotaux() {
        var bilan = calculer();

        bilan.bus.forEach(function (db, bi) {
            db.points.forEach(function (dp, pi) {
                var el = listeBus.querySelector('[data-total="point.' + bi + '.' + pi + '"]');
                if (el) {
                    el.innerHTML = dp.places + ' p · <span class="cr-recette">' + f(dp.recettes) + '</span>' +
                        (dp.depenses ? ' − <span class="cr-depense">' + f(dp.depenses) + '</span>' : '');
                }
            });
            var elBus = listeBus.querySelector('[data-total="bus.' + bi + '"]');
            if (elBus) {
                elBus.innerHTML = db.places + ' places · ' +
                    '<span class="' + (db.resultat >= 0 ? 'cr-benef' : 'cr-depense') + '">' +
                    (db.resultat >= 0 ? 'Bénéfice ' : 'Reliquat ') + f(db.resultat) + '</span>';
            }
        });

        // Placeholder des montants de ligne = places x prix (montant auto)
        listeBus.querySelectorAll('[data-auto]').forEach(function (input) {
            var l = lire(input.getAttribute('data-auto'));
            if (l) { input.placeholder = (n(l.places) * n(l.prix)) || 'Montant'; }
        });

        document.getElementById('bilanParBus').innerHTML = bilan.bus.map(function (db, bi) {
            return '<div class="ligne small"><span>' + esc(etat.bus[bi].nom || ('Bus ' + (bi + 1))) + '</span>' +
                '<span class="cr-montant ' + (db.resultat >= 0 ? 'cr-benef' : 'cr-depense') + '">' + f(db.resultat) + '</span></div>';
        }).join('');

        document.querySelectorAll('[data-bilan]').forEach(function (el) {
            var cle = el.getAttribute('data-bilan');
            el.textContent = f(bilan[cle]);
            if (cle === 'benefice') {
                el.classList.toggle('cr-benef', bilan.benefice >= 0);
                el.classList.toggle('cr-depense', bilan.benefice < 0);
            }
        });
    }

    // ------------------------------------------------------------ acces par chemin "bus.0.points.1.nom"

    function lire(chemin) {
        return chemin.split('.').reduce(function (o, k) { return o == null ? undefined : o[k]; }, etat);
    }
    function ecrire(chemin, valeur) {
        var parts = chemin.split('.');
        var dernier = parts.pop();
        var parent = lire(parts.join('.'));
        if (parent) { parent[dernier] = valeur; }
    }
    function supprimer(chemin) {
        var parts = chemin.split('.');
        var index = parseInt(parts.pop(), 10);
        var tableau = lire(parts.join('.'));
        if (Array.isArray(tableau)) { tableau.splice(index, 1); }
    }

    // ------------------------------------------------------------ evenements

    listeBus.addEventListener('input', function (e) {
        var champ = e.target.getAttribute('data-champ');
        if (!champ) { return; }
        ecrire(champ, e.target.value);
        modifie = true;
        majTotaux();
    });
    listeBus.addEventListener('change', function (e) {
        var champ = e.target.getAttribute('data-champ');
        if (champ && e.target.tagName === 'SELECT') { ecrire(champ, e.target.value); modifie = true; majTotaux(); }
    });

    listeBus.addEventListener('click', function (e) {
        var bouton = e.target.closest('[data-action]');
        if (!bouton) { return; }
        var action = bouton.getAttribute('data-action');
        var cible = bouton.getAttribute('data-cible');
        var objet = lire(cible);

        if (action === 'supprimer') {
            if (bouton.getAttribute('data-confirmer') && !confirm('Retirer ce bus et tout son contenu ?')) { return; }
            supprimer(cible);
        } else if (action === 'ajouter-ligne') {
            objet.lignes.push(nouvelleLigne());
        } else if (action === 'ajouter-point') {
            objet.points.push(nouveauPoint());
        } else if (action === 'ajouter-depense') {
            objet.depenses.push(nouvelleDepense(cible.indexOf('points') === -1 ? 'autre' : 'ration', ''));
        }
        modifie = true;
        rendre();
    });

    document.getElementById('btnAjouterBus').addEventListener('click', function () {
        etat.bus.push(nouveauBus(etat.bus.length + 1));
        modifie = true;
        rendre();
        var blocs = listeBus.querySelectorAll('.cr-bus');
        if (blocs.length) { blocs[blocs.length - 1].scrollIntoView({ behavior: 'smooth', block: 'start' }); }
    });

    var btnReprendre = document.getElementById('btnReprendre');
    if (btnReprendre && donnees.dernier) {
        btnReprendre.addEventListener('click', function () {
            if (etat.bus.length && !confirm('Remplacer les bus déjà saisis par la structure du dernier compte rendu ?')) { return; }
            etat = structureSansMontants(donnees.dernier);
            modifie = true;
            rendre();
        });
    }

    champAncienSolde.addEventListener('input', majTotaux);

    // Bouton cliqué -> "apres" (enregistrer seul ou enregistrer + PDF)
    form.querySelectorAll('button[type=submit]').forEach(function (b) {
        b.addEventListener('click', function () { document.getElementById('champApres').value = b.getAttribute('data-apres') || ''; });
    });
    form.addEventListener('submit', function (e) {
        if (!etat.bus.length) {
            e.preventDefault();
            alert('Ajoutez au moins un bus avant d\'enregistrer.');
            return;
        }
        document.getElementById('champContenu').value = JSON.stringify(etat);
        modifie = false;
    });
    form.addEventListener('input', function () { modifie = true; });
    window.addEventListener('beforeunload', function (e) {
        if (modifie) { e.preventDefault(); e.returnValue = ''; }
    });

    rendre();
    modifie = false;
})();

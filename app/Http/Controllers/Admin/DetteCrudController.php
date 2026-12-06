<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Traits\ColonnesRecouvrement;
use App\Http\Controllers\Admin\Traits\RechercheMongo;
use App\Http\Requests\DetteRequest;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

/**
 * Class DetteCrudController
 * @package App\Http\Controllers\Admin
 * @property-read \Backpack\CRUD\app\Library\CrudPanel\CrudPanel $crud
 */
class DetteCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;
    use RechercheMongo;
    use ColonnesRecouvrement;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CloneOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\BulkDeleteOperation;

    /**
     * Configure the CrudPanel object. Apply settings to all operations.
     * 
     * @return void
     */
    public function setup()
    {
        CRUD::setModel(\App\Models\Dette::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/dette');
        CRUD::setEntityNameStrings('dette', 'dettes');
        // Colonnes select commentées pour MongoDB - elles déclenchent Doctrine DBAL
    }

    /**
     * Define what happens when the List operation is loaded.
     * 
     * @see  https://backpackforlaravel.com/docs/crud-operation-list-entries
     * @return void
     */
    protected function setupListOperation()
    {
        // Débiteur en tête : c'est ce qu'on cherche d'abord dans la liste.
        $this->colonneDebiteur(['label' => 'Débiteur']);
        CRUD::addColumn(['name' => 'intitule', 'type' => 'text', 'label' => 'Intitulé']);
        $this->colonnePartenaire();
        $this->colonneMontant('montant_reconnu', 'Reconnu (FCFA)');

        CRUD::addColumn([
            'name'      => 'montant_verse',
            'label'     => 'Versé (FCFA)',
            'type'      => 'closure',
            'orderable' => false,
            'function'  => function ($entry) {
                $reconnu = \App\Support\Montants::versEntier($entry->montant_reconnu);
                $verse = \App\Support\Montants::versEntier($entry->montant_verse);
                $taux = $reconnu > 0 ? round($verse / $reconnu * 100) : 0;

                return self::formaterMontant($verse)
                    . '<small class="d-block text-muted">' . $taux . "\u{00A0}% du reconnu</small>";
            },
        ]);

        CRUD::addColumn([
            'name'     => 'solde',
            'label'    => 'Reste dû (FCFA)',
            'type'     => 'closure',
            'orderable'  => true,
            'orderLogic' => function ($query, $column, $sens) {
                return $query->orderBy('solde', $sens);
            },
            'function' => function ($entry) {
                return '<strong>' . self::formaterMontant(\App\Support\Montants::solde($entry)) . '</strong>';
            },
        ]);

        $this->colonneEcheance('date_echeance_mensuelle', 'Échéance');
        CRUD::addColumn(['name' => 'dernier_versement', 'type' => 'date', 'label' => 'Dernier versement']);

        $this->activerRechercheMongo();
    }

    /**
     * Define what happens when the Create operation is loaded.
     * 
     * @see https://backpackforlaravel.com/docs/crud-operation-create
     * @return void
     */
    protected function setupCreateOperation()
    {
        CRUD::setValidation(DetteRequest::class);

        $this->champSection('dossier', 'Dossier');
        CRUD::addField([
            'name'        => 'debiteur_id',
            'label'       => 'Débiteur',
            'type'        => 'select2_from_array',
            'options'     => self::optionsDebiteurs(),
            'allows_null' => false,
            'wrapper'     => ['class' => 'form-group col-md-6'],
        ]);
        CRUD::addField([
            'name'        => 'partenaire_id',
            'label'       => 'Partenaire créancier',
            'type'        => 'select2_from_array',
            'options'     => self::optionsPartenaires(),
            'allows_null' => false,
            'wrapper'     => ['class' => 'form-group col-md-6'],
        ]);
        $this->champTexte('intitule', 'Intitulé', 'col-12', ['attributes' => ['placeholder' => 'Facture impayée, loyer arriéré…']]);

        $this->champSection('montants', 'Montants', 'Le reste dû se calcule à partir du montant reconnu et du montant déjà versé.');
        $this->champMontant('montant_reclame', 'Montant réclamé', ['hint' => 'Ce que le partenaire réclame.']);
        $this->champMontant('montant_reconnu', 'Montant reconnu', ['hint' => 'Ce que le débiteur reconnaît devoir.']);
        $this->champMontant('montant_verse', 'Montant déjà versé');

        $this->crud->addField([
            'name' => 'script',
            'type' => 'custom_html',
            'value' => '<script>
                function updateSolde() {
                    let a = parseInt(document.querySelector("[name=montant_reconnu]").value) || 0;
                    let b = parseInt(document.querySelector("[name=montant_verse]").value) || 0;
                    document.querySelector("[name=solde]").value = a - b;
                }
                document.addEventListener("DOMContentLoaded", function() {
                    const a = document.querySelector("[name=montant_reconnu]");
                    const b = document.querySelector("[name=montant_verse]");
                    if (a && b) {
                        a.addEventListener("input", updateSolde);
                        b.addEventListener("input", updateSolde);
                    }
                    updateSolde();
                });
            </script>',
            'wrapper' => ['class' => 'd-none'],
        ]);

        $this->champMontant('solde', 'Reste dû', [
            'attributes' => ['readonly' => 'readonly', 'tabindex' => '-1', 'class' => 'form-control arc-calcule'],
            'hint'       => 'Calculé automatiquement.',
        ]);

        $this->champSection('echeances', 'Échéances');
        CRUD::addField([
            'name'    => 'date_echeance_mensuelle',
            'label'   => 'Prochaine échéance mensuelle',
            'type'    => 'date',
            'wrapper' => ['class' => 'form-group col-md-4'],
        ]);
        CRUD::addField([
            'name'    => 'dernier_versement',
            'label'   => 'Date du dernier versement',
            'type'    => 'date',
            'wrapper' => ['class' => 'form-group col-md-4'],
        ]);

        $this->enregistrerEtRevenir();
    }

    /**
     * Define what happens when the Update operation is loaded.
     * 
     * @see https://backpackforlaravel.com/docs/crud-operation-update
     * @return void
     */
    protected function setupUpdateOperation()
    {
        $this->setupCreateOperation();
    }

    /**
     * Define what happens when the Show operation is loaded.
     *
     * @see https://backpackforlaravel.com/docs/crud-operation-show
     * @return void
     */
    protected function setupShowOperation()
    {
        // setFromDb() passe par Doctrine DBAL, dont le driver MongoDB ne dispose
        // pas : getDoctrineSchemaManager() renvoie null et l'aperçu tombe en
        // « Call to a member function getSchemaManager() on null ».
        CRUD::set('show.setFromDb', false);

        CRUD::addColumn(['name' => 'intitule', 'type' => 'text', 'label' => 'Intitulé']);

        // Les relations Eloquent sont inexploitables ici (identifiants stockés en
        // chaînes dans le document) : on les résout à la main. `escaped` est
        // nécessaire, le type closure rend du HTML brut par défaut.
        CRUD::addColumn([
            'name' => 'debiteur_id',
            'label' => 'Débiteur',
            'type' => 'closure',
            'escaped' => true,
            'function' => function ($entry) {
                if (empty($entry->debiteur_id)) {
                    return '—';
                }

                $debiteur = \App\Models\Debiteur::find((string) $entry->debiteur_id);

                return $debiteur ? $debiteur->societe_debitrice : '—';
            },
        ]);

        CRUD::addColumn([
            'name' => 'partenaire_id',
            'label' => 'Partenaire créancier',
            'type' => 'closure',
            'escaped' => true,
            'function' => function ($entry) {
                if (empty($entry->partenaire_id)) {
                    return '—';
                }

                $partenaire = \App\Models\Partenaire::find((string) $entry->partenaire_id);

                return $partenaire ? $partenaire->nom : '—';
            },
        ]);

        $this->colonneMontant('montant_reclame', 'Montant réclamé', ['suffix' => ' FCFA']);
        $this->colonneMontant('montant_reconnu', 'Montant reconnu', ['suffix' => ' FCFA']);
        $this->colonneMontant('montant_verse', 'Montant versé', ['suffix' => ' FCFA']);
        $this->colonneMontant('solde', 'Reste dû', ['suffix' => ' FCFA']);
        CRUD::addColumn(['name' => 'dernier_versement', 'type' => 'date', 'label' => 'Dernier versement']);
        $this->colonneEcheance('date_echeance_mensuelle', 'Échéance mensuelle');

        $this->ligneApercu('recouvrement', 'Recouvré', function ($entry) {
            $reconnu = \App\Support\Montants::versEntier($entry->montant_reconnu);
            $verse = \App\Support\Montants::versEntier($entry->montant_verse);
            $taux = $reconnu > 0 ? min(100, round($verse / $reconnu * 100)) : 0;

            return '<div class="arc-jauge" aria-hidden="true"><span style="width:' . $taux . '%"></span></div>'
                . $taux . "\u{00A0}% du montant reconnu";
        });
        $this->ligneApercu('recus', 'Reçus', function ($entry) {
            $recus = \App\Models\Recu::where('dette_id', (string) $entry->getKey())->orderBy('date', 'desc')->get();

            if ($recus->isEmpty()) {
                return '<span class="text-muted">Aucun reçu enregistré</span>';
            }

            return '<ul class="arc-liste">' . $recus->map(function ($r) {
                try {
                    $date = \Carbon\Carbon::parse((string) $r->date)->locale(app()->getLocale())->isoFormat('D MMM YYYY');
                } catch (\Exception $e) {
                    $date = (string) $r->date;
                }

                return '<li><a href="' . e(backpack_url('recu/' . $r->getKey() . '/show')) . '">' . e($date) . '</a>'
                    . ' <span class="text-muted">' . e(\App\Models\Paiement::libelleMoyen($r->mode)) . '</span>'
                    . '<span class="arc-liste-montant">' . self::formaterMontant($r->montant) . ' FCFA</span></li>';
            })->implode('') . '</ul>';
        });
    }
}
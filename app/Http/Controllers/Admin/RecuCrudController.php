<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Traits\ColonnesRecouvrement;
use App\Http\Controllers\Admin\Traits\RechercheMongo;
use App\Http\Requests\RecuRequest;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

/**
 * Class RecuCrudController
 * @package App\Http\Controllers\Admin
 * @property-read \Backpack\CRUD\app\Library\CrudPanel\CrudPanel $crud
 */
class RecuCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;
    use RechercheMongo;
    use ColonnesRecouvrement;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CloneOperation;
    /**
     * Configure the CrudPanel object. Apply settings to all operations.
     * 
     * @return void
     */
    public function setup()
    {
        CRUD::setModel(\App\Models\Recu::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/recu');
        CRUD::setEntityNameStrings('reçu', 'reçus');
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
        // CRUD::setFromDb(); // Commenté pour MongoDB

        // Définir manuellement les colonnes pour MongoDB
        CRUD::addColumn(['name' => 'date', 'type' => 'date', 'label' => 'Date']);
        $this->colonneDebiteur();
        $this->colonneDette();
        $this->colonneMontant('montant', 'Montant (FCFA)', ['wrapper' => ['element' => 'strong']]);
        CRUD::addColumn([
            'name'     => 'mode',
            'type'     => 'closure',
            'label'    => 'Mode de règlement',
            'escaped'  => true,
            'function' => function ($entry) {
                return \App\Models\Paiement::libelleMoyen($entry->mode);
            },
            'searchLogic' => function ($query, $column, $terme) {
                $query->orWhere('mode', 'like', '%' . $terme . '%');
            },
        ]);
        CRUD::addColumn(['name' => 'bordereau', 'type' => 'text', 'label' => 'Bordereau']);

        // Les reçus les plus récents d'abord.
        CRUD::orderBy('date', 'desc');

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
        CRUD::setValidation(RecuRequest::class);

        $this->champSection('dossier', 'Dossier concerné');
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
        CRUD::addField([
            'name'        => 'dette_id',
            'label'       => 'Dette',
            'type'        => 'select2_from_array',
            'options'     => self::optionsDettes(),
            'allows_null' => false,
            'hint'        => 'Chaque dette est précédée de son débiteur.',
            'wrapper'     => ['class' => 'form-group col-12'],
        ]);

        $this->champSection('versement', 'Versement');
        $this->champMontant('montant', 'Montant versé');

        // Saisie libre, avec les modes déjà utilisés proposés en suggestion :
        // une liste fermée écraserait les libellés existants à la modification.
        $modes = \App\Models\Recu::all(['mode'])->pluck('mode')
            ->merge(['Espèces', 'Chèque', 'Virement bancaire', 'Dépôt guichet', 'Orange Money', 'MTN MoMo'])
            ->map(function ($mode) {
                return trim((string) $mode);
            })->filter()->unique()->sort()->values();
        CRUD::addField([
            'name'       => 'mode',
            'label'      => 'Mode de règlement',
            'type'       => 'text',
            'attributes' => ['list' => 'arc-modes', 'autocomplete' => 'off'],
            'wrapper'    => ['class' => 'form-group col-md-4'],
        ]);
        CRUD::addField([
            'name'    => 'modes_suggeres',
            'type'    => 'custom_html',
            'value'   => '<datalist id="arc-modes">' . $modes->map(function ($m) {
                return '<option value="' . e($m) . '">';
            })->implode('') . '</datalist>',
            'wrapper' => ['class' => 'd-none'],
        ]);
        CRUD::addField([
            'name'    => 'date',
            'label'   => 'Date du versement',
            'type'    => 'date',
            'wrapper' => ['class' => 'form-group col-md-4'],
        ]);

        CRUD::addField([
            'name' => 'bordereau_script',
            'type' => 'custom_html',
            'value' => '<script>
                function generateBordereau() {
                    const chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
                    let bordereau = "";
                    for (let i = 0; i < 14; i++) {
                        bordereau += chars.charAt(Math.floor(Math.random() * chars.length));
                    }
                    return bordereau;
                }
                document.addEventListener("DOMContentLoaded", function() {
                    const bordereauField = document.querySelector("[name=bordereau]");
                    if (bordereauField && !bordereauField.value) {
                        bordereauField.value = generateBordereau();
                    }
                });
            </script>',
            'wrapper' => ['class' => 'd-none'],
        ]);
        $this->champTexte('bordereau', 'N° de bordereau', 'col-md-4', [
            'attributes' => ['readonly' => 'readonly', 'tabindex' => '-1', 'class' => 'form-control arc-calcule'],
            'hint'       => 'Attribué automatiquement.',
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

        CRUD::addColumn(['name' => 'date', 'type' => 'date', 'label' => 'Date du versement']);
        $this->colonneMontant('montant', 'Montant', ['suffix' => ' FCFA', 'wrapper' => ['element' => 'strong']]);
        CRUD::addColumn([
            'name'     => 'mode',
            'type'     => 'closure',
            'label'    => 'Mode de règlement',
            'escaped'  => true,
            'function' => function ($entry) {
                return \App\Models\Paiement::libelleMoyen($entry->mode);
            },
        ]);
        CRUD::addColumn(['name' => 'bordereau', 'type' => 'text', 'label' => 'N° de bordereau']);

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
            'name' => 'dette_id',
            'label' => 'Dette',
            'type' => 'closure',
            'escaped' => true,
            'function' => function ($entry) {
                if (empty($entry->dette_id)) {
                    return '—';
                }

                $dette = \App\Models\Dette::find((string) $entry->dette_id);

                return $dette ? $dette->intitule : '—';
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
    }
}

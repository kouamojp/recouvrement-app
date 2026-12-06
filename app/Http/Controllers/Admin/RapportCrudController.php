<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Traits\ColonnesRecouvrement;
use App\Http\Controllers\Admin\Traits\RechercheMongo;
use App\Http\Requests\RapportRequest;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

/**
 * Class RapportCrudController
 * @package App\Http\Controllers\Admin
 * @property-read \Backpack\CRUD\app\Library\CrudPanel\CrudPanel $crud
 */
class RapportCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;
    use RechercheMongo;
    use ColonnesRecouvrement;

    /**
     * Configure the CrudPanel object. Apply settings to all operations.
     * 
     * @return void
     */
    public function setup()
    {
        CRUD::setModel(\App\Models\Rapport::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/rapport');
        CRUD::setEntityNameStrings('rapport', 'rapports');
        // Colonne select commentée pour MongoDB - elle déclenche Doctrine DBAL

    }

    /**
     * Define what happens when the List operation is loaded.
     * 
     * @see  https://backpackforlaravel.com/docs/crud-operation-list-entries
     * @return void
     */
    protected function setupListOperation()
    {
        // La liste garde les indicateurs d'avancement ; le détail des
        // échanges (appels, courriels, entretiens) reste dans l'aperçu.
        $this->colonnePartenaire();
        $this->colonneMontant('montant_creance', 'Créance estimée (FCFA)');
        $this->colonneMontant('nbre_dossier_transmi', 'Dossiers transmis');
        $this->colonneMontant('nbre_dossier_actif', 'Actifs');
        $this->colonneMontant('nbre_dossier_localiser', 'Localisés');
        $this->colonneMontant('negoc_en_cours', 'En négociation');
        $this->colonneMontant('protocol_signe', 'Protocoles signés');
        $this->colonneMontant('nbre_dossier_payement', 'En paiement');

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
        CRUD::setValidation(RapportRequest::class);

        $this->champSection('portefeuille', 'Portefeuille');
        CRUD::addField([
            'name'        => 'partenaire_id',
            'label'       => 'Partenaire',
            'type'        => 'select2_from_array',
            'options'     => self::optionsPartenaires(),
            'allows_null' => false,
            'wrapper'     => ['class' => 'form-group col-md-6'],
        ]);
        $this->champMontant('montant_creance', 'Créance estimée', ['wrapper' => ['class' => 'form-group col-md-6']]);

        $this->champSection('dossiers', 'Avancement des dossiers', 'Nombre de dossiers à chaque étape.');
        $this->champCompteur('nbre_dossier_transmi', 'Transmis', 'col-md-3');
        $this->champCompteur('nbre_dossier_actif', 'Actifs', 'col-md-3');
        $this->champCompteur('nbre_dossier_localiser', 'Débiteurs localisés', 'col-md-3');
        $this->champCompteur('nbre_dossier_payement', 'En paiement', 'col-md-3');

        $this->champSection('actions', 'Actions menées');
        $this->champCompteur('echange_tel', 'Échanges téléphoniques', 'col-md-4');
        $this->champCompteur('echange_email', 'Échanges par courriel', 'col-md-4');
        $this->champCompteur('trans_courier', 'Courriers transmis', 'col-md-4');
        $this->champCompteur('entr_physiq', 'Entretiens physiques', 'col-md-4');
        $this->champCompteur('negoc_en_cours', 'Négociations en cours', 'col-md-4');
        $this->champCompteur('protocol_signe', 'Protocoles signés', 'col-md-4');

        $this->champSection('appreciation', 'Appréciation');
        CRUD::addField([
            'name'       => 'commentaire',
            'label'      => 'Appréciation du débiteur',
            'type'       => 'textarea',
            'attributes' => ['rows' => 4],
            'wrapper'    => ['class' => 'form-group col-12'],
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

        // `escaped` est nécessaire, le type closure rend du HTML brut par défaut.
        CRUD::addColumn([
            'name' => 'partenaire_id',
            'label' => 'Partenaire',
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

        $this->colonneMontant('montant_creance', 'Créance estimée', ['suffix' => ' FCFA']);
        $this->colonneMontant('nbre_dossier_transmi', 'Dossiers transmis');
        $this->colonneMontant('nbre_dossier_actif', 'Dossiers actifs');
        $this->colonneMontant('nbre_dossier_localiser', 'Dossiers localisés');
        $this->colonneMontant('nbre_dossier_payement', 'Dossiers en paiement');
        $this->colonneMontant('entr_physiq', 'Entretiens physiques');
        $this->colonneMontant('trans_courier', 'Courriers transmis');
        $this->colonneMontant('negoc_en_cours', 'Négociations en cours');
        $this->colonneMontant('protocol_signe', 'Protocoles signés');
        $this->colonneMontant('echange_tel', 'Échanges téléphoniques');
        $this->colonneMontant('echange_email', 'Échanges par courriel');
        CRUD::addColumn(['name' => 'commentaire', 'type' => 'text', 'label' => 'Appréciation du débiteur']);
    }
}

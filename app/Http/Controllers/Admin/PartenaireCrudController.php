<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Traits\ColonnesRecouvrement;
use App\Http\Controllers\Admin\Traits\RechercheMongo;
use App\Http\Requests\PartenaireRequest;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

/**
 * Class PartenaireCrudController
 * @package App\Http\Controllers\Admin
 * @property-read \Backpack\CRUD\app\Library\CrudPanel\CrudPanel $crud
 */
class PartenaireCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation {
        store as traitStore;
    }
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
        CRUD::setModel(\App\Models\Partenaire::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/partenaire');
        CRUD::setEntityNameStrings('partenaire', 'partenaires');
       /* CRUD::addColumn([
            'label'     => "Debiteur",
            'name'      => 'Debiteurs',
            'type'         => 'select',
            'entity'    => 'debiteur',
            'attribute'      => 'societe_debitrice' 

        ]);*/
    }

    /**
     * Define what happens when the List operation is loaded.
     * 
     * @see  https://backpackforlaravel.com/docs/crud-operation-list-entries
     * @return void
     */
    protected function setupListOperation()
    {
        $this->colonneDouble('nom', 'Partenaire', 'nom', 'secteur');
        CRUD::addColumn(['name' => 'ville', 'type' => 'text', 'label' => 'Ville']);
        CRUD::addColumn(['name' => 'telephone', 'type' => 'text', 'label' => 'Téléphone']);
        CRUD::addColumn(['name' => 'email', 'type' => 'email', 'label' => 'Courriel']);
        $this->colonneEncours('partenaire', 'Créances en cours (FCFA)');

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
        CRUD::setValidation(PartenaireRequest::class);

        $this->champSection('entreprise', 'Entreprise créancière');
        $this->champTexte('nom', 'Nom');
        $this->champTexte('secteur', "Secteur d'activité", 'col-md-6', ['attributes' => ['placeholder' => 'Banque, BTP, Distribution…']]);

        $this->champSection('coordonnees', 'Coordonnées');
        $this->champTexte('ville', 'Ville', 'col-md-4');
        $this->champTexte('adresse', 'Adresse', 'col-md-8');
        $this->champTexte('telephone', 'Téléphone', 'col-md-6', ['attributes' => ['inputmode' => 'tel', 'placeholder' => '+237 6XX XX XX XX']]);

        $this->champSection('acces', "Accès à l'espace partenaire", 'Le partenaire se connecte avec ce courriel pour suivre ses créances et le rapport des agents.');
        CRUD::addField([
            'name'       => 'email',
            'label'      => 'Courriel',
            'type'       => 'email',
            'attributes' => ['autocomplete' => 'off'],
            'wrapper'    => ['class' => 'form-group col-md-6'],
        ]);
        $this->champMotDePasse();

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

        CRUD::addColumn(['name' => 'nom', 'type' => 'text', 'label' => 'Nom']);
        CRUD::addColumn(['name' => 'secteur', 'type' => 'text', 'label' => "Secteur d'activité"]);
        CRUD::addColumn(['name' => 'adresse', 'type' => 'text', 'label' => 'Adresse']);
        CRUD::addColumn(['name' => 'ville', 'type' => 'text', 'label' => 'Ville']);
        CRUD::addColumn(['name' => 'telephone', 'type' => 'text', 'label' => 'Téléphone']);
        CRUD::addColumn(['name' => 'email', 'type' => 'email', 'label' => 'Courriel']);

        $this->ligneSynthese('partenaire', 'Créances en cours');
        $this->ligneDettes('partenaire_id', 'Dettes confiées');
    }

    /**
     * Intercepter l'erreur de doublon MongoDB
     */
    public function store()
    {
        try {
            return $this->traitStore();
        } catch (\Exception $e) {
            // Vérifier si c'est une erreur de doublon MongoDB
            if (strpos($e->getMessage(), 'E11000 duplicate key error') !== false) {
                if (strpos($e->getMessage(), 'email') !== false) {
                    return redirect()->back()
                        ->withInput()
                        ->withErrors(['email' => '⚠️ ALERTE DOUBLON : Un partenaire avec cet email existe déjà dans la base de données !']);
                }
            }
            // Si ce n'est pas une erreur de doublon, relancer l'exception
            throw $e;
        }
    }
}

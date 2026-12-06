<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Traits\ColonnesRecouvrement;
use App\Http\Controllers\Admin\Traits\RechercheMongo;
use App\Http\Requests\AgentRequest;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

/**
 * Class AgentCrudController
 * @package App\Http\Controllers\Admin
 * @property-read \Backpack\CRUD\app\Library\CrudPanel\CrudPanel $crud
 */
class AgentCrudController extends CrudController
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
        CRUD::setModel(\App\Models\Agent::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/agent');
        CRUD::setEntityNameStrings('agent', 'agents');
    }

    /**
     * Define what happens when the List operation is loaded.
     * 
     * @see  https://backpackforlaravel.com/docs/crud-operation-list-entries
     * @return void
     */
    protected function setupListOperation()
    {
        $this->colonneDouble('nom', 'Agent', 'nom', 'prenom');
        CRUD::addColumn(['name' => 'telephone', 'type' => 'text', 'label' => 'Téléphone']);
        CRUD::addColumn(['name' => 'email', 'type' => 'email', 'label' => 'Courriel']);
        CRUD::addColumn([
            'name'        => '_portefeuille',
            'key'         => 'portefeuille',
            'label'       => 'Débiteurs suivis',
            'type'        => 'closure',
            'orderable'   => false,
            'searchLogic' => false,
            'function'    => function ($entry) {
                $n = self::agregat('agent', $entry->getKey())['debiteurs'];

                return $n === 0 ? '<span class="text-muted">Aucun</span>' : (string) $n;
            },
        ]);
        $this->colonneEncours('agent', 'Encours suivi (FCFA)');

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
        CRUD::setValidation(AgentRequest::class);

        // CRUD::setFromDb(); // Commenté pour MongoDB

        // Définir manuellement les champs pour MongoDB
        CRUD::addField(['name' => 'nom', 'type' => 'text', 'label' => 'Nom']);
        CRUD::addField(['name' => 'prenom', 'type' => 'text', 'label' => 'Prénom']);
        CRUD::addField(['name' => 'email', 'type' => 'email', 'label' => 'Email']);
        CRUD::addField([
            'name'  => 'password',
            'type'  => 'password',
            'label' => 'Mot de passe',
            'value' => '',
            'hint'  => 'À la modification, laissez vide pour conserver le mot de passe actuel.',
        ]);
        CRUD::addField(['name' => 'telephone', 'type' => 'text', 'label' => 'Téléphone']);

        $this->crud->replaceSaveActions(
            [
                'name' => 'Enregistrer',
                'visible' => function($crud) {
                    return true;
                },
                'redirect' => function($crud, $request, $itemId) {
                    return $crud->route;
                },
            ],
        );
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
        CRUD::addColumn(['name' => 'prenom', 'type' => 'text', 'label' => 'Prénom']);
        CRUD::addColumn(['name' => 'email', 'type' => 'email', 'label' => 'Email']);
        CRUD::addColumn(['name' => 'telephone', 'type' => 'text', 'label' => 'Téléphone']);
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
                        ->withErrors(['email' => '⚠️ ALERTE DOUBLON : Un agent avec cet email existe déjà dans la base de données !']);
                }
            }
            // Si ce n'est pas une erreur de doublon, relancer l'exception
            throw $e;
        }
    }
}

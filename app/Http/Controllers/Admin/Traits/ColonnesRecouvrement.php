<?php

namespace App\Http\Controllers\Admin\Traits;

use App\Models\Debiteur;
use App\Models\Dette;
use App\Models\Partenaire;
use App\Support\Montants;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;
use Carbon\Carbon;

/**
 * Colonnes partagées par les listes de l'administration.
 *
 * Les relations sont stockées en chaînes d'identifiants MongoDB : les colonnes
 * « select » de Backpack passent par Doctrine DBAL et sont inutilisables. On
 * résout donc les noms à la main, une seule requête par collection et par
 * requête HTTP, plutôt qu'un find() par ligne.
 */
trait ColonnesRecouvrement
{
    /** @var array<string, array<string, string>> */
    private static $nomsResolus = [];

    /** Espace fine insécable, séparateur de milliers en français. */
    protected static $milliers = "\u{202F}";

    protected static function nomDe($modele, $champ, $id)
    {
        if (empty($id)) {
            return null;
        }

        if (! isset(self::$nomsResolus[$modele])) {
            self::$nomsResolus[$modele] = $modele::all([$champ])->mapWithKeys(function ($m) use ($champ) {
                return [(string) $m->getKey() => (string) $m->{$champ}];
            })->all();
        }

        return self::$nomsResolus[$modele][(string) $id] ?? null;
    }

    protected static function formaterMontant($valeur)
    {
        return number_format(Montants::versEntier($valeur), 0, ',', self::$milliers);
    }

    /** Colonne numérique au format français. */
    protected function colonneMontant($nom, $libelle, array $options = [])
    {
        CRUD::addColumn(array_merge([
            'name'          => $nom,
            'label'         => $libelle,
            'type'          => 'number',
            'thousands_sep' => self::$milliers,
            'dec_point'     => ',',
        ], $options));
    }

    /**
     * Recherche par nom sur un champ qui stocke un identifiant : on cherche
     * d'abord les documents liés, puis on filtre sur leurs identifiants.
     */
    protected static function rechercheParNom($modele, $champNom, $champId)
    {
        return function ($query, $column, $terme) use ($modele, $champNom, $champId) {
            $ids = $modele::where($champNom, 'like', '%' . $terme . '%')->get(['_id'])
                ->map(function ($m) {
                    return (string) $m->getKey();
                })->all();

            $query->orWhereIn($champId, $ids);
        };
    }

    protected function colonneDebiteur(array $options = [])
    {
        CRUD::addColumn(array_merge([
            'name'        => 'debiteur_id',
            'key'         => 'debiteur_nom',
            'label'       => 'Débiteur',
            'type'        => 'closure',
            'escaped'     => true,
            'orderable'   => false,
            'function'    => function ($entry) {
                return self::nomDe(Debiteur::class, 'societe_debitrice', $entry->debiteur_id) ?: '—';
            },
            'searchLogic' => self::rechercheParNom(Debiteur::class, 'societe_debitrice', 'debiteur_id'),
        ], $options));
    }

    protected function colonnePartenaire(array $options = [])
    {
        CRUD::addColumn(array_merge([
            'name'        => 'partenaire_id',
            'key'         => 'partenaire_nom',
            'label'       => 'Partenaire',
            'type'        => 'closure',
            'escaped'     => true,
            'orderable'   => false,
            'function'    => function ($entry) {
                return self::nomDe(Partenaire::class, 'nom', $entry->partenaire_id) ?: '—';
            },
            'searchLogic' => self::rechercheParNom(Partenaire::class, 'nom', 'partenaire_id'),
        ], $options));
    }

    protected function colonneDette(array $options = [])
    {
        CRUD::addColumn(array_merge([
            'name'        => 'dette_id',
            'key'         => 'dette_intitule',
            'label'       => 'Dette',
            'type'        => 'closure',
            'escaped'     => true,
            'orderable'   => false,
            'function'    => function ($entry) {
                return self::nomDe(Dette::class, 'intitule', $entry->dette_id) ?: '—';
            },
            'searchLogic' => self::rechercheParNom(Dette::class, 'intitule', 'dette_id'),
        ], $options));
    }

    /**
     * Date d'échéance mise en évidence quand elle est dépassée et que la dette
     * n'est pas soldée.
     */
    protected function colonneEcheance($nom, $libelle)
    {
        CRUD::addColumn([
            'name'        => $nom,
            'label'       => $libelle,
            'type'        => 'closure',
            'orderable'   => true,
            'orderLogic'  => function ($query, $column, $sens) use ($nom) {
                return $query->orderBy($nom, $sens);
            },
            'searchLogic' => false,
            'function'    => function ($entry) use ($nom) {
                if (empty($entry->{$nom})) {
                    return '—';
                }

                try {
                    $date = Carbon::parse((string) $entry->{$nom})->locale(app()->getLocale())->startOfDay();
                } catch (\Exception $e) {
                    return e((string) $entry->{$nom});
                }

                $texte = e($date->isoFormat(config('backpack.base.default_date_format')));

                if (Montants::solde($entry) > 0 && $date->lt(Carbon::today())) {
                    return '<span class="text-danger font-weight-bold">' . $texte . '</span>'
                        . '<small class="d-block text-danger">en retard</small>';
                }

                return $texte;
            },
        ]);
    }
}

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

        $cle = $modele . '.' . $champ;

        if (! isset(self::$nomsResolus[$cle])) {
            self::$nomsResolus[$cle] = $modele::all([$champ])->mapWithKeys(function ($m) use ($champ) {
                return [(string) $m->getKey() => (string) $m->{$champ}];
            })->all();
        }

        return self::$nomsResolus[$cle][(string) $id] ?? null;
    }

    /** @var array<string, array<string, array{dossiers:int, reconnu:int, verse:int, solde:int, debiteurs:int}>> */
    private static $agregats = [];

    /**
     * Totaux des dettes regroupés par débiteur, par partenaire ou par agent
     * (via le débiteur suivi). Calculés une fois par requête.
     *
     * @param  string  $axe  debiteur | partenaire | agent
     */
    protected static function agregat($axe, $id)
    {
        if (! isset(self::$agregats[$axe])) {
            $agentDe = [];
            if ($axe === 'agent') {
                foreach (Debiteur::all(['agent_id']) as $debiteur) {
                    $agentDe[(string) $debiteur->getKey()] = (string) $debiteur->agent_id;
                }
            }

            $totaux = [];
            foreach (Dette::all(['debiteur_id', 'partenaire_id', 'montant_reconnu', 'montant_verse', 'solde']) as $dette) {
                $cle = $axe === 'agent'
                    ? ($agentDe[(string) $dette->debiteur_id] ?? '')
                    : (string) $dette->{$axe . '_id'};

                if ($cle === '') {
                    continue;
                }

                $t = $totaux[$cle] ?? ['dossiers' => 0, 'reconnu' => 0, 'verse' => 0, 'solde' => 0, 'debiteurs' => []];
                $t['dossiers']++;
                $t['reconnu'] += Montants::versEntier($dette->montant_reconnu);
                $t['verse'] += Montants::versEntier($dette->montant_verse);
                $t['solde'] += Montants::solde($dette);
                $t['debiteurs'][(string) $dette->debiteur_id] = true;
                $totaux[$cle] = $t;
            }

            if ($axe === 'agent') {
                // Un agent suit aussi des débiteurs sans dette enregistrée.
                foreach ($agentDe as $debiteurId => $agentId) {
                    if ($agentId === '') {
                        continue;
                    }
                    $t = $totaux[$agentId] ?? ['dossiers' => 0, 'reconnu' => 0, 'verse' => 0, 'solde' => 0, 'debiteurs' => []];
                    $t['debiteurs'][$debiteurId] = true;
                    $totaux[$agentId] = $t;
                }
            }

            self::$agregats[$axe] = array_map(function ($t) {
                $t['debiteurs'] = count($t['debiteurs']);
                return $t;
            }, $totaux);
        }

        return self::$agregats[$axe][(string) $id]
            ?? ['dossiers' => 0, 'reconnu' => 0, 'verse' => 0, 'solde' => 0, 'debiteurs' => 0];
    }

    /** Colonne « Encours » : reste dû, nombre de dossiers et taux de recouvrement. */
    protected function colonneEncours($axe, $libelle = 'Reste dû (FCFA)')
    {
        CRUD::addColumn([
            'name'        => '_encours',
            'key'         => 'encours',
            'label'       => $libelle,
            'type'        => 'closure',
            'orderable'   => false,
            'searchLogic' => false,
            'function'    => function ($entry) use ($axe) {
                $t = self::agregat($axe, $entry->getKey());

                if ($t['dossiers'] === 0) {
                    return '<span class="text-muted">Aucune dette</span>';
                }

                $taux = $t['reconnu'] > 0 ? round($t['verse'] / $t['reconnu'] * 100) : 0;

                return '<strong>' . self::formaterMontant($t['solde']) . '</strong>'
                    . '<small class="d-block text-muted">' . $t['dossiers'] . ' ' . ($t['dossiers'] > 1 ? 'dossiers' : 'dossier')
                    . ', ' . $taux . "\u{00A0}% recouvré</small>";
            },
        ]);
    }

    /** Valeur principale en gras, détail en dessous (escapés tous les deux). */
    protected function colonneDouble($nom, $libelle, $principal, $secondaire)
    {
        CRUD::addColumn([
            'name'        => $nom,
            'label'       => $libelle,
            'type'        => 'closure',
            'orderable'   => true,
            'orderLogic'  => function ($query, $column, $sens) use ($nom) {
                return $query->orderBy($nom, $sens);
            },
            'searchLogic' => function ($query, $column, $terme) use ($principal, $secondaire) {
                $query->orWhere($principal, 'like', '%' . $terme . '%')
                    ->orWhere($secondaire, 'like', '%' . $terme . '%');
            },
            'function'    => function ($entry) use ($principal, $secondaire) {
                $haut = trim((string) $entry->{$principal});
                $bas = trim((string) $entry->{$secondaire});

                return '<strong>' . e($haut !== '' ? $haut : '—') . '</strong>'
                    . ($bas !== '' ? '<small class="d-block text-muted">' . e($bas) . '</small>' : '');
            },
        ]);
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

    /*
    |--------------------------------------------------------------------------
    | Formulaires
    |--------------------------------------------------------------------------
    */

    /** Intertitre de section dans un formulaire (n'est pas enregistré). */
    protected function champSection($cle, $titre, $aide = null)
    {
        CRUD::addField([
            'name'    => 'section_' . $cle,
            'type'    => 'custom_html',
            'value'   => '<h3 class="arc-section">' . e($titre) . '</h3>'
                . ($aide ? '<p class="arc-section-aide">' . e($aide) . '</p>' : ''),
            'wrapper' => ['class' => 'form-group col-12 arc-section-wrap'],
        ]);
    }

    /** Montant en FCFA, entier positif. */
    protected function champMontant($nom, $libelle, array $options = [])
    {
        CRUD::addField(array_merge([
            'name'       => $nom,
            'label'      => $libelle,
            'type'       => 'number',
            'suffix'     => 'FCFA',
            'attributes' => ['min' => 0, 'step' => 1, 'inputmode' => 'numeric'],
            'wrapper'    => ['class' => 'form-group col-md-4'],
        ], $options));
    }

    /** Compteur (nombre de dossiers, d'appels…). */
    protected function champCompteur($nom, $libelle, $colonnes = 'col-md-4', array $options = [])
    {
        CRUD::addField(array_merge([
            'name'       => $nom,
            'label'      => $libelle,
            'type'       => 'number',
            'attributes' => ['min' => 0, 'step' => 1, 'inputmode' => 'numeric'],
            'wrapper'    => ['class' => 'form-group ' . $colonnes],
        ], $options));
    }

    /** Champ texte sur une largeur donnée. */
    protected function champTexte($nom, $libelle, $colonnes = 'col-md-6', array $options = [])
    {
        CRUD::addField(array_merge([
            'name'    => $nom,
            'label'   => $libelle,
            'type'    => 'text',
            'wrapper' => ['class' => 'form-group ' . $colonnes],
        ], $options));
    }

    /** Mot de passe de l'espace en ligne, jamais prérempli. */
    protected function champMotDePasse($colonnes = 'col-md-6')
    {
        CRUD::addField([
            'name'       => 'password',
            'label'      => 'Mot de passe',
            'type'       => 'password',
            'value'      => '',
            'attributes' => ['autocomplete' => 'new-password'],
            'hint'       => 'Au moins 8 caractères. À la modification, laissez vide pour conserver le mot de passe actuel.',
            'wrapper'    => ['class' => 'form-group ' . $colonnes],
        ]);
    }

    protected static function optionsDebiteurs()
    {
        return Debiteur::all(['societe_debitrice', 'ville'])->sortBy('societe_debitrice')->mapWithKeys(function ($d) {
            return [(string) $d->getKey() => trim($d->societe_debitrice . ($d->ville ? ' (' . $d->ville . ')' : ''))];
        })->all();
    }

    protected static function optionsPartenaires()
    {
        return Partenaire::all(['nom'])->sortBy('nom')->mapWithKeys(function ($p) {
            return [(string) $p->getKey() => (string) $p->nom];
        })->all();
    }

    /** Les intitulés se répètent d'un débiteur à l'autre : on ajoute le débiteur. */
    protected static function optionsDettes()
    {
        return Dette::all(['intitule', 'debiteur_id', 'solde', 'montant_reconnu', 'montant_verse'])->mapWithKeys(function ($d) {
            $debiteur = self::nomDe(Debiteur::class, 'societe_debitrice', $d->debiteur_id) ?: 'Débiteur inconnu';

            return [(string) $d->getKey() => $debiteur . ' : ' . $d->intitule
                . ' (reste ' . self::formaterMontant(Montants::solde($d)) . ' FCFA)'];
        })->sort()->all();
    }

    /** Après enregistrement, retour à la liste. */
    protected function enregistrerEtRevenir()
    {
        $this->crud->replaceSaveActions([
            'name'     => 'Enregistrer',
            'visible'  => function ($crud) {
                return true;
            },
            'redirect' => function ($crud, $request, $itemId) {
                return $crud->route;
            },
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Aperçus
    |--------------------------------------------------------------------------
    */

    /** Ligne d'aperçu rendue par une fonction qui renvoie du HTML déjà échappé. */
    protected function ligneApercu($cle, $libelle, callable $rendu)
    {
        CRUD::addColumn([
            'name'     => '_' . $cle,
            'key'      => $cle,
            'label'    => $libelle,
            'type'     => 'closure',
            'escaped'  => false,
            'function' => $rendu,
        ]);
    }

    /** Synthèse « reste dû, n dossiers, x % recouvré » pour un axe donné. */
    protected function ligneSynthese($axe, $libelle = 'Reste dû')
    {
        $this->ligneApercu('synthese', $libelle, function ($entry) use ($axe) {
            $t = self::agregat($axe, $entry->getKey());

            if ($t['dossiers'] === 0) {
                return '<span class="text-muted">Aucune dette enregistrée</span>';
            }

            $taux = $t['reconnu'] > 0 ? round($t['verse'] / $t['reconnu'] * 100) : 0;

            return '<strong>' . self::formaterMontant($t['solde']) . ' FCFA</strong>'
                . '<small class="d-block text-muted">sur ' . self::formaterMontant($t['reconnu']) . ' FCFA reconnus, '
                . $taux . "\u{00A0}% recouvré, " . $t['dossiers'] . ' ' . ($t['dossiers'] > 1 ? 'dossiers' : 'dossier') . '</small>';
        });
    }

    /** Liste de dettes liées (par débiteur ou par partenaire), avec lien vers chacune. */
    protected function ligneDettes($champ, $libelle = 'Dettes')
    {
        $this->ligneApercu('dettes', $libelle, function ($entry) use ($champ) {
            $dettes = Dette::where($champ, (string) $entry->getKey())->get();

            if ($dettes->isEmpty()) {
                return '<span class="text-muted">Aucune</span>';
            }

            return '<ul class="arc-liste">' . $dettes->map(function ($d) use ($champ) {
                $autre = $champ === 'debiteur_id'
                    ? self::nomDe(Partenaire::class, 'nom', $d->partenaire_id)
                    : self::nomDe(Debiteur::class, 'societe_debitrice', $d->debiteur_id);

                return '<li><a href="' . e(backpack_url('dette/' . $d->getKey() . '/show')) . '">' . e($d->intitule) . '</a>'
                    . ($autre ? ' <span class="text-muted">' . e($autre) . '</span>' : '')
                    . '<span class="arc-liste-montant">' . self::formaterMontant(Montants::solde($d)) . ' FCFA</span></li>';
            })->implode('') . '</ul>';
        });
    }
}

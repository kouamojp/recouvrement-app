<?php

namespace App\Support;

use App\Models\Agent;
use App\Models\Debiteur;
use App\Models\Dette;
use App\Models\Partenaire;
use App\Models\Recu;
use Carbon\Carbon;

/**
 * Indicateurs du tableau de bord de l'administration.
 *
 * Tout est calculé en PHP à partir des collections : les montants des dettes
 * sont stockés en chaînes (voir Montants::versEntier), ce qui interdit les
 * agrégations côté MongoDB.
 */
class TableauDeBord
{
    /** Nombre de mois affichés dans l'histogramme des encaissements. */
    const MOIS_HISTORIQUE = 12;

    /** Horizon, en jours, des échéances « à venir ». */
    const HORIZON_ECHEANCES = 30;

    public static function calculer(?Carbon $aujourdhui = null)
    {
        $aujourdhui = ($aujourdhui ?: Carbon::now())->copy()->locale('fr')->startOfDay();

        $dettes = Dette::all();
        $recus = Recu::all();
        $debiteurs = self::indexer(Debiteur::all());
        $partenaires = self::indexer(Partenaire::all());

        $synthese = Montants::synthese($dettes);
        $dossiers = self::dossiers($dettes, $debiteurs, $partenaires);

        return [
            'aujourdhui'  => $aujourdhui,
            'synthese'    => $synthese + [
                'conteste' => max(0, $synthese['montant_reclame'] - $synthese['montant_reconnu']),
            ],
            'compteurs'   => [
                'debiteurs'   => $debiteurs->count(),
                'partenaires' => $partenaires->count(),
                'agents'      => Agent::count(),
                'ouverts'     => $dossiers->where('solde', '>', 0)->count(),
                'soldes'      => $dossiers->where('solde', '<=', 0)->count(),
            ],
            'encaissements' => self::encaissements($recus, $aujourdhui),
            'modes'         => self::modes($recus),
            'echeances'     => self::echeances($dossiers, $aujourdhui),
            'encours'       => $dossiers->sortByDesc('solde')->take(6)->values(),
            'clients'       => self::clients($dossiers),
            'derniers_recus'=> self::derniersRecus($recus, $debiteurs),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Formatage
    |--------------------------------------------------------------------------
    */

    /** 1234567 → « 1 234 567 » (espace fine insécable). */
    public static function montant($valeur)
    {
        return number_format((int) $valeur, 0, ',', "\u{202F}");
    }

    /** 1234567 → « 1,2 M » ; 45000 → « 45 k ». */
    public static function abrege($valeur)
    {
        $valeur = (int) $valeur;

        if (abs($valeur) >= 1000000) {
            return number_format($valeur / 1000000, 1, ',', "\u{202F}") . "\u{00A0}M";
        }

        if (abs($valeur) >= 1000) {
            return number_format($valeur / 1000, 0, ',', "\u{202F}") . "\u{00A0}k";
        }

        return (string) $valeur;
    }

    public static function pourcentage($valeur, $decimales = 1)
    {
        return number_format((float) $valeur, $decimales, ',', "\u{202F}") . "\u{00A0}%";
    }

    /*
    |--------------------------------------------------------------------------
    | Calculs
    |--------------------------------------------------------------------------
    */

    private static function indexer($modeles)
    {
        return $modeles->keyBy(function ($modele) {
            return (string) $modele->getKey();
        });
    }

    /** Une ligne normalisée par dette, avec les noms résolus. */
    private static function dossiers($dettes, $debiteurs, $partenaires)
    {
        return $dettes->map(function ($dette) use ($debiteurs, $partenaires) {
            $reconnu = Montants::versEntier($dette->montant_reconnu);
            $verse = Montants::versEntier($dette->montant_verse);
            $debiteur = $debiteurs->get((string) $dette->debiteur_id);
            $partenaire = $partenaires->get((string) $dette->partenaire_id);

            return (object) [
                'id'            => (string) $dette->getKey(),
                'intitule'      => $dette->intitule,
                'debiteur'      => $debiteur ? $debiteur->societe_debitrice : 'Débiteur supprimé',
                'ville'         => $debiteur ? $debiteur->ville : null,
                'partenaire_id' => (string) $dette->partenaire_id,
                'partenaire'    => $partenaire ? $partenaire->nom : 'Client supprimé',
                'reconnu'       => $reconnu,
                'verse'         => $verse,
                'solde'         => Montants::solde($dette),
                'taux'          => $reconnu > 0 ? min(100, $verse / $reconnu * 100) : 0,
                'echeance'      => self::date($dette->date_echeance_mensuelle),
            ];
        });
    }

    /** Totaux mensuels des reçus et cumul de l'année en cours. */
    private static function encaissements($recus, Carbon $aujourdhui)
    {
        $mois = [];
        $debut = $aujourdhui->copy()->startOfMonth()->subMonths(self::MOIS_HISTORIQUE - 1);

        for ($i = 0; $i < self::MOIS_HISTORIQUE; $i++) {
            $m = $debut->copy()->addMonths($i);
            $mois[$m->format('Y-m')] = [
                'libelle' => rtrim($m->isoFormat('MMM'), '.'),
                'complet' => $m->isoFormat('MMMM YYYY'),
                'annee'   => $m->year,
                'total'   => 0,
                'nombre'  => 0,
            ];
        }

        $anneeEnCours = 0;
        $anneePrecedente = 0;
        $debutAnnee = $aujourdhui->copy()->startOfYear();
        $memeDateAnPasse = $aujourdhui->copy()->subYear();
        $dernier = null;

        foreach ($recus as $recu) {
            $date = self::date($recu->date);
            if (! $date) {
                continue;
            }

            $montant = Montants::versEntier($recu->montant);
            $cle = $date->format('Y-m');

            if (isset($mois[$cle])) {
                $mois[$cle]['total'] += $montant;
                $mois[$cle]['nombre']++;
            }

            if ($date->between($debutAnnee, $aujourdhui)) {
                $anneeEnCours += $montant;
            } elseif ($date->between($debutAnnee->copy()->subYear(), $memeDateAnPasse)) {
                $anneePrecedente += $montant;
            }

            if (! $dernier || $date->gt($dernier)) {
                $dernier = $date;
            }
        }

        return [
            'mois'             => array_values($mois),
            'maximum'          => max(1, max(array_column($mois, 'total'))),
            'total_periode'    => array_sum(array_column($mois, 'total')),
            'annee_en_cours'   => $anneeEnCours,
            'annee_precedente' => $anneePrecedente,
            'dernier'          => $dernier,
        ];
    }

    /** Répartition des reçus par mode de règlement. */
    /** Les modes saisis par l'API de paiement sont des codes ; l'admin, du texte libre. */
    private static function libelleMode($mode)
    {
        $libelles = [
            'carte'        => 'Carte bancaire',
            'orange_money' => 'Orange Money',
            'mtn_momo'     => 'MTN MoMo',
            'paypal'       => 'PayPal',
        ];
        $mode = trim((string) $mode);

        return $libelles[$mode] ?? ($mode !== '' ? $mode : 'Non précisé');
    }

    private static function modes($recus)
    {
        $modes = $recus->groupBy(function ($recu) {
            return self::libelleMode($recu->mode);
        })->map(function ($groupe, $libelle) {
            return (object) [
                'libelle' => $libelle,
                'nombre'  => $groupe->count(),
                'total'   => $groupe->sum(function ($recu) {
                    return Montants::versEntier($recu->montant);
                }),
            ];
        })->sortByDesc('total')->values();

        $total = max(1, $modes->sum('total'));

        return $modes->map(function ($mode) use ($total) {
            $mode->part = $mode->total / $total * 100;
            return $mode;
        });
    }

    /** Dossiers non soldés dont l'échéance est dépassée ou proche. */
    private static function echeances($dossiers, Carbon $aujourdhui)
    {
        $limite = $aujourdhui->copy()->addDays(self::HORIZON_ECHEANCES);

        $ouverts = $dossiers->filter(function ($d) {
            return $d->solde > 0 && $d->echeance;
        });

        $enRetard = $ouverts->filter(function ($d) use ($aujourdhui) {
            return $d->echeance->lt($aujourdhui);
        })->sortBy(function ($d) {
            return $d->echeance->timestamp;
        });

        $aVenir = $ouverts->filter(function ($d) use ($aujourdhui, $limite) {
            return $d->echeance->between($aujourdhui, $limite);
        })->sortBy(function ($d) {
            return $d->echeance->timestamp;
        });

        return [
            'en_retard'         => $enRetard->values(),
            'a_venir'           => $aVenir->values(),
            'montant_en_retard' => $enRetard->sum('solde'),
            'horizon'           => self::HORIZON_ECHEANCES,
        ];
    }

    /** Performance de recouvrement par client (partenaire). */
    private static function clients($dossiers)
    {
        return $dossiers->groupBy('partenaire_id')->map(function ($groupe) {
            $reconnu = $groupe->sum('reconnu');
            $verse = $groupe->sum('verse');

            return (object) [
                'id'       => $groupe->first()->partenaire_id,
                'nom'      => $groupe->first()->partenaire,
                'dossiers' => $groupe->count(),
                'reconnu'  => $reconnu,
                'verse'    => $verse,
                'solde'    => $groupe->sum('solde'),
                'taux'     => $reconnu > 0 ? min(100, $verse / $reconnu * 100) : 0,
            ];
        })->sortByDesc('solde')->take(6)->values();
    }

    private static function derniersRecus($recus, $debiteurs)
    {
        return $recus->map(function ($recu) use ($debiteurs) {
            $debiteur = $debiteurs->get((string) $recu->debiteur_id);

            return (object) [
                'id'        => (string) $recu->getKey(),
                'bordereau' => $recu->bordereau,
                'montant'   => Montants::versEntier($recu->montant),
                'mode'      => self::libelleMode($recu->mode),
                'date'      => self::date($recu->date),
                'debiteur'  => $debiteur ? $debiteur->societe_debitrice : 'Débiteur supprimé',
            ];
        })->filter(function ($recu) {
            return $recu->date !== null;
        })->sortByDesc(function ($recu) {
            return $recu->date->timestamp;
        })->take(6)->values();
    }

    /** Les dates sont saisies en chaînes « Y-m-d » ; on tolère le reste. */
    private static function date($valeur)
    {
        if (empty($valeur)) {
            return null;
        }

        if ($valeur instanceof \MongoDB\BSON\UTCDateTime) {
            return Carbon::instance($valeur->toDateTime())->locale('fr')->startOfDay();
        }

        if ($valeur instanceof \DateTimeInterface) {
            return Carbon::instance($valeur)->locale('fr')->startOfDay();
        }

        try {
            return Carbon::parse((string) $valeur)->locale('fr')->startOfDay();
        } catch (\Exception $e) {
            return null;
        }
    }
}

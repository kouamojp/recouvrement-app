@extends(backpack_view('blank'))

@php
    use App\Support\TableauDeBord as T;

    $tdb = T::calculer();
    $s = $tdb['synthese'];
    $enc = $tdb['encaissements'];
    $ech = $tdb['echeances'];
    $cpt = $tdb['compteurs'];
    $auj = $tdb['aujourdhui'];

    // Les trois parts du montant réclamé : encaissé, reste dû, contesté.
    $base = max(1, $s['montant_reclame']);
    $parts = [
        'verse'    => $s['montant_verse'] / $base * 100,
        'solde'    => max(0, $s['solde']) / $base * 100,
        'conteste' => $s['conteste'] / $base * 100,
    ];

    $evolution = $enc['annee_precedente'] > 0
        ? ($enc['annee_en_cours'] - $enc['annee_precedente']) / $enc['annee_precedente'] * 100
        : null;
@endphp

@push('after_styles')
<style>
    .tdb {
        --tdb-ink: #1d2733;
        --tdb-muted: #5a6573;
        --tdb-line: #e1e5ea;
        --tdb-surface: #ffffff;
        --tdb-sunken: #f5f7f9;
        --tdb-recu: #1c6b56;
        --tdb-recu-soft: #d7ebe4;
        --tdb-du: #e2a10b;
        --tdb-du-ink: #835700;
        --tdb-conteste: #c6ccd4;
        --tdb-retard: #b42318;
        --tdb-retard-soft: #fdecea;
        --tdb-radius: 6px;
        color: var(--tdb-ink);
        font-variant-numeric: tabular-nums;
        padding-bottom: 2rem;
    }
    .tdb ::selection { background: #fbe3a6; color: var(--tdb-ink); }
    .tdb a { color: var(--tdb-ink); text-decoration-color: rgba(29, 39, 51, .35); text-underline-offset: 3px; }
    .tdb a:hover { color: var(--tdb-recu); text-decoration-color: currentColor; }
    .tdb a:focus-visible { outline: 2px solid var(--tdb-du-ink); outline-offset: 2px; border-radius: 2px; }

    /* En-tête */
    .tdb-tete { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: .75rem 2rem; margin: 1.5rem 0 1.25rem; }
    .tdb-tete h1 { font-size: 1.75rem; font-weight: 600; letter-spacing: -.01em; margin: 0 0 .2rem; }
    .tdb-tete p { margin: 0; color: var(--tdb-muted); }
    .tdb-annuaire { display: flex; gap: 1.25rem; margin: 0; padding: 0; list-style: none; color: var(--tdb-muted); }
    .tdb-annuaire strong { color: var(--tdb-ink); font-weight: 600; margin-right: .2rem; }

    /* Panneaux */
    .tdb-panneau { background: var(--tdb-surface); border: 1px solid var(--tdb-line); border-radius: var(--tdb-radius); padding: 1.25rem 1.5rem; height: 100%; }
    .tdb-panneau-tete { display: flex; align-items: baseline; justify-content: space-between; gap: 1rem; margin-bottom: 1rem; }
    .tdb-panneau h2 { font-size: 1.0625rem; font-weight: 600; margin: 0; }
    .tdb-panneau-tete a { font-size: .875rem; white-space: nowrap; }
    .tdb-note { color: var(--tdb-muted); font-size: .875rem; margin: 0; }
    .tdb-grille { display: grid; gap: 1.25rem; margin-bottom: 1.25rem; }
    .tdb-grille--2-1 { grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); }
    .tdb-grille--1-1 { grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr); }
    @media (max-width: 991.98px) {
        .tdb-grille--2-1, .tdb-grille--1-1 { grid-template-columns: minmax(0, 1fr); }
    }

    /* Situation globale */
    .tdb-situation { padding: 1.5rem 1.75rem 1.25rem; }
    .tdb-reste { display: flex; flex-wrap: wrap; align-items: baseline; gap: .25rem 1rem; }
    .tdb-reste-montant { font-size: 2.5rem; font-weight: 600; letter-spacing: -.02em; line-height: 1.1; }
    .tdb-reste-montant small { font-size: 1rem; font-weight: 400; color: var(--tdb-muted); letter-spacing: 0; margin-left: .3rem; }
    .tdb-reste-phrase { color: var(--tdb-muted); margin: .35rem 0 1.25rem; max-width: 62ch; }
    .tdb-reste-phrase strong { color: var(--tdb-ink); font-weight: 600; }

    .tdb-circuit { display: flex; height: 18px; border-radius: 3px; overflow: hidden; background: var(--tdb-sunken); }
    .tdb-circuit span { display: block; height: 100%; }
    .tdb-c-verse { background: var(--tdb-recu); }
    .tdb-c-solde { background: var(--tdb-du); }
    .tdb-c-conteste { background: repeating-linear-gradient(135deg, var(--tdb-conteste) 0 4px, #e4e8ec 4px 8px); }
    .tdb-legende { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; margin: .9rem 0 0; padding: 0; list-style: none; }
    .tdb-legende li { display: grid; grid-template-columns: 10px 1fr; column-gap: .55rem; }
    .tdb-legende i { width: 10px; height: 10px; border-radius: 2px; margin-top: .4rem; }
    .tdb-legende .tdb-l-titre { color: var(--tdb-muted); font-size: .875rem; }
    .tdb-legende .tdb-l-valeur { grid-column: 2; font-weight: 600; }
    .tdb-legende .tdb-l-valeur span { font-weight: 400; color: var(--tdb-muted); margin-left: .35rem; }
    @media (max-width: 575.98px) {
        .tdb-legende { grid-template-columns: minmax(0, 1fr); }
        .tdb-reste-montant { font-size: 2rem; }
    }

    .tdb-indicateurs { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin: 1.5rem -1.75rem -1.25rem; border-top: 1px solid var(--tdb-line); }
    .tdb-indicateur { padding: 1rem 1.75rem 1.1rem; border-left: 1px solid var(--tdb-line); }
    .tdb-indicateur:first-child { border-left: 0; }
    .tdb-indicateur dt { font-weight: 400; color: var(--tdb-muted); font-size: .875rem; }
    .tdb-indicateur dd { margin: .15rem 0 0; }
    .tdb-indicateur .tdb-valeur { display: block; font-size: 1.375rem; font-weight: 600; line-height: 1.25; }
    .tdb-indicateur .tdb-detail { display: block; font-size: .8125rem; color: var(--tdb-muted); margin-top: .15rem; }
    .tdb-indicateur--alerte .tdb-valeur { color: var(--tdb-retard); }
    .tdb-hausse { color: var(--tdb-recu); }
    .tdb-baisse { color: var(--tdb-retard); }
    @media (max-width: 991.98px) {
        .tdb-indicateurs { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .tdb-indicateur:nth-child(3) { border-left: 0; }
        .tdb-indicateur:nth-child(n+3) { border-top: 1px solid var(--tdb-line); }
    }
    @media (max-width: 575.98px) {
        .tdb-indicateurs { grid-template-columns: minmax(0, 1fr); }
        .tdb-indicateur { border-left: 0; }
        .tdb-indicateur + .tdb-indicateur { border-top: 1px solid var(--tdb-line); }
    }

    /* Histogramme mensuel */
    .tdb-histo { display: grid; grid-template-columns: repeat({{ count($enc['mois']) }}, minmax(0, 1fr)); gap: .5rem; align-items: end; height: 260px; margin: 0; padding: 0 0 .25rem; list-style: none; border-bottom: 1px solid var(--tdb-line); }
    .tdb-histo li { display: flex; flex-direction: column; justify-content: flex-end; align-items: center; height: 100%; min-width: 0; }
    .tdb-histo-valeur { font-size: .75rem; color: var(--tdb-muted); margin-bottom: .25rem; white-space: nowrap; }
    .tdb-histo-barre { width: 100%; max-width: 44px; background: var(--tdb-recu); border-radius: 3px 3px 0 0; min-height: 2px; transform-origin: bottom; }
    .tdb-histo li.tdb-vide .tdb-histo-barre { background: var(--tdb-line); }
    .tdb-histo li:hover .tdb-histo-barre { background: #145443; }
    .tdb-histo-mois { display: grid; grid-template-columns: repeat({{ count($enc['mois']) }}, minmax(0, 1fr)); gap: .5rem; margin: .4rem 0 0; padding: 0; list-style: none; font-size: .8125rem; color: var(--tdb-muted); text-align: center; }
    .tdb-histo-mois .tdb-courant { color: var(--tdb-ink); font-weight: 600; }
    @media (prefers-reduced-motion: no-preference) {
        .tdb-histo-barre { animation: tdb-pousse .7s cubic-bezier(.16, 1, .3, 1) both; animation-delay: calc(var(--i) * 35ms); }
        @keyframes tdb-pousse { from { transform: scaleY(.02); } to { transform: scaleY(1); } }
    }
    @media (max-width: 575.98px) {
        .tdb-histo-valeur { display: none; }
        .tdb-histo, .tdb-histo-mois { gap: .2rem; }
        .tdb-histo-mois { font-size: .75rem; }
        .tdb-histo-mois li:nth-child(even):not(.tdb-courant) { visibility: hidden; }
    }

    /* Modes de règlement */
    .tdb-modes { margin: 0; padding: 0; list-style: none; }
    .tdb-modes li + li { margin-top: .85rem; }
    .tdb-modes-ligne { display: flex; justify-content: space-between; gap: 1rem; font-size: .9375rem; }
    .tdb-modes-ligne span:last-child { font-weight: 600; white-space: nowrap; }
    .tdb-jauge { height: 6px; background: var(--tdb-sunken); border-radius: 3px; margin-top: .35rem; overflow: hidden; }
    .tdb-jauge span { display: block; height: 100%; background: var(--tdb-recu); border-radius: 3px; }

    /* Tableaux */
    .tdb-table { width: 100%; border-collapse: collapse; font-size: .9375rem; }
    .tdb-table th { font-weight: 400; color: var(--tdb-muted); font-size: .8125rem; text-align: left; padding: 0 .75rem .5rem; border-bottom: 1px solid var(--tdb-line); white-space: nowrap; }
    .tdb-table td { padding: .7rem .75rem; border-bottom: 1px solid var(--tdb-line); vertical-align: middle; }
    .tdb-table tr:last-child td { border-bottom: 0; }
    .tdb-table th:first-child, .tdb-table td:first-child { padding-left: 0; }
    .tdb-table th:last-child, .tdb-table td:last-child { padding-right: 0; }
    .tdb-table .tdb-num { text-align: right; white-space: nowrap; }
    .tdb-table tbody tr:hover { background: var(--tdb-sunken); }
    .tdb-table .tdb-sous { display: block; color: var(--tdb-muted); font-size: .8125rem; }
    .tdb-table .tdb-fort { font-weight: 600; }
    .tdb-taux { display: flex; align-items: center; gap: .6rem; justify-content: flex-end; }
    .tdb-taux .tdb-jauge { width: 64px; margin: 0; flex: none; }
    .tdb-defile { overflow-x: auto; }
    @media (max-width: 767.98px) {
        .tdb-cache-mobile { display: none; }
    }

    /* Échéances */
    .tdb-echeances { margin: 0; padding: 0; list-style: none; }
    .tdb-echeances li { display: grid; grid-template-columns: 3.25rem minmax(0, 1fr) auto; gap: .9rem; align-items: center; padding: .65rem 0; border-bottom: 1px solid var(--tdb-line); }
    .tdb-echeances li:last-child { border-bottom: 0; }
    .tdb-date { text-align: center; border: 1px solid var(--tdb-line); border-radius: 4px; padding: .2rem 0 .25rem; line-height: 1.1; }
    .tdb-date b { display: block; font-size: 1.125rem; font-weight: 600; }
    .tdb-date small { font-size: .75rem; color: var(--tdb-muted); }
    .tdb-echeances .tdb-retard .tdb-date { border-color: #f3c2bd; background: var(--tdb-retard-soft); }
    .tdb-echeances .tdb-retard .tdb-date small { color: var(--tdb-retard); }
    .tdb-ech-qui { min-width: 0; }
    .tdb-ech-qui a, .tdb-ech-qui span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .tdb-ech-qui a { font-weight: 600; text-decoration: none; }
    .tdb-ech-qui a:hover { text-decoration: underline; }
    .tdb-ech-qui span { color: var(--tdb-muted); font-size: .8125rem; }
    .tdb-ech-montant { text-align: right; white-space: nowrap; font-weight: 600; }
    .tdb-ech-montant small { display: block; font-weight: 400; font-size: .8125rem; color: var(--tdb-muted); }
    .tdb-retard .tdb-ech-montant small { color: var(--tdb-retard); }
    .tdb-echeances li.tdb-sep { display: block; font-size: .8125rem; color: var(--tdb-muted); padding: .9rem 0 .2rem; }
    .tdb-echeances li.tdb-sep:first-child { padding-top: 0; }

    .tdb-vide-msg { color: var(--tdb-muted); padding: 1.5rem 0; margin: 0; }
</style>
@endpush

@section('content')
<div class="tdb">

    <header class="tdb-tete">
        <div>
            <h1>Tableau de bord</h1>
            <p>Situation au {{ $auj->isoFormat('dddd D MMMM YYYY') }}. Montants en FCFA.</p>
        </div>
        <ul class="tdb-annuaire" aria-label="Annuaire">
            <li><a href="{{ backpack_url('debiteur') }}"><strong>{{ $cpt['debiteurs'] }}</strong>débiteurs</a></li>
            <li><a href="{{ backpack_url('partenaire') }}"><strong>{{ $cpt['partenaires'] }}</strong>clients</a></li>
            <li><a href="{{ backpack_url('agent') }}"><strong>{{ $cpt['agents'] }}</strong>agents</a></li>
        </ul>
    </header>

    @if ($s['nombre_dettes'] === 0)
        <section class="tdb-panneau">
            <h2>Aucune dette enregistrée</h2>
            <p class="tdb-note mt-2 mb-3">Les indicateurs de recouvrement apparaîtront dès qu'une première dette sera saisie.</p>
            <a class="btn btn-primary" href="{{ backpack_url('dette/create') }}">Ajouter une dette</a>
        </section>
    @else

    {{-- Situation globale : du montant réclamé au reste à recouvrer --}}
    <section class="tdb-panneau tdb-situation mb-4" aria-labelledby="tdb-situation-titre">
        <h2 id="tdb-situation-titre" class="tdb-note" style="font-weight:400;font-size:.9375rem">Reste à recouvrer</h2>
        <div class="tdb-reste">
            <span class="tdb-reste-montant">{{ T::montant($s['solde']) }}<small>FCFA</small></span>
        </div>
        <p class="tdb-reste-phrase">
            Sur <strong>{{ T::montant($s['montant_reconnu']) }}</strong> reconnus par les débiteurs,
            <strong>{{ T::pourcentage($s['taux_recouvrement']) }}</strong> ont déjà été encaissés.
            {{ $s['nombre_dettes'] }} dossiers, pour {{ T::montant($s['montant_reclame']) }} réclamés au total.
        </p>

        <div class="tdb-circuit" role="img"
             aria-label="Montant réclamé : {{ T::pourcentage($parts['verse']) }} encaissé, {{ T::pourcentage($parts['solde']) }} reste dû, {{ T::pourcentage($parts['conteste']) }} non reconnu">
            <span class="tdb-c-verse" style="width: {{ $parts['verse'] }}%"></span>
            <span class="tdb-c-solde" style="width: {{ $parts['solde'] }}%"></span>
            <span class="tdb-c-conteste" style="width: {{ $parts['conteste'] }}%"></span>
        </div>
        <ul class="tdb-legende">
            <li>
                <i class="tdb-c-verse" aria-hidden="true"></i>
                <span class="tdb-l-titre">Encaissé</span>
                <span class="tdb-l-valeur">{{ T::montant($s['montant_verse']) }}<span>{{ T::pourcentage($parts['verse'], 0) }}</span></span>
            </li>
            <li>
                <i class="tdb-c-solde" aria-hidden="true"></i>
                <span class="tdb-l-titre">Reconnu, reste dû</span>
                <span class="tdb-l-valeur">{{ T::montant($s['solde']) }}<span>{{ T::pourcentage($parts['solde'], 0) }}</span></span>
            </li>
            <li>
                <i class="tdb-c-conteste" aria-hidden="true"></i>
                <span class="tdb-l-titre">Réclamé, non reconnu</span>
                <span class="tdb-l-valeur">{{ T::montant($s['conteste']) }}<span>{{ T::pourcentage($parts['conteste'], 0) }}</span></span>
            </li>
        </ul>

        <dl class="tdb-indicateurs">
            <div class="tdb-indicateur">
                <dt>Taux de recouvrement</dt>
                <dd>
                    <span class="tdb-valeur">{{ T::pourcentage($s['taux_recouvrement']) }}</span>
                    <span class="tdb-detail">encaissé sur montant reconnu</span>
                </dd>
            </div>
            <div class="tdb-indicateur">
                <dt>Encaissé en {{ $auj->year }}</dt>
                <dd>
                    <span class="tdb-valeur">{{ T::montant($enc['annee_en_cours']) }}</span>
                    <span class="tdb-detail">
                        @if ($evolution !== null)
                            <span class="{{ $evolution >= 0 ? 'tdb-hausse' : 'tdb-baisse' }}">{{ $evolution >= 0 ? '+' : '−' }}{{ T::pourcentage(abs($evolution), 0) }}</span>
                            par rapport à {{ $auj->year - 1 }} à date
                        @else
                            aucun encaissement en {{ $auj->year - 1 }} à date
                        @endif
                    </span>
                </dd>
            </div>
            <div class="tdb-indicateur {{ $ech['en_retard']->count() ? 'tdb-indicateur--alerte' : '' }}">
                <dt>Échéances dépassées</dt>
                <dd>
                    <span class="tdb-valeur">{{ $ech['en_retard']->count() }} {{ $ech['en_retard']->count() > 1 ? 'dossiers' : 'dossier' }}</span>
                    <span class="tdb-detail">{{ T::montant($ech['montant_en_retard']) }} FCFA restant dus</span>
                </dd>
            </div>
            <div class="tdb-indicateur">
                <dt>Dossiers ouverts</dt>
                <dd>
                    <span class="tdb-valeur">{{ $cpt['ouverts'] }} sur {{ $s['nombre_dettes'] }}</span>
                    <span class="tdb-detail">{{ $cpt['soldes'] }} {{ $cpt['soldes'] > 1 ? 'dossiers soldés' : 'dossier soldé' }}</span>
                </dd>
            </div>
        </dl>
    </section>

    {{-- Encaissements --}}
    <div class="tdb-grille tdb-grille--2-1">
        <section class="tdb-panneau" aria-labelledby="tdb-histo-titre">
            <div class="tdb-panneau-tete">
                <h2 id="tdb-histo-titre">Encaissements des {{ count($enc['mois']) }} derniers mois</h2>
                <a href="{{ backpack_url('recu') }}">Voir les reçus</a>
            </div>
            @if ($enc['total_periode'] > 0)
                <ul class="tdb-histo">
                    @foreach ($enc['mois'] as $i => $m)
                        <li class="{{ $m['total'] ? '' : 'tdb-vide' }}"
                            title="{{ ucfirst($m['complet']) }} : {{ T::montant($m['total']) }} FCFA, {{ $m['nombre'] }} {{ $m['nombre'] > 1 ? 'reçus' : 'reçu' }}">
                            <span class="tdb-histo-valeur" aria-hidden="true">{{ $m['total'] ? T::abrege($m['total']) : '' }}</span>
                            <span class="tdb-histo-barre" style="height: {{ $m['total'] / $enc['maximum'] * 85 }}%; --i: {{ $i }}"></span>
                            <span class="sr-only">{{ ucfirst($m['complet']) }} : {{ T::montant($m['total']) }} FCFA</span>
                        </li>
                    @endforeach
                </ul>
                <ul class="tdb-histo-mois" aria-hidden="true">
                    @foreach ($enc['mois'] as $i => $m)
                        <li class="{{ $loop->last ? 'tdb-courant' : '' }}">{{ $m['libelle'] }}</li>
                    @endforeach
                </ul>
                <p class="tdb-note mt-3">
                    {{ T::montant($enc['total_periode']) }} FCFA encaissés sur la période.
                    @if ($enc['dernier'])
                        Dernier reçu le {{ $enc['dernier']->isoFormat('D MMMM YYYY') }}.
                    @endif
                </p>
            @else
                <p class="tdb-vide-msg">Aucun reçu enregistré sur les {{ count($enc['mois']) }} derniers mois.</p>
            @endif
        </section>

        <section class="tdb-panneau" aria-labelledby="tdb-modes-titre">
            <div class="tdb-panneau-tete">
                <h2 id="tdb-modes-titre">Modes de règlement</h2>
            </div>
            @if ($tdb['modes']->isNotEmpty())
                <ul class="tdb-modes">
                    @foreach ($tdb['modes'] as $mode)
                        <li>
                            <div class="tdb-modes-ligne">
                                <span>{{ $mode->libelle }} <span class="tdb-note">({{ $mode->nombre }})</span></span>
                                <span>{{ T::montant($mode->total) }}</span>
                            </div>
                            <div class="tdb-jauge" role="img" aria-label="{{ T::pourcentage($mode->part, 0) }} des encaissements">
                                <span style="width: {{ $mode->part }}%"></span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="tdb-vide-msg">Aucun reçu enregistré.</p>
            @endif
        </section>
    </div>

    {{-- Encours et échéances --}}
    <div class="tdb-grille tdb-grille--1-1">
        <section class="tdb-panneau" aria-labelledby="tdb-encours-titre">
            <div class="tdb-panneau-tete">
                <h2 id="tdb-encours-titre">Plus gros encours</h2>
                <a href="{{ backpack_url('dette') }}">Voir toutes les dettes</a>
            </div>
            <div class="tdb-defile">
                <table class="tdb-table">
                    <thead>
                        <tr>
                            <th scope="col">Débiteur</th>
                            <th scope="col" class="tdb-num tdb-cache-mobile">Recouvré</th>
                            <th scope="col" class="tdb-num">Reste dû</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tdb['encours'] as $d)
                            <tr>
                                <td>
                                    <a class="tdb-fort" href="{{ backpack_url('dette/'.$d->id.'/show') }}">{{ $d->debiteur }}</a>
                                    <span class="tdb-sous">{{ $d->intitule }}, pour {{ $d->partenaire }}</span>
                                </td>
                                <td class="tdb-num tdb-cache-mobile">
                                    <div class="tdb-taux">
                                        <span>{{ T::pourcentage($d->taux, 0) }}</span>
                                        <div class="tdb-jauge" aria-hidden="true"><span style="width: {{ $d->taux }}%"></span></div>
                                    </div>
                                </td>
                                <td class="tdb-num">
                                    <span class="tdb-fort">{{ T::montant($d->solde) }}</span>
                                    <span class="tdb-sous">sur {{ T::montant($d->reconnu) }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="tdb-panneau" aria-labelledby="tdb-ech-titre">
            <div class="tdb-panneau-tete">
                <h2 id="tdb-ech-titre">Échéances à suivre</h2>
            </div>
            @if ($ech['en_retard']->isEmpty() && $ech['a_venir']->isEmpty())
                <p class="tdb-vide-msg">Aucune échéance dépassée ni prévue dans les {{ $ech['horizon'] }} prochains jours.</p>
            @else
                <ul class="tdb-echeances">
                    @if ($ech['en_retard']->isNotEmpty())
                        <li class="tdb-sep">En retard, les plus anciennes d'abord</li>
                        @foreach ($ech['en_retard']->take(3) as $d)
                            @php $jours = $d->echeance->diffInDays($auj); @endphp
                            <li class="tdb-retard">
                                <div class="tdb-date"><b>{{ $d->echeance->day }}</b><small>{{ rtrim($d->echeance->isoFormat('MMM YY'), '.') }}</small></div>
                                <div class="tdb-ech-qui">
                                    <a href="{{ backpack_url('dette/'.$d->id.'/show') }}">{{ $d->debiteur }}</a>
                                    <span>{{ $d->intitule }}</span>
                                </div>
                                <div class="tdb-ech-montant">{{ T::montant($d->solde) }}<small>{{ $jours }} j de retard</small></div>
                            </li>
                        @endforeach
                        @if ($ech['en_retard']->count() > 3)
                            <li class="tdb-sep">Et {{ $ech['en_retard']->count() - 3 }} autres dossiers en retard.</li>
                        @endif
                    @endif
                    @if ($ech['a_venir']->isNotEmpty())
                        <li class="tdb-sep">Dans les {{ $ech['horizon'] }} prochains jours</li>
                        @foreach ($ech['a_venir']->take(3) as $d)
                            @php $jours = $auj->diffInDays($d->echeance); @endphp
                            <li>
                                <div class="tdb-date"><b>{{ $d->echeance->day }}</b><small>{{ rtrim($d->echeance->isoFormat('MMM YY'), '.') }}</small></div>
                                <div class="tdb-ech-qui">
                                    <a href="{{ backpack_url('dette/'.$d->id.'/show') }}">{{ $d->debiteur }}</a>
                                    <span>{{ $d->intitule }}</span>
                                </div>
                                <div class="tdb-ech-montant">{{ T::montant($d->solde) }}<small>{{ $jours === 0 ? "aujourd'hui" : 'dans '.$jours.' j' }}</small></div>
                            </li>
                        @endforeach
                    @endif
                </ul>
            @endif
        </section>
    </div>

    {{-- Clients et derniers reçus --}}
    <div class="tdb-grille tdb-grille--1-1">
        <section class="tdb-panneau" aria-labelledby="tdb-clients-titre">
            <div class="tdb-panneau-tete">
                <h2 id="tdb-clients-titre">Clients avec le plus d'encours</h2>
                <a href="{{ backpack_url('partenaire') }}">Voir les clients</a>
            </div>
            <div class="tdb-defile">
                <table class="tdb-table">
                    <thead>
                        <tr>
                            <th scope="col">Client</th>
                            <th scope="col" class="tdb-num tdb-cache-mobile">Encaissé</th>
                            <th scope="col" class="tdb-num">Taux</th>
                            <th scope="col" class="tdb-num">Reste dû</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tdb['clients'] as $c)
                            <tr>
                                <td>
                                    <a class="tdb-fort" href="{{ backpack_url('partenaire/'.$c->id.'/show') }}">{{ $c->nom }}</a>
                                    <span class="tdb-sous">{{ $c->dossiers }} {{ $c->dossiers > 1 ? 'dossiers' : 'dossier' }}</span>
                                </td>
                                <td class="tdb-num tdb-cache-mobile">{{ T::montant($c->verse) }}</td>
                                <td class="tdb-num">{{ T::pourcentage($c->taux, 0) }}</td>
                                <td class="tdb-num tdb-fort">{{ T::montant($c->solde) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="tdb-panneau" aria-labelledby="tdb-recus-titre">
            <div class="tdb-panneau-tete">
                <h2 id="tdb-recus-titre">Derniers reçus</h2>
                <a href="{{ backpack_url('recu') }}">Voir tous les reçus</a>
            </div>
            @if ($tdb['derniers_recus']->isEmpty())
                <p class="tdb-vide-msg">Aucun reçu enregistré.</p>
            @else
                <table class="tdb-table">
                    <thead>
                        <tr>
                            <th scope="col">Date</th>
                            <th scope="col">Débiteur</th>
                            <th scope="col" class="tdb-num">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tdb['derniers_recus'] as $r)
                            <tr>
                                <td class="text-nowrap">{{ $r->date->isoFormat('D MMM YYYY') }}</td>
                                <td>
                                    <a href="{{ backpack_url('recu/'.$r->id.'/show') }}">{{ $r->debiteur }}</a>
                                    <span class="tdb-sous">{{ $r->mode }}</span>
                                </td>
                                <td class="tdb-num tdb-fort">{{ T::montant($r->montant) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>

    @endif
</div>
@endsection

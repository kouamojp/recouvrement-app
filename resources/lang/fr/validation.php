<?php

/*
|--------------------------------------------------------------------------
| Messages de validation en français
|--------------------------------------------------------------------------
|
| Utilisés par l'administration, que le middleware LangueAdmin passe en
| français. L'API reste en anglais (locale de l'application).
|
*/

return [

    'accepted'             => 'Le champ :attribute doit être accepté.',
    'after'                => 'Le champ :attribute doit être une date postérieure au :date.',
    'after_or_equal'       => 'Le champ :attribute doit être une date postérieure ou égale au :date.',
    'alpha'                => 'Le champ :attribute ne peut contenir que des lettres.',
    'alpha_dash'           => 'Le champ :attribute ne peut contenir que des lettres, des chiffres, des tirets et des tirets bas.',
    'alpha_num'            => 'Le champ :attribute ne peut contenir que des lettres et des chiffres.',
    'array'                => 'Le champ :attribute doit être une liste.',
    'before'               => 'Le champ :attribute doit être une date antérieure au :date.',
    'before_or_equal'      => 'Le champ :attribute doit être une date antérieure ou égale au :date.',
    'between'              => [
        'numeric' => 'Le champ :attribute doit être compris entre :min et :max.',
        'file'    => 'Le fichier :attribute doit peser entre :min et :max Ko.',
        'string'  => 'Le champ :attribute doit contenir entre :min et :max caractères.',
        'array'   => 'Le champ :attribute doit contenir entre :min et :max éléments.',
    ],
    'boolean'              => 'Le champ :attribute doit être vrai ou faux.',
    'confirmed'            => 'La confirmation du champ :attribute ne correspond pas.',
    'date'                 => 'Le champ :attribute n\'est pas une date valide.',
    'date_equals'          => 'Le champ :attribute doit être une date égale au :date.',
    'date_format'          => 'Le champ :attribute ne correspond pas au format :format.',
    'different'            => 'Les champs :attribute et :other doivent être différents.',
    'digits'               => 'Le champ :attribute doit contenir :digits chiffres.',
    'digits_between'       => 'Le champ :attribute doit contenir entre :min et :max chiffres.',
    'email'                => 'Le champ :attribute doit être une adresse email valide.',
    'exists'               => 'La valeur choisie pour :attribute n\'existe pas.',
    'file'                 => 'Le champ :attribute doit être un fichier.',
    'filled'               => 'Le champ :attribute doit avoir une valeur.',
    'gt'                   => [
        'numeric' => 'Le champ :attribute doit être supérieur à :value.',
        'string'  => 'Le champ :attribute doit contenir plus de :value caractères.',
        'array'   => 'Le champ :attribute doit contenir plus de :value éléments.',
        'file'    => 'Le fichier :attribute doit peser plus de :value Ko.',
    ],
    'gte'                  => [
        'numeric' => 'Le champ :attribute doit être supérieur ou égal à :value.',
        'string'  => 'Le champ :attribute doit contenir au moins :value caractères.',
        'array'   => 'Le champ :attribute doit contenir au moins :value éléments.',
        'file'    => 'Le fichier :attribute doit peser au moins :value Ko.',
    ],
    'image'                => 'Le champ :attribute doit être une image.',
    'in'                   => 'La valeur choisie pour :attribute n\'est pas valide.',
    'integer'              => 'Le champ :attribute doit être un nombre entier.',
    'lt'                   => [
        'numeric' => 'Le champ :attribute doit être inférieur à :value.',
        'string'  => 'Le champ :attribute doit contenir moins de :value caractères.',
        'array'   => 'Le champ :attribute doit contenir moins de :value éléments.',
        'file'    => 'Le fichier :attribute doit peser moins de :value Ko.',
    ],
    'lte'                  => [
        'numeric' => 'Le champ :attribute doit être inférieur ou égal à :value.',
        'string'  => 'Le champ :attribute doit contenir au plus :value caractères.',
        'array'   => 'Le champ :attribute doit contenir au plus :value éléments.',
        'file'    => 'Le fichier :attribute doit peser au plus :value Ko.',
    ],
    'max'                  => [
        'numeric' => 'Le champ :attribute ne peut pas dépasser :max.',
        'file'    => 'Le fichier :attribute ne peut pas peser plus de :max Ko.',
        'string'  => 'Le champ :attribute ne peut pas contenir plus de :max caractères.',
        'array'   => 'Le champ :attribute ne peut pas contenir plus de :max éléments.',
    ],
    'mimes'                => 'Le champ :attribute doit être un fichier de type : :values.',
    'min'                  => [
        'numeric' => 'Le champ :attribute doit être au moins égal à :min.',
        'file'    => 'Le fichier :attribute doit peser au moins :min Ko.',
        'string'  => 'Le champ :attribute doit contenir au moins :min caractères.',
        'array'   => 'Le champ :attribute doit contenir au moins :min éléments.',
    ],
    'not_in'               => 'La valeur choisie pour :attribute n\'est pas valide.',
    'numeric'              => 'Le champ :attribute doit être un nombre.',
    'present'              => 'Le champ :attribute doit être présent.',
    'regex'                => 'Le format du champ :attribute n\'est pas valide.',
    'required'             => 'Le champ :attribute est obligatoire.',
    'required_if'          => 'Le champ :attribute est obligatoire quand :other vaut :value.',
    'required_unless'      => 'Le champ :attribute est obligatoire sauf si :other vaut :values.',
    'required_with'        => 'Le champ :attribute est obligatoire quand :values est renseigné.',
    'required_with_all'    => 'Le champ :attribute est obligatoire quand :values sont renseignés.',
    'required_without'     => 'Le champ :attribute est obligatoire quand :values n\'est pas renseigné.',
    'required_without_all' => 'Le champ :attribute est obligatoire quand aucun de :values n\'est renseigné.',
    'same'                 => 'Les champs :attribute et :other doivent être identiques.',
    'size'                 => [
        'numeric' => 'Le champ :attribute doit valoir :size.',
        'file'    => 'Le fichier :attribute doit peser :size Ko.',
        'string'  => 'Le champ :attribute doit contenir :size caractères.',
        'array'   => 'Le champ :attribute doit contenir :size éléments.',
    ],
    'string'               => 'Le champ :attribute doit être du texte.',
    'unique'               => 'Cette valeur de :attribute est déjà utilisée.',
    'url'                  => 'Le format de l\'URL :attribute n\'est pas valide.',

    'custom' => [],

    /*
    | Noms des champs, repris des libellés des formulaires.
    */
    'attributes' => [
        'email'                     => 'courriel',
        'password'                  => 'mot de passe',
        'nom'                       => 'nom',
        'prenom'                    => 'prénom',
        'telephone'                 => 'téléphone',
        'ville'                     => 'ville',
        'localisation'              => 'adresse',
        'secteur'                   => 'secteur',
        'societe_debitrice'         => 'raison sociale',
        'gerant'                    => 'gérant',
        'intitule'                  => 'intitulé',
        'montant_reclame'           => 'montant réclamé',
        'montant_reconnu'           => 'montant reconnu',
        'montant_verse'             => 'montant versé',
        'solde'                     => 'reste dû',
        'date_echeance_mensuelle'   => 'échéance',
        'montant'                   => 'montant',
        'mode'                      => 'mode de règlement',
        'date'                      => 'date',
        'bordereau'                 => 'n° de bordereau',
    ],

];

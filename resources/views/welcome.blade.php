<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Arcreances - Gestion des créances</title>
    <meta name="description" content="Arcreances : suivi et règlement des créances confiées au cabinet ARC, pour les débiteurs et les entreprises créancières.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@400;600;700&family=Source+Serif+4:opsz,wght@8..60,600;8..60,700&display=swap" rel="stylesheet">

    <style>
        :root {
            --encre: #1b1a19;
            --gris: #57524c;
            --trait: #e6e2dc;
            --orange: #f29a1f;
            --orange-fonce: #9a5a00;
            --jaune: #ffd60a;
            --fond: #ffffff;
            --fond-doux: #faf8f5;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html { -webkit-text-size-adjust: 100%; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--fond);
            color: var(--encre);
            font: 400 1.0625rem/1.6 "Source Sans 3", "Source Sans Pro", system-ui, sans-serif;
        }

        ::selection { background: var(--jaune); color: var(--encre); }

        a { color: inherit; }
        a:focus-visible { outline: 3px solid var(--orange); outline-offset: 3px; border-radius: 4px; }

        /* Bande aux couleurs du logo */
        .bande { height: 6px; background: linear-gradient(90deg, var(--encre) 0 38%, var(--orange) 38% 72%, var(--jaune) 72%); }

        .cadre { width: 100%; max-width: 72rem; margin: 0 auto; padding: 0 1.5rem; }

        header.cadre { display: flex; align-items: center; justify-content: space-between; padding-top: 1.5rem; padding-bottom: 1.5rem; }
        .logo img { display: block; width: 168px; height: auto; }
        .admin { font-size: .9375rem; color: var(--gris); text-decoration: underline; text-decoration-color: var(--trait); text-underline-offset: 4px; }
        .admin:hover { color: var(--encre); text-decoration-color: var(--orange); }

        main.cadre {
            flex: 1;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr);
            gap: 4rem;
            align-items: center;
            padding-top: 3rem;
            padding-bottom: 4rem;
        }

        h1 {
            font-family: "Source Serif 4", Georgia, serif;
            font-weight: 700;
            font-size: clamp(2.25rem, 4.2vw, 3.5rem);
            line-height: 1.1;
            letter-spacing: -.015em;
            margin: 0 0 1.25rem;
            text-wrap: balance;
        }

        .intro { color: var(--gris); font-size: 1.1875rem; max-width: 34rem; margin: 0; }

        .espaces { display: grid; gap: 1rem; }

        .espace {
            display: block;
            padding: 1.75rem 1.75rem 1.5rem;
            border: 1px solid var(--trait);
            border-radius: 10px;
            background: var(--fond);
            text-decoration: none;
            transition: border-color .2s ease, box-shadow .2s ease, transform .2s cubic-bezier(.16, 1, .3, 1);
        }
        .espace:hover { border-color: var(--encre); box-shadow: 0 10px 28px -16px rgba(27, 26, 25, .35); transform: translateY(-2px); }
        .espace--debiteur { background: var(--fond-doux); }

        .espace h2 {
            font-family: "Source Serif 4", Georgia, serif;
            font-size: 1.5rem;
            line-height: 1.25;
            font-weight: 600;
            margin: 0 0 .5rem;
        }
        .espace p { margin: 0 0 1.25rem; color: var(--gris); max-width: 32rem; }

        .bouton {
            display: inline-flex;
            align-items: center;
            gap: .6rem;
            min-height: 44px;
            padding: .6rem 1.25rem;
            border-radius: 6px;
            background: var(--encre);
            color: #fff;
            font-weight: 600;
        }
        .bouton svg { width: 18px; height: 18px; flex: none; transition: transform .2s cubic-bezier(.16, 1, .3, 1); }
        .espace:hover .bouton { background: #000; }
        .espace:hover .bouton svg { transform: translateX(3px); }
        .espace--creancier .bouton { background: var(--orange); color: var(--encre); }
        .espace--creancier:hover .bouton { background: #e48b0f; }

        footer.cadre {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem 1.5rem;
            justify-content: space-between;
            padding-top: 1.25rem;
            padding-bottom: 1.5rem;
            border-top: 1px solid var(--trait);
            color: var(--gris);
            font-size: .875rem;
        }

        @media (max-width: 860px) {
            main.cadre { grid-template-columns: minmax(0, 1fr); gap: 2.5rem; padding-top: 1.5rem; padding-bottom: 3rem; }
            .logo img { width: 136px; }
        }

        @media (max-width: 480px) {
            .cadre { padding: 0 1.125rem; }
            .espace { padding: 1.375rem 1.25rem 1.25rem; }
            .bouton { width: 100%; justify-content: center; }
        }

        @media (prefers-reduced-motion: reduce) {
            .espace, .bouton svg { transition: none; }
            .espace:hover { transform: none; }
        }
    </style>
</head>
<body>
    <div class="bande" aria-hidden="true"></div>

    <header class="cadre">
        <a class="logo" href="{{ url('/') }}">
            <img src="{{ asset('img/logo-2.png') }}" alt="Arcreances" width="168" height="105">
        </a>
        <a class="admin" href="{{ backpack_url('dashboard') }}">Espace administration</a>
    </header>

    <main class="cadre">
        <div>
            <h1>Le recouvrement de vos créances, suivi pas à pas.</h1>
            <p class="intro">
                Arcreances réunit les entreprises créancières, leurs débiteurs et nos agents de recouvrement.
                Chacun retrouve ses dossiers, ses versements et ses reçus dans son espace.
            </p>
        </div>

        <div class="espaces">
            <a class="espace espace--debiteur" href="http://app-arcreances.proditech-digital.com/" target="_blank" rel="noopener">
                <h2>Vous avez une dette à régler</h2>
                <p>Consultez le détail de vos dettes, réglez par Orange Money, MTN Mobile Money, carte bancaire ou PayPal, et retrouvez vos reçus.</p>
                <span class="bouton">
                    Accéder à mes dettes
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </span>
            </a>

            <a class="espace espace--creancier" href="http://app-arcreances.proditech-digital.com/" target="_blank" rel="noopener">
                <h2>Vous nous confiez des créances</h2>
                <p>Suivez l'avancement de chaque dossier, les montants reconnus et encaissés, et le rapport d'activité de nos agents.</p>
                <span class="bouton">
                    Suivre mes créances
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </span>
            </a>
        </div>
    </main>

    <footer class="cadre">
        <span>&copy; {{ date('Y') }} Arcreances</span>
    </footer>
</body>
</html>

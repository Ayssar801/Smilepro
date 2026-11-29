@extends('layouts.smilepro')

@section('title', 'Database werkt niet — SmilePro')
@section('body-class', 'agenda-page')

@section('content')
    <div class="agenda-shell">
        @include('mondhygienist._sidebar', ['activeSection' => $activeSection])

        <div class="agenda-main">
            <header class="agenda-topbar">
                <p><span aria-hidden="true">⌖</span> SmilePro Amsterdam Centrum <span class="agenda-divider">•</span> Behandelkamer 2</p>
                <time>{{ $datumWeergave }}</time>
            </header>

            <section class="agenda-content afspraak-skeleton-bg" aria-hidden="true">
                <div class="agenda-heading">
                    <h1>{{ $titel }}</h1>
                </div>
                <div class="agenda-table-wrap">
                    <div class="afspraak-skeleton-rows">
                        <div class="afspraak-skeleton-row"><span></span><span></span><span></span></div>
                        <div class="afspraak-skeleton-row"><span></span><span></span><span></span></div>
                        <div class="afspraak-skeleton-row"><span></span><span></span><span></span></div>
                        <div class="afspraak-skeleton-row"><span></span><span></span><span></span></div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <div class="afspraak-popup-backdrop" id="database-fout-popup" role="dialog" aria-modal="true" aria-labelledby="popup-titel">
        <div class="afspraak-popup">
            <div class="afspraak-popup-db-icon" aria-hidden="true">
                <svg viewBox="0 0 48 48" width="44" height="44" fill="none">
                    <ellipse cx="22" cy="12" rx="13" ry="5" fill="#ef4444"/>
                    <path d="M9 12v8c0 2.76 5.82 5 13 5s13-2.24 13-5v-8c0 2.76-5.82 5-13 5S9 14.76 9 12Z" fill="#ef4444"/>
                    <path d="M9 22v8c0 2.76 5.82 5 13 5s13-2.24 13-5v-8c0 2.76-5.82 5-13 5s-13-2.24-13-5Z" fill="#ef4444"/>
                    <circle cx="34" cy="33" r="9" fill="#dc2626" stroke="#fff" stroke-width="2.5"/>
                    <path d="M30.8 29.8l6.4 6.4M37.2 29.8l-6.4 6.4" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/>
                </svg>
            </div>
            <h2 id="popup-titel">Database werkt niet</h2>
            <p>{{ $melding }}</p>
        </div>
    </div>
@endsection

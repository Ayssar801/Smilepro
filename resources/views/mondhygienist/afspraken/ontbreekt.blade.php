@extends('layouts.smilepro')

@section('title', 'Afspraak niet beschikbaar — SmilePro')
@section('body-class', 'agenda-page')

@section('content')
    <div class="agenda-shell">
        @include('mondhygienist._sidebar', ['activeSection' => 'afspraken'])

        <div class="agenda-main">
            <header class="agenda-topbar">
                <p><span aria-hidden="true">⌖</span> SmilePro Amsterdam Centrum <span class="agenda-divider">•</span> Behandelkamer 2</p>
                <time>{{ $datumWeergave }}</time>
            </header>

            <section class="agenda-content afspraak-detail-content" aria-labelledby="page-title">
                <h1 id="page-title">Afspraakdetails</h1>

                <p class="patient-unavailable" role="alert">De afspraakgegevens kunnen niet worden geladen.</p>

                <a class="afspraak-back-link" href="{{ route('mondhygienist.dashboard') }}">← Terug naar agenda</a>
            </section>
        </div>
    </div>

    @if ($databaseFout ?? false)
        <div class="afspraak-popup-backdrop" id="database-fout-popup" role="dialog" aria-modal="true" aria-labelledby="popup-titel">
            <div class="afspraak-popup">
                <div class="afspraak-popup-icon" aria-hidden="true">!</div>
                <h2 id="popup-titel">Database werkt niet</h2>
                <p>De afspraakgegevens kunnen niet worden geladen. Controleer de databaseverbinding en probeer het opnieuw.</p>
                <div class="afspraak-popup-actions">
                    <button class="afspraak-back-link" type="button" onclick="document.getElementById('database-fout-popup').style.display='none'">
                        Sluiten
                    </button>
                    <a class="agenda-action" href="{{ url()->current() }}">Opnieuw proberen</a>
                </div>
            </div>
        </div>
    @endif
@endsection

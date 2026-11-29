@extends('layouts.smilepro')

@section('title', 'Afspraakdetails — SmilePro')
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
                <nav class="afspraak-breadcrumb" aria-label="Paginapad">
                    <a href="{{ route('mondhygienist.dashboard') }}">Agenda</a>
                    <span aria-hidden="true"> / </span>
                    <span>Afspraakdetails</span>
                    <span aria-hidden="true"> / </span>
                    <span>{{ $afspraak->patient->volledigeNaam() }}</span>
                </nav>

                <div class="afspraak-release-badge" role="note">
                    Release 1 • {{ $afspraak->Behandeling }}
                </div>

                <div class="afspraak-detail-grid">
                    {{-- Afspraakgegevens --}}
                    <article class="afspraak-card" aria-labelledby="afspraak-card-title">
                        <div class="afspraak-card-header">
                            <h1 class="afspraak-card-title" id="afspraak-card-title">
                                <span aria-hidden="true">▦</span> Afspraakgegevens
                            </h1>
                            <span class="afspraak-status">Ingepland</span>
                        </div>

                        <dl class="afspraak-facts">
                            <div>
                                <dt>Type behandeling</dt>
                                <dd>
                                    <span aria-hidden="true">🦷</span>
                                    {{ $afspraak->Behandeling }}
                                </dd>
                            </div>
                            <div>
                                <dt>Datum &amp; Tijd</dt>
                                <dd>
                                    <span aria-hidden="true">⏱</span>
                                    {{ ucfirst($afspraak->Datum->locale((string) config('app.locale'))->translatedFormat('l j M')) }},
                                    {{ substr($afspraak->Tijd, 0, 5) }}
                                </dd>
                            </div>
                            <div>
                                <dt>Behandelkamer</dt>
                                <dd>
                                    <span aria-hidden="true">▣</span>
                                    Behandelkamer 2
                                </dd>
                            </div>
                        </dl>
                    </article>

                    {{-- Patiëntgegevens --}}
                    <article class="afspraak-card afspraak-card--patient" aria-labelledby="patient-card-title">
                        <div class="afspraak-card-header">
                            <h2 class="afspraak-card-title" id="patient-card-title">
                                <span aria-hidden="true">👤</span> Patiëntgegevens
                            </h2>
                            <span class="afspraak-patient-number">#SP-{{ str_replace('P-', '', $afspraak->patient->Patientnummer) }}</span>
                        </div>

                        <dl class="afspraak-facts">
                            <div>
                                <dt>Naam</dt>
                                <dd class="afspraak-patient-name">
                                    {{ $afspraak->patient->volledigeNaam() }}
                                    ({{ (int) $afspraak->patient->Geboortedatum->diffInYears(today()) }} jr)
                                </dd>
                            </div>
                            <div>
                                <dt>Telefoonnummer</dt>
                                <dd>
                                    <span aria-hidden="true">📞</span>
                                    {{ $afspraak->patient->Telefoonnummer ?: 'Niet opgegeven' }}
                                </dd>
                            </div>
                            <div>
                                <dt>E-mail</dt>
                                <dd>
                                    <span aria-hidden="true">✉</span>
                                    {{ $afspraak->patient->Emailadres }}
                                </dd>
                            </div>
                        </dl>

                        <a class="afspraak-dossier-link" href="{{ route('mondhygienist.patient', $afspraak->patient->Patientnummer) }}">
                            <span aria-hidden="true">▦</span> Bekijk volledig patiëntendossier
                        </a>
                    </article>
                </div>

                {{-- Behandelnotities --}}
                <article class="afspraak-card afspraak-card--notities" aria-labelledby="notities-title">
                    <div class="afspraak-card-header">
                        <h2 class="afspraak-card-title" id="notities-title">
                            <span aria-hidden="true">✏</span> Behandelnotities mondhygiënist
                        </h2>
                        <span class="afspraak-autosave">Automatisch opgeslagen</span>
                    </div>
                    <div class="afspraak-notities-body">
                        @if (filled($afspraak->patient->Opmerking))
                            {{ $afspraak->patient->Opmerking }}
                        @else
                            <span class="afspraak-notities-leeg">Geen behandelnotities beschikbaar.</span>
                        @endif
                    </div>
                </article>

                {{-- Acties --}}
                <div class="afspraak-actions">
                    <a class="afspraak-back-link" href="{{ route('mondhygienist.dashboard') }}">
                        ← Terug naar agenda
                    </a>
                    <button class="agenda-action afspraak-afronden-btn" type="button">
                        <span aria-hidden="true">✓</span> Afspraak afronden
                    </button>
                </div>
            </section>
        </div>
    </div>
@endsection

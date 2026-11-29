@extends('layouts.smilepro')

@section('title', 'Patiëntendossier — SmilePro')
@section('body-class', 'agenda-page')

@section('content')
    <div class="agenda-shell">
        @include('mondhygienist._sidebar', ['activeSection' => 'patienten'])

        <div class="agenda-main">
            <header class="agenda-topbar">
                <p><span aria-hidden="true">⌖</span> SmilePro Amsterdam Centrum <span class="agenda-divider">•</span> Behandelkamer 2</p>
                <time>{{ $datumWeergave }}</time>
            </header>

            <section class="agenda-content patient-detail-content" aria-labelledby="page-title">
                <a class="patient-back-link" href="{{ route('mondhygienist.patienten') }}">← Terug naar patiënten</a>

                <article class="patient-detail-card">
                    <div class="patient-detail-heading">
                        <div>
                            <p class="patient-section-label">Patiëntendossier</p>
                            <h1 id="page-title">{{ $patient->volledigeNaam() }}</h1>
                        </div>
                        <span class="patient-status">Actief</span>
                    </div>

                    <dl class="patient-facts">
                        <div>
                            <dt>Geboortedatum</dt>
                            <dd>{{ $patient->Geboortedatum->format('d-m-Y') }}</dd>
                        </div>
                        <div>
                            <dt>Telefoonnummer</dt>
                            <dd>{{ $patient->Telefoonnummer ?: 'Niet opgegeven' }}</dd>
                        </div>
                        <div>
                            <dt>E-mailadres</dt>
                            <dd>{{ $patient->Emailadres }}</dd>
                        </div>
                    </dl>
                </article>

                <article class="patient-detail-card">
                    <h2 class="patient-card-title"><span aria-hidden="true">▣</span> Medisch dossier &amp; notities</h2>
                    @if (filled($patient->Opmerking))
                        <p class="patient-medical-notes">{{ $patient->Opmerking }}</p>
                    @else
                        <p class="patient-medical-notes">Er zijn geen dossiernotities beschikbaar.</p>
                    @endif
                </article>

                <article class="patient-detail-card">
                    <h2 class="patient-card-title"><span aria-hidden="true">◷</span> Eerdere behandelingen</h2>
                    @if ($afspraken->isEmpty())
                        <p class="patient-medical-notes">Er is nog geen behandelhistorie beschikbaar.</p>
                    @else
                        <div class="patient-history-table">
                            <table class="appointment-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Datum</th>
                                        <th scope="col">Type behandeling</th>
                                        <th scope="col">Behandelaar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($afspraken as $afspraak)
                                        <tr>
                                            <td>{{ $afspraak->Datum->locale('nl')->translatedFormat('j F Y') }}</td>
                                            <td>{{ $afspraak->Behandeling }}</td>
                                            <td>{{ $afspraak->medewerker->volledigeNaam() }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </article>

                <a class="agenda-action patient-return-agenda" href="{{ route('mondhygienist.dashboard') }}">Naar agenda</a>
            </section>
        </div>
    </div>
@endsection

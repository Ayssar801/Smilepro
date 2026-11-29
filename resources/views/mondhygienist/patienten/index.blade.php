@extends('layouts.smilepro')

@section('title', 'Patiënten — SmilePro')
@section('body-class', 'agenda-page')

@section('content')
    <div class="agenda-shell">
        @include('mondhygienist._sidebar', ['activeSection' => 'patienten'])

        <div class="agenda-main">
            <header class="agenda-topbar">
                <p><span aria-hidden="true">⌖</span> SmilePro Amsterdam Centrum <span class="agenda-divider">•</span> Behandelkamer 2</p>
                <time>{{ $datumWeergave }}</time>
            </header>

            <section class="agenda-content" aria-labelledby="page-title">
                <div class="agenda-heading">
                    <div>
                        <h1 id="page-title">Patiënten</h1>
                        <p class="patient-page-lead">Kies een patiënt om het dossier te bekijken.</p>
                    </div>
                </div>

                @if ($patienten->isEmpty())
                    <p class="notice agenda-empty" role="status">Er zijn geen patiënten beschikbaar.</p>
                @else
                    <div class="agenda-table-wrap patient-list-table">
                        <table class="appointment-table">
                            <thead>
                                <tr>
                                    <th scope="col">Patiëntnummer</th>
                                    <th scope="col">Naam</th>
                                    <th scope="col">Actie</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($patienten as $patient)
                                    <tr>
                                        <td>{{ $patient->Patientnummer }}</td>
                                        <td>
                                            <a class="agenda-patient-link" href="{{ route('mondhygienist.patient', $patient->Patientnummer) }}">
                                                {{ $patient->volledigeNaam() }}
                                            </a>
                                        </td>
                                        <td><a class="agenda-action" href="{{ route('mondhygienist.patient', $patient->Patientnummer) }}">Dossier bekijken</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection

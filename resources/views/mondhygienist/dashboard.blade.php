@extends('layouts.smilepro')

@section('title', 'Mondhygiënistendashboard — SmilePro')
@section('body-class', 'agenda-page')

@section('content')
    <div class="agenda-shell">
        @include('mondhygienist._sidebar', ['activeSection' => 'agenda'])

        <div class="agenda-main">
            <header class="agenda-topbar">
                <p><span aria-hidden="true">⌖</span> SmilePro Amsterdam Centrum <span class="agenda-divider">•</span> Behandelkamer 2</p>
                <time datetime="{{ $datum }}">{{ ucfirst($datumWeergave) }}</time>
            </header>

            <section class="agenda-content" aria-labelledby="page-title">
                <div class="agenda-heading">
                    <div>
                        <p class="eyebrow">Mondhygiënistendashboard</p>
                        <h1 id="page-title">Agenda vandaag</h1>
                    </div>
                    <nav class="agenda-day-switch" aria-label="Dag kiezen">
                        <a href="{{ route('mondhygienist.dashboard', ['datum' => today()->toDateString()]) }}"
                            @class(['is-selected' => $datum === today()->toDateString()])>Vandaag</a>
                        <a href="{{ route('mondhygienist.dashboard', ['datum' => today()->addDay()->toDateString()]) }}"
                            @class(['is-selected' => $datum === today()->addDay()->toDateString()])>Morgen</a>
                    </nav>
                </div>

                <form class="agenda-filter" method="get" action="{{ route('mondhygienist.dashboard') }}">
                    <label for="datum">Kies een datum</label>
                    <input id="datum" name="datum" type="date" value="{{ $datum }}" required>
                    <button class="button" type="submit">Toon afspraken</button>
                </form>

                @if ($afspraken->isEmpty())
                    <p class="notice agenda-empty" role="status">Er zijn geen afspraken op deze dag.</p>
                @else
                    <div class="agenda-table-wrap">
                        <table class="appointment-table">
                            <thead>
                                <tr>
                                    <th scope="col">Tijd</th>
                                    <th scope="col">Patiënt</th>
                                    <th scope="col">Behandeling</th>
                                    <th scope="col">Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($afspraken as $afspraak)
                                    <tr>
                                        <td class="agenda-time">{{ substr($afspraak->Tijd, 0, 5) }}</td>
                                        <td>
                                            <a class="agenda-patient-link" href="{{ route('mondhygienist.patient', $afspraak->patient->Patientnummer) }}">
                                                {{ $afspraak->patient->volledigeNaam() }}
                                            </a>
                                            <small class="agenda-patient-number">{{ $afspraak->patient->Patientnummer }}</small>
                                        </td>
                                        <td>
                                            <span class="agenda-treatment">{{ $afspraak->Behandeling }}</span>
                                        </td>
                                        <td>
                                            <a class="agenda-action" href="{{ route('mondhygienist.afspraak', $afspraak->Id) }}">
                                                Bekijk details
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="agenda-cards">
                        @foreach ($afspraken as $afspraak)
                            <article class="agenda-card">
                                <div class="agenda-card-time">{{ substr($afspraak->Tijd, 0, 5) }}</div>
                                <div>
                                    <a class="agenda-patient-link" href="{{ route('mondhygienist.patient', $afspraak->patient->Patientnummer) }}">
                                        {{ $afspraak->patient->volledigeNaam() }}
                                    </a>
                                    <small class="agenda-patient-number">{{ $afspraak->patient->Patientnummer }}</small>
                                </div>
                                <span class="agenda-treatment">{{ $afspraak->Behandeling }}</span>
                                <a class="agenda-action" href="{{ route('mondhygienist.afspraak', $afspraak->Id) }}">
                                    Bekijk details
                                </a>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection

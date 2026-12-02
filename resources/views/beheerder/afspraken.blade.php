@extends('layouts.praktijk')

@section('title', 'Afsprakenoverzicht — SmilePro')

@section('content')
    <section aria-labelledby="page-title">
        <h1 id="page-title">Afsprakenoverzicht</h1>
        <p class="lead">Alle afspraken van de praktijk.</p>

        <form class="search-form" method="get" action="{{ route('beheerder.afspraken') }}">
            <div class="search-term">
                <label for="medewerker">Behandelaar</label>
                <select id="medewerker" name="medewerker">
                    <option value="">Alle behandelaren</option>
                    @foreach ($medewerkers as $persoon)
                        <option value="{{ $persoon->Id }}" @selected($medewerker === $persoon->Id)>{{ $persoon->volledigeNaam() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="search-type">
                <label for="datum">Dag</label>
                <input id="datum" name="datum" type="date" value="{{ $datum }}">
            </div>
            <button class="button search-button" type="submit">Filteren</button>
        </form>

        @if ($afspraken->isEmpty())
            <p class="notice" role="status">{{ $gefilterd ? 'Geen afspraken gevonden voor deze filter.' : 'Er zijn nog geen afspraken.' }}</p>
        @else
            <div class="result-table">
                <table>
                    <thead>
                        <tr>
                            <th>Datum</th>
                            <th>Tijd</th>
                            <th>Patiënt</th>
                            <th>Behandelaar</th>
                            <th>Behandeling</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($afspraken as $afspraak)
                            <tr>
                                <td>{{ $afspraak->Datum->format('d-m-Y') }}</td>
                                <td>{{ substr((string) $afspraak->Tijd, 0, 5) }}</td>
                                <td>{{ $afspraak->patient->volledigeNaam() }}</td>
                                <td>{{ $afspraak->medewerker->volledigeNaam() }}</td>
                                <td>{{ $afspraak->Behandeling }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection

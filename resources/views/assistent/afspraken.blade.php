@extends('layouts.praktijk')

@section('title', 'Afspraak bevestigen — SmilePro')

@section('content')
    <section aria-labelledby="page-title">
        <h1 id="page-title">Afspraak bevestigen</h1>
        <p class="lead">Bevestig een afspraak die nog op gepland staat.</p>

        @if (session('status'))
            <p class="success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="alert" role="alert">
                @foreach ($errors->all() as $melding)
                    <li>{{ $melding }}</li>
                @endforeach
            </ul>
        @endif

        @if ($afspraken->isEmpty())
            <p class="notice" role="status">Er zijn nog geen afspraken.</p>
        @else
            <div class="result-table">
                <table>
                    <thead>
                        <tr>
                            <th>Datum</th>
                            <th>Tijd</th>
                            <th>Patiënt</th>
                            <th>Behandelaar</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($afspraken as $afspraak)
                            <tr>
                                <td>{{ $afspraak->Datum->format('d-m-Y') }}</td>
                                <td>{{ substr((string) $afspraak->Tijd, 0, 5) }}</td>
                                <td>{{ $afspraak->patient->volledigeNaam() }}</td>
                                <td>{{ $afspraak->medewerker->volledigeNaam() }}</td>
                                <td>{{ ucfirst($afspraak->Status) }}</td>
                                <td>
                                    @if ($afspraak->Status === \App\Models\Afspraak::GEPLAND)
                                        <form method="post" action="{{ route('assistent.afspraken.bevestigen', $afspraak) }}">
                                            @csrf
                                            <button class="button" type="submit">Bevestigen</button>
                                        </form>
                                    @elseif ($afspraak->Status === \App\Models\Afspraak::GEANNULEERD)
                                        <span>Bevestigen kan niet</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection

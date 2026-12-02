@extends('layouts.smilepro')

@section('title', 'Agenda — SmilePro')

@section('content')
    <section class="card card-wide" aria-labelledby="page-title">
        <p class="eyebrow">Tandarts</p>
        <h1 id="page-title">Agenda</h1>
        <p class="lead">Welkom, {{ $naam }}. Je bent ingelogd als tandarts.</p>
        <p><a href="{{ route('tandarts.beschikbaarheid') }}">Beschikbaarheid instellen</a></p>

        @if ($komende->isEmpty() && $eerdere->isEmpty())
            <p class="notice" role="status">Er zijn nog geen afspraken.</p>
        @else
            @if ($komende->isNotEmpty())
                <h2>Komende afspraken</h2>
                @foreach ($komende as $datum => $dag)
                    <h3>{{ \Illuminate\Support\Carbon::parse($datum)->locale((string) config('app.locale'))->translatedFormat('l j F Y') }}</h3>
                    <ul class="afspraak-lijst">
                        @foreach ($dag as $afspraak)
                            <li>
                                <time datetime="{{ $datum }}T{{ substr((string) $afspraak->Tijd, 0, 5) }}">{{ substr((string) $afspraak->Tijd, 0, 5) }}</time>
                                <span>
                                    <a href="{{ route('tandarts.dossier', $afspraak->patient->Patientnummer) }}">{{ $afspraak->patient->volledigeNaam() }}</a>
                                    — {{ $afspraak->Behandeling }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            @endif

            @if ($eerdere->isNotEmpty())
                <h2>Eerdere afspraken</h2>
                @foreach ($eerdere as $datum => $dag)
                    <h3>{{ \Illuminate\Support\Carbon::parse($datum)->locale((string) config('app.locale'))->translatedFormat('l j F Y') }}</h3>
                    <ul class="afspraak-lijst">
                        @foreach ($dag as $afspraak)
                            <li>
                                <time datetime="{{ $datum }}T{{ substr((string) $afspraak->Tijd, 0, 5) }}">{{ substr((string) $afspraak->Tijd, 0, 5) }}</time>
                                <span>{{ $afspraak->patient->volledigeNaam() }} — {{ $afspraak->Behandeling }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            @endif
        @endif
    </section>
@endsection

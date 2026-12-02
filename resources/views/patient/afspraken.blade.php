@extends('layouts.smilepro')

@section('title', 'Mijn afspraken — SmilePro')

@section('content')
    <section class="card card-wide" aria-labelledby="page-title">
        <a class="profile-back" href="{{ route('patient.dashboard') }}">← Terug naar home</a>
        <p class="eyebrow">Patiënt</p>
        <h1 id="page-title">Mijn afspraken</h1>
        <p class="lead">Alleen jouw afspraken, {{ $naam }}.</p>

        @if ($komende->isEmpty() && $eerdere->isEmpty())
            <p class="notice" role="status">Je hebt geen afspraken.</p>
        @else
            <h2 id="komende-titel" class="afspraak-kop">Komende afspraken</h2>
            @if ($komende->isEmpty())
                <p class="notice" role="status">Je hebt geen aankomende afspraken.</p>
            @else
                <ul class="afspraak-lijst" aria-labelledby="komende-titel">
                    @foreach ($komende as $afspraak)
                        <li>
                            <time datetime="{{ $afspraak->Datum->toDateString() }}T{{ substr((string) $afspraak->Tijd, 0, 5) }}">
                                {{ ucfirst($afspraak->Datum->locale((string) config('app.locale'))->translatedFormat('l j F Y')) }}
                                om {{ substr((string) $afspraak->Tijd, 0, 5) }}
                            </time>
                            <span>{{ $afspraak->Behandeling }} bij {{ $afspraak->medewerker->volledigeNaam() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            <h2 id="eerdere-titel" class="afspraak-kop">Eerdere afspraken</h2>
            @if ($eerdere->isEmpty())
                <p class="notice" role="status">Je hebt geen eerdere afspraken.</p>
            @else
                <ul class="afspraak-lijst" aria-labelledby="eerdere-titel">
                    @foreach ($eerdere as $afspraak)
                        <li>
                            <time datetime="{{ $afspraak->Datum->toDateString() }}T{{ substr((string) $afspraak->Tijd, 0, 5) }}">
                                {{ ucfirst($afspraak->Datum->locale((string) config('app.locale'))->translatedFormat('l j F Y')) }}
                                om {{ substr((string) $afspraak->Tijd, 0, 5) }}
                            </time>
                            <span>{{ $afspraak->Behandeling }} bij {{ $afspraak->medewerker->volledigeNaam() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </section>
@endsection

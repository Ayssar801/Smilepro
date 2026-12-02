@extends('layouts.smilepro')

@section('title', 'Home — SmilePro')

@section('content')
    <section class="card card-wide" aria-labelledby="page-title">
        <p class="eyebrow">Patiënt</p>
        <h1 id="page-title">Welkom, {{ $naam }}</h1>
        <p class="lead">Je bent ingelogd als patiënt.</p>

        <h2>Volgende afspraak</h2>
        @if ($volgende === null)
            <p class="notice" role="status">Je hebt geen aankomende afspraak.</p>
        @else
            <p>
                {{ ucfirst($volgende->Datum->locale((string) config('app.locale'))->translatedFormat('l j F Y')) }}
                om {{ substr((string) $volgende->Tijd, 0, 5) }}
                — {{ $volgende->Behandeling }} bij {{ $volgende->medewerker->volledigeNaam() }}
            </p>
        @endif

        <div class="home-links">
            <a class="button" href="{{ route('patient.afspraken') }}">Mijn afspraken</a>
            <a class="button" href="{{ route('afspraken.inplannen') }}">Afspraak inplannen</a>
        </div>
    </section>
@endsection

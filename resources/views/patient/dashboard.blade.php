@extends('layouts.smilepro')

@section('title', 'Patiëntendashboard — SmilePro')

@section('content')
    <section class="card card-wide" aria-labelledby="page-title">
        <p class="eyebrow">Patiëntendashboard</p>
        <h1 id="page-title">Welkom, {{ $naam }}</h1>
        <p class="lead">Je bent ingelogd als patiënt. Hier zie je je aankomende afspraken.</p>

        <h2 id="afspraken-titel" class="afspraak-kop">Aankomende afspraken</h2>

        @if ($afspraken->isEmpty())
            <p class="notice" role="status">Je hebt geen aankomende afspraken.</p>
        @else
            <ul class="afspraak-lijst" aria-labelledby="afspraken-titel">
                @foreach ($afspraken as $afspraak)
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

        <a class="button" href="{{ route('afspraken.inplannen') }}">Afspraak inplannen</a>
    </section>
@endsection

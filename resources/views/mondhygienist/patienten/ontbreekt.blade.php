@extends('layouts.smilepro')

@section('title', 'Patiënt niet beschikbaar — SmilePro')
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
                <h1 id="page-title">Patiëntendossier</h1>
                <p class="patient-unavailable" role="alert">De patiëntgegevens kunnen niet worden geladen.</p>
                <a class="agenda-action" href="{{ route('mondhygienist.patienten') }}">Terug naar patiënten</a>
            </section>
        </div>
    </div>
@endsection

@extends('layouts.smilepro')

@section('title', 'Afspraakdetails — SmilePro')
@section('body-class', 'agenda-page')

@section('content')
    <div class="agenda-shell">
        @include('mondhygienist._sidebar', ['activeSection' => 'afspraken'])

        <div class="agenda-main">
            <header class="agenda-topbar">
                <p><span aria-hidden="true">⌖</span> SmilePro Amsterdam Centrum <span class="agenda-divider">•</span> Behandelkamer 2</p>
                <time>{{ $datumWeergave }}</time>
            </header>

            <section class="agenda-content" aria-labelledby="page-title">
                <div class="agenda-heading">
                    <h1 id="page-title">Afspraakdetails</h1>
                </div>

                @include('mondhygienist._afspraaklijst', [
                    'dagen' => $afspraken->groupBy(fn ($afspraak) => $afspraak->Datum->toDateString()),
                    'leeg' => 'Er zijn nog geen afspraken om te openen.',
                ])
            </section>
        </div>
    </div>
@endsection

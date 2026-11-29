@extends('layouts.smilepro')

@section('title', 'Database werkt niet — SmilePro')
@section('body-class', 'agenda-page')

@section('content')
    <div class="agenda-shell">
        @include('mondhygienist._sidebar', ['activeSection' => $activeSection])

        <div class="agenda-main">
            <header class="agenda-topbar">
                <p><span aria-hidden="true">⌖</span> SmilePro Amsterdam Centrum <span class="agenda-divider">•</span> Behandelkamer 2</p>
                <time>{{ $datumWeergave }}</time>
            </header>

            <section class="agenda-content afspraak-skeleton-bg" aria-hidden="true">
                <div class="agenda-heading">
                    <h1>{{ $titel }}</h1>
                </div>
                <div class="agenda-table-wrap">
                    <div class="afspraak-skeleton-rows">
                        <div class="afspraak-skeleton-row"><span></span><span></span><span></span></div>
                        <div class="afspraak-skeleton-row"><span></span><span></span><span></span></div>
                        <div class="afspraak-skeleton-row"><span></span><span></span><span></span></div>
                        <div class="afspraak-skeleton-row"><span></span><span></span><span></span></div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    @include('fouten.popup')
@endsection

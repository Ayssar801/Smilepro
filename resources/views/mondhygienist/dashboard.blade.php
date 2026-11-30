@extends('layouts.smilepro')

@section('title', 'Mondhygiënistendashboard — SmilePro')
@section('body-class', 'agenda-page')

@section('content')
    <div class="agenda-shell">
        @include('mondhygienist._sidebar', ['activeSection' => 'agenda'])

        <div class="agenda-main">
            <header class="agenda-topbar">
                <p><span aria-hidden="true">⌖</span> SmilePro Amsterdam Centrum <span class="agenda-divider">•</span> Behandelkamer 2</p>
                <time datetime="{{ today()->toDateString() }}">{{ $datumWeergave }}</time>
            </header>

            <section class="agenda-content" aria-labelledby="page-title">
                <div class="agenda-heading">
                    <div>
                        <p class="eyebrow">Mondhygiënistendashboard</p>
                        <h1 id="page-title">Agenda</h1>
                    </div>
                </div>

                @if ($komende->isEmpty() && $eerdere->isEmpty())
                    <p class="notice agenda-empty" role="status">Er zijn nog geen afspraken.</p>
                @else
                    @if ($komende->isNotEmpty())
                        <h2 class="agenda-section">Komende afspraken</h2>
                        @include('mondhygienist._afspraaklijst', ['dagen' => $komende, 'leeg' => ''])
                    @endif

                    @if ($eerdere->isNotEmpty())
                        <h2 class="agenda-section">Eerdere afspraken</h2>
                        @include('mondhygienist._afspraaklijst', ['dagen' => $eerdere, 'leeg' => ''])
                    @endif
                @endif
            </section>
        </div>
    </div>
@endsection

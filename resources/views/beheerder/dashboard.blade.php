@extends('layouts.praktijk')

@section('title', 'Dashboard — SmilePro')

@section('content')
    <section aria-labelledby="page-title">
        <p class="eyebrow">Praktijkmanager</p>
        <h1 id="page-title">Dashboard</h1>
        <p class="lead">Stand van de praktijk op {{ $vandaag }}.</p>

        <div class="stat-grid">
            <article class="stat-card">
                <span>Afspraken vandaag</span>
                <strong>{{ $afsprakenVandaag }}</strong>
            </article>
            <article class="stat-card">
                <span>Actieve patiënten</span>
                <strong>{{ $actievePatienten }}</strong>
            </article>
            <article class="stat-card">
                <span>Medewerkers</span>
                <strong>{{ $medewerkers }}</strong>
            </article>
        </div>

        @if ($afsprakenVandaag === 0)
            <p class="notice" role="status">Er zijn vandaag geen afspraken.</p>
        @endif
    </section>
@endsection

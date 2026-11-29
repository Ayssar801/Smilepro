@extends('layouts.praktijk')

@section('title', 'Patiënt bekijken — SmilePro')

@section('content')
    <section class="profile" aria-labelledby="page-title">
        <a class="profile-back" href="{{ route('assistent.patienten') }}">← Terug naar overzicht</a>

        <article class="profile-card">
            <header class="profile-header">
                <div>
                    <p class="profile-kicker">{{ $patient->Patientnummer }}</p>
                    <h1 id="page-title">{{ $patient->volledigeNaam() }}</h1>
                </div>
                <span class="status {{ $patient->IsActief ? 'is-active' : 'is-inactive' }}">
                    {{ $patient->IsActief ? 'Actief' : 'Inactief' }}
                </span>
            </header>

            <dl class="profile-facts">
                <div>
                    <dt>Geboortedatum</dt>
                    <dd>{{ $patient->Geboortedatum->format('d-m-Y') }}</dd>
                </div>
                <div>
                    <dt>Telefoon</dt>
                    <dd>
                        @if ($patient->Telefoonnummer)
                            <a href="tel:{{ preg_replace('/\s+/', '', $patient->Telefoonnummer) }}">{{ $patient->Telefoonnummer }}</a>
                        @else
                            Niet opgegeven
                        @endif
                    </dd>
                </div>
                <div class="profile-fact-wide">
                    <dt>E-mailadres</dt>
                    <dd><a href="mailto:{{ $patient->Emailadres }}">{{ $patient->Emailadres }}</a></dd>
                </div>
                <div class="profile-fact-wide">
                    <dt>Woonadres</dt>
                    <dd>{{ $patient->adres() }}</dd>
                </div>
            </dl>
        </article>
    </section>
@endsection

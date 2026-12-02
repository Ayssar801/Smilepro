@extends('layouts.smilepro')

@section('title', 'Patiëntdossier — SmilePro')

@section('content')
    <section class="card card-wide" aria-labelledby="page-title">
        <a class="profile-back" href="{{ route('tandarts.dashboard') }}">← Terug naar agenda</a>
        <p class="eyebrow">{{ $patient->Patientnummer }}</p>
        <h1 id="page-title">{{ $patient->volledigeNaam() }}</h1>

        <h2>Persoonsgegevens</h2>
        <dl class="profile-facts">
            <div>
                <dt>Geboortedatum</dt>
                <dd>{{ $patient->Geboortedatum->format('d-m-Y') }}</dd>
            </div>
            <div>
                <dt>Telefoon</dt>
                <dd>{{ $patient->Telefoonnummer ?: 'Niet opgegeven' }}</dd>
            </div>
            <div>
                <dt>E-mailadres</dt>
                <dd>{{ $patient->Emailadres }}</dd>
            </div>
            <div>
                <dt>Adres</dt>
                <dd>{{ $patient->adres() }}</dd>
            </div>
        </dl>

        <h2>Medische notitie</h2>
        @if (filled($patient->MedischeNotitie))
            <p>{{ $patient->MedischeNotitie }}</p>
        @else
            <p class="notice" role="status">Er is nog geen medische notitie.</p>
        @endif

        <h2>Eerdere behandelingen</h2>
        @if ($behandelingen->isEmpty())
            <p class="notice" role="status">Er zijn nog geen eerdere behandelingen.</p>
        @else
            <ul class="afspraak-lijst">
                @foreach ($behandelingen as $afspraak)
                    <li>
                        <time datetime="{{ $afspraak->Datum->toDateString() }}T{{ substr((string) $afspraak->Tijd, 0, 5) }}">
                            {{ $afspraak->Datum->format('d-m-Y') }} om {{ substr((string) $afspraak->Tijd, 0, 5) }}
                        </time>
                        <span>{{ $afspraak->Behandeling }} bij {{ $afspraak->medewerker->volledigeNaam() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection

@extends('layouts.smilepro')

@section('title', 'Beschikbaarheid — SmilePro')

@section('content')
    <section class="card card-wide" aria-labelledby="page-title">
        <a class="profile-back" href="{{ route('tandarts.dashboard') }}">← Terug naar agenda</a>
        <p class="eyebrow">Tandarts</p>
        <h1 id="page-title">Beschikbaarheid</h1>
        <p class="lead">{{ $naam }}, kies de tijden waarop patiënten en de assistent een afspraak mogen plannen.</p>

        @if (session('status'))
            <p class="success" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="alert" role="alert">
                @foreach ($errors->all() as $melding)
                    <li>{{ $melding }}</li>
                @endforeach
            </ul>
        @endif

        <form method="get" action="{{ route('tandarts.beschikbaarheid') }}">
            <label for="datum-kiezen">Dag</label>
            <input id="datum-kiezen" name="datum" type="date" value="{{ $datum }}" min="{{ now('Europe/Amsterdam')->toDateString() }}">
            <button class="button" type="submit">Toon dag</button>
        </form>

        <form method="post" action="{{ route('tandarts.beschikbaarheid.opslaan') }}">
            @csrf
            <input type="hidden" name="datum" value="{{ $datum }}">
            <fieldset class="tijd-keuzes">
                <legend>Tijden op {{ $datum }}</legend>
                @foreach ($rooster as $tijd)
                    <label>
                        <input type="checkbox" name="tijden[]" value="{{ $tijd }}" @checked($gekozen->contains($tijd) || $bezet->contains($tijd)) @disabled($bezet->contains($tijd))>
                        {{ $tijd }}@if ($bezet->contains($tijd)) (bezet) @endif
                    </label>
                    @if ($bezet->contains($tijd))
                        <input type="hidden" name="tijden[]" value="{{ $tijd }}">
                    @endif
                @endforeach
            </fieldset>
            <button class="button" type="submit">Opslaan</button>
        </form>
    </section>
@endsection

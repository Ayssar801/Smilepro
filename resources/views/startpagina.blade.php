@extends('layouts.smilepro')

@section('title', 'SmilePro — Tandartspraktijk')

@section('body-class', 'publiek')

@section('content')
    <section class="publiek-hero">
        <div class="publiek-hero-tekst">
            <p class="eyebrow">Tandartspraktijk</p>
            <h1 id="page-title">Welkom bij SmilePro</h1>
            <p class="lead">Een rustige praktijk voor controle en gebitsreiniging. Maak een account, dan plan je zelf een controle.</p>
            <div class="publiek-acties">
                <a class="button" href="{{ route('registreren') }}">Account maken</a>
                <a class="button-ghost" href="{{ route('login') }}">Ik heb al een account</a>
            </div>
        </div>
        <img src="{{ asset('images/smilepro-praktijk.jpg') }}" alt="De lichte wachtkamer van SmilePro">
    </section>

    <section class="publiek-blok" aria-labelledby="voordelen-titel">
        <h2 id="voordelen-titel">Waarom SmilePro</h2>
        <div class="publiek-kaarten">
            <article>
                <h3>Een bekende behandelaar</h3>
                <p>Je ziet je eigen tandarts of mondhygiënist, niet steeds iemand anders.</p>
            </article>
            <article>
                <h3>Zelf een moment kiezen</h3>
                <p>Na je account kies je zelf een tijd voor een controle.</p>
            </article>
            <article>
                <h3>Alles op één plek</h3>
                <p>Je komende en eerdere afspraken blijven in je eigen overzicht.</p>
            </article>
        </div>
    </section>

    <section class="publiek-blok publiek-blok-zacht" aria-labelledby="behandelingen-titel">
        <h2 id="behandelingen-titel">Behandelingen</h2>
        <div class="publiek-kaarten">
            <article>
                <h3>Controle</h3>
                <p>Een gewone controle bij de tandarts, op een moment dat bij je past.</p>
            </article>
            <article>
                <h3>Gebitsreiniging</h3>
                <p>Een reiniging bij de mondhygiënist. Die plant de praktijk voor je in.</p>
            </article>
        </div>
    </section>

    <section class="publiek-slot" aria-labelledby="inschrijven-titel">
        <h2 id="inschrijven-titel">Nog geen account?</h2>
        <p>Schrijf je in als patiënt. Daarna kun je meteen inloggen en een afspraak plannen.</p>
        <p class="publiek-uren">Maandag tot vrijdag, 09:00–17:00</p>
        <a class="button" href="{{ route('registreren') }}">Inschrijven</a>
    </section>
@endsection

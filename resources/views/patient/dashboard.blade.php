@extends('layouts.smilepro')

@section('title', 'Patiëntendashboard — SmilePro')

@section('content')
    <section class="card card-wide" aria-labelledby="page-title">
        <p class="eyebrow">Patiëntendashboard</p>
        <h1 id="page-title">Welkom, {{ $naam }}</h1>
        <p class="lead">Je bent ingelogd als patiënt. Plan hier een controle of gebitsreiniging.</p>
        <a class="button" href="{{ route('afspraken.inplannen') }}">Afspraak inplannen</a>
    </section>
@endsection

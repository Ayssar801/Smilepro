@extends('layouts.smilepro')

@section('title', 'Patiënt niet gevonden — SmilePro')

@section('content')
    <section class="card" aria-labelledby="page-title">
        <h1 id="page-title">Patiëntdossier</h1>
        <p class="notice" role="status">Deze patiënt is niet gevonden. Er worden geen patiëntgegevens getoond.</p>
        <a href="{{ route('tandarts.dashboard') }}">Terug naar agenda</a>
    </section>
@endsection

@extends('layouts.smilepro')

@section('title', 'Database werkt niet — SmilePro')

@section('content')
    <section class="card database-card" aria-labelledby="page-title">
        <div class="afspraak-popup-db-icon" aria-hidden="true">
            @include('fouten.database-icoon')
        </div>
        <h1 id="page-title">Database werkt niet</h1>
        <p class="lead">{{ $melding }}</p>
    </section>
@endsection

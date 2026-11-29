@extends('layouts.smilepro')

@section('title', 'Database niet gekoppeld — SmilePro')

@section('content')
    <section class="card card-wide" aria-labelledby="page-title">
        <h1 id="page-title">Database niet gekoppeld</h1>
        <p class="field-error" role="alert">De pagina Afspraak inplannen kan niet worden geladen omdat de database niet is gekoppeld. Probeer het opnieuw zodra de verbinding is hersteld.</p>
        <a class="button button-inline" href="{{ route('afspraken.inplannen') }}">Opnieuw proberen</a>
    </section>
@endsection

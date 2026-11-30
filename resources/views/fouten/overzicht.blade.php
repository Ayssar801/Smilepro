@extends('layouts.praktijk')

@section('title', $titel.' — SmilePro')

@section('content')
    <section aria-labelledby="page-title">
        <h1 id="page-title">{{ $titel }}</h1>
        <p class="lead">{{ $lead }}</p>

        <div class="result-table afspraak-skeleton-bg" aria-hidden="true">
            <div class="afspraak-skeleton-rows">
                <div class="afspraak-skeleton-row"><span></span><span></span><span></span></div>
                <div class="afspraak-skeleton-row"><span></span><span></span><span></span></div>
                <div class="afspraak-skeleton-row"><span></span><span></span><span></span></div>
                <div class="afspraak-skeleton-row"><span></span><span></span><span></span></div>
            </div>
        </div>
    </section>

    @include('fouten.popup')
@endsection

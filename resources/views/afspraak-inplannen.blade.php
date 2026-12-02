@extends($assistent ? 'layouts.praktijk' : 'layouts.smilepro')

@section('title', 'Afspraak inplannen — SmilePro')

@section('content')
    <section class="{{ $assistent ? '' : 'card card-schedule' }}{{ $gekozen !== null ? ' heeft-bevestiging' : '' }}" aria-labelledby="page-title">
        @unless ($assistent)
            <a class="profile-back" href="{{ route('patient.dashboard') }}">← Terug naar dashboard</a>
        @endunless
        <h1 id="page-title">Afspraak inplannen</h1>
        @if (count($afspraaktypen) === 1)
            <p class="lead">Je plant een controle bij de tandarts. Kies een vrij moment en bevestig de afspraak.</p>
        @else
            <p class="lead">Kies een afspraaktype en een vrij moment. Daarna bevestig je de afspraak.</p>
        @endif

        @if (is_array(session('bevestigd')))
            <section class="bevestigd" role="status" aria-labelledby="bevestigd-titel">
                <h2 id="bevestigd-titel">Afspraak bevestigd</h2>
                <p>Je {{ strtolower(session('bevestigd.behandeling')) }} bij {{ session('bevestigd.behandelaar') }} is ingepland.</p>
                <p>{{ session('bevestigd.wanneer') }}</p>
            </section>
        @endif

        @if ($errors->any())
            <ul class="alert" role="alert">
                @foreach ($errors->all() as $melding)
                    <li>{{ $melding }}</li>
                @endforeach
            </ul>
        @endif

        @if (count($afspraaktypen) > 1)
        <form method="get" action="{{ route('afspraken.inplannen') }}">
            <label for="behandeling">Afspraaktype</label>
            <select id="behandeling" name="behandeling" onchange="this.form.requestSubmit()">
                <option value="">Kies een afspraaktype</option>
                @foreach ($afspraaktypen as $type)
                    <option value="{{ $type }}" @selected($type === $behandeling)>{{ $type }}</option>
                @endforeach
            </select>
            <button class="button" type="submit">Toon beschikbaarheid</button>
        </form>
        @endif

        @if ($behandeling !== null)
            @if (! $heeftBehandelaar)
                <p>Er is geen actieve behandelaar voor dit afspraaktype.</p>
            @elseif ($dagen === [])
                <p>De komende twee weken is er geen vrij moment.</p>
            @else
                @if ($slotOnbekend)
                    <p class="alert" role="alert">Dit tijdstip is niet beschikbaar. Kies een ander moment.</p>
                @endif

                <div class="beschikbaarheid">
                    @foreach ($dagen as $dag)
                        <section class="beschikbaarheid-dag">
                            <h2>
                                <time datetime="{{ $dag['datum'] }}">{{ $dag['label'] }}</time>
                            </h2>
                            @foreach ($dag['behandelaren'] as $rij)
                                <div class="beschikbaarheid-persoon">
                                    <h3>{{ $rij['medewerker']->volledigeNaam() }}</h3>
                                    <div class="tijdsloten">
                                        @foreach ($rij['tijden'] as $tijd)
                                            {{-- datum|medewerkerId|tijd. Alleen een waarde die nog vrij is, opent de bevestiging. --}}
                                            @php($waarde = $dag['datum'].'|'.$rij['medewerker']->Id.'|'.$tijd)
                                            <a class="tijdslot {{ ($gekozen['slot'] ?? null) === $waarde ? 'is-selected' : '' }}"
                                                href="{{ route('afspraken.inplannen', ['behandeling' => $behandeling, 'slot' => $waarde]) }}"
                                                @if (($gekozen['slot'] ?? null) === $waarde) aria-current="true" @endif>{{ $tijd }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </section>
                    @endforeach
                </div>

                @if ($gekozen !== null)
                    <section class="afspraak-keuze" id="bevestigen" aria-labelledby="bevestigen-titel">
                        <div>
                            <h2 id="bevestigen-titel">Afspraak bevestigen</h2>
                            <p>{{ $behandeling }} bij {{ $gekozen['medewerker']->volledigeNaam() }}</p>
                            <p>{{ $gekozen['label'] }} om {{ $gekozen['tijd'] }}</p>
                        </div>
                        <form method="post" action="{{ route('afspraken.opslaan') }}">
                            @csrf
                            <input type="hidden" name="behandeling" value="{{ $behandeling }}">
                            <input type="hidden" name="slot" value="{{ $gekozen['slot'] }}">
                            @if ($assistent)
                                <label for="patientnummer">Patiëntnummer
                                    <input id="patientnummer" name="patientnummer" placeholder="P-10248"
                                        value="{{ is_string(old('patientnummer')) ? old('patientnummer') : '' }}" required>
                                </label>
                            @endif
                            <a class="button-ghost" href="{{ route('afspraken.inplannen', $assistent ? ['behandeling' => $behandeling] : []) }}">Annuleren</a>
                            <button class="button" type="submit">Afspraak bevestigen</button>
                        </form>
                    </section>
                @endif
            @endif
        @endif
    </section>
@endsection

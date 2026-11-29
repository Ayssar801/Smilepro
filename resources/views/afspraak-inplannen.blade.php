@extends($assistent ? 'layouts.praktijk' : 'layouts.smilepro')

@section('title', 'Afspraak inplannen — SmilePro')

@section('content')
    <section class="{{ $assistent ? '' : 'card card-wide' }}" aria-labelledby="page-title">
        <h1 id="page-title">Afspraak inplannen</h1>

        @if (session('status'))
            <p class="success" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <ul class="field-error" role="alert">
                @foreach ($errors->all() as $melding)
                    <li>{{ $melding }}</li>
                @endforeach
            </ul>
        @endif

        <form method="get" action="{{ route('afspraken.inplannen') }}">
            <div class="form-grid">
                <div>
                    <label for="behandeling">Afspraaktype</label>
                    <select id="behandeling" name="behandeling" required>
                        <option value="">Kies een afspraaktype</option>
                        @foreach ($afspraaktypen as $type)
                            <option value="{{ $type }}" @selected($type === $behandeling)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="datum">Datum</label>
                    <input id="datum" name="datum" type="date" min="{{ $vandaag }}" value="{{ $datum }}" required>
                </div>
            </div>
            <button class="button button-inline" type="submit">Bekijk beschikbaarheid</button>
        </form>

        @if ($behandeling !== null)
            <h2>Beschikbaarheid voor {{ $behandeling }} op {{ $datum }}</h2>
            @forelse ($behandelaren as ['medewerker' => $medewerker, 'tijden' => $tijden])
                <h3>{{ $medewerker->volledigeNaam() }}</h3>
                @if ($tijden === [])
                    <p>Geen vrije tijden op deze datum. Kies een andere datum.</p>
                @else
                    <form method="post" action="{{ route('afspraken.opslaan') }}">
                        @csrf
                        <input type="hidden" name="behandeling" value="{{ $behandeling }}">
                        <input type="hidden" name="datum" value="{{ $datum }}">
                        <input type="hidden" name="medewerker_id" value="{{ $medewerker->Id }}">
                        <div class="form-grid">
                            @if ($assistent)
                                <div>
                                    <label for="patientnummer-{{ $medewerker->Id }}">Patiëntnummer</label>
                                    <input id="patientnummer-{{ $medewerker->Id }}" name="patientnummer" placeholder="P-10248"
                                        value="{{ is_string(old('patientnummer')) ? old('patientnummer') : '' }}" required>
                                </div>
                            @endif
                            <div>
                                <label for="tijd-{{ $medewerker->Id }}">Vrij tijdstip bij {{ $medewerker->volledigeNaam() }}</label>
                                <select id="tijd-{{ $medewerker->Id }}" name="tijd" required>
                                    <option value="">Kies een tijdstip</option>
                                    @foreach ($tijden as $tijd)
                                        <option value="{{ $tijd }}">{{ $tijd }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <button class="button button-inline" type="submit">Afspraak inplannen</button>
                    </form>
                @endif
            @empty
                <p>Er is geen actieve behandelaar voor dit afspraaktype.</p>
            @endforelse
        @endif
    </section>
@endsection

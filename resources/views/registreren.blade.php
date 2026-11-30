@extends('layouts.smilepro')

@section('title', 'Registreren — SmilePro')

@section('content')
    <section class="card card-wide" aria-labelledby="page-title">
        <h1 id="page-title">Registreren</h1>
        <p class="lead">Maak een account. Je bent daarna meteen patiënt.</p>

        <form method="post" action="{{ route('registreren.opslaan') }}">
            @csrf
            <label for="voornaam">Voornaam</label>
            <input id="voornaam" name="voornaam" value="{{ old('voornaam') }}" autocomplete="given-name" required>
            @error('voornaam') <p class="field-error">{{ $message }}</p> @enderror

            <label for="achternaam">Achternaam</label>
            <input id="achternaam" name="achternaam" value="{{ old('achternaam') }}" autocomplete="family-name" required>
            @error('achternaam') <p class="field-error">{{ $message }}</p> @enderror

            <label for="geboortedatum">Geboortedatum</label>
            <input id="geboortedatum" name="geboortedatum" type="date" value="{{ old('geboortedatum') }}" required>
            @error('geboortedatum') <p class="field-error">{{ $message }}</p> @enderror

            <label for="telefoonnummer">Telefoon</label>
            <input id="telefoonnummer" name="telefoonnummer" value="{{ old('telefoonnummer') }}" autocomplete="tel">
            @error('telefoonnummer') <p class="field-error">{{ $message }}</p> @enderror

            <label for="emailadres">E-mailadres</label>
            <input id="emailadres" name="emailadres" type="email" value="{{ old('emailadres') }}" autocomplete="email" required>
            @error('emailadres') <p class="field-error">{{ $message }}</p> @enderror

            <label for="straat">Straat</label>
            <input id="straat" name="straat" value="{{ old('straat') }}" autocomplete="address-line1" required>
            @error('straat') <p class="field-error">{{ $message }}</p> @enderror

            <label for="huisnummer">Huisnummer</label>
            <input id="huisnummer" name="huisnummer" value="{{ old('huisnummer') }}" required>
            @error('huisnummer') <p class="field-error">{{ $message }}</p> @enderror

            <label for="postcode">Postcode</label>
            <input id="postcode" name="postcode" value="{{ old('postcode') }}" placeholder="1234 AB" autocomplete="postal-code" required>
            @error('postcode') <p class="field-error">{{ $message }}</p> @enderror

            <label for="woonplaats">Woonplaats</label>
            <input id="woonplaats" name="woonplaats" value="{{ old('woonplaats') }}" autocomplete="address-level2" required>
            @error('woonplaats') <p class="field-error">{{ $message }}</p> @enderror

            <label for="wachtwoord">Wachtwoord</label>
            <input id="wachtwoord" name="wachtwoord" type="password" autocomplete="new-password" required>
            @error('wachtwoord') <p class="field-error">{{ $message }}</p> @enderror

            <label for="wachtwoord_confirmation">Herhaal wachtwoord</label>
            <input id="wachtwoord_confirmation" name="wachtwoord_confirmation" type="password" autocomplete="new-password" required>

            <button class="button" type="submit">Account aanmaken</button>
        </form>

        <p class="fine-print">
            <a href="{{ route('login') }}">Ik heb al een account</a>
        </p>
    </section>
@endsection

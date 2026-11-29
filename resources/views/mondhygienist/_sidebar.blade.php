<aside class="agenda-sidebar">
    <a class="agenda-brand" href="{{ route('mondhygienist.dashboard') }}">
        <span><strong>SmilePro</strong><small>Mondzorg</small></span>
    </a>

    <nav class="agenda-nav" aria-label="Hoofdnavigatie">
        <a class="agenda-nav-item {{ $activeSection === 'agenda' ? 'is-active' : '' }}" href="{{ route('mondhygienist.dashboard') }}"
            @if ($activeSection === 'agenda') aria-current="page" @endif>
            <span class="agenda-nav-icon" aria-hidden="true">▦</span>Agenda
        </a>
        <a class="agenda-nav-item {{ $activeSection === 'patienten' ? 'is-active' : '' }}" href="{{ route('mondhygienist.patienten') }}"
            @if ($activeSection === 'patienten') aria-current="page" @endif>
            <span class="agenda-nav-icon" aria-hidden="true">▤</span>Patiënten
        </a>
        <a class="agenda-nav-item {{ $activeSection === 'afspraken' ? 'is-active' : '' }}" href="{{ route('mondhygienist.afspraken') }}"
            @if ($activeSection === 'afspraken') aria-current="page" @endif>
            <span class="agenda-nav-icon" aria-hidden="true">◉</span>Afspraakdetails
        </a>
    </nav>

    <div class="agenda-sidebar-footer">
        <div class="agenda-profile">
            <span class="agenda-avatar" aria-hidden="true">{{ mb_substr($naam, 0, 1) }}</span>
            <span><strong>{{ $naam }}</strong><small>Mondhygiënist</small></span>
        </div>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button class="agenda-logout" type="submit"><span aria-hidden="true">↪</span>Uitloggen</button>
        </form>
    </div>
</aside>

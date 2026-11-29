@if ($dagen->isEmpty())
    <p class="notice agenda-empty" role="status">{{ $leeg }}</p>
@else
    @foreach ($dagen as $dag => $dagAfspraken)
        <h2 class="agenda-day">
            <time datetime="{{ $dag }}">{{ ucfirst(\Illuminate\Support\Carbon::parse($dag)->locale((string) config('app.locale'))->translatedFormat('l j F Y')) }}</time>
        </h2>

        <div class="agenda-table-wrap">
            <table class="appointment-table">
                <thead>
                    <tr>
                        <th scope="col">Tijd</th>
                        <th scope="col">Patiënt</th>
                        <th scope="col">Behandeling</th>
                        <th scope="col">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($dagAfspraken as $afspraak)
                        <tr>
                            <td class="agenda-time">{{ substr($afspraak->Tijd, 0, 5) }}</td>
                            <td>
                                <a class="agenda-patient-link" href="{{ route('mondhygienist.patient', $afspraak->patient->Patientnummer) }}">
                                    {{ $afspraak->patient->volledigeNaam() }}
                                </a>
                                <small class="agenda-patient-number">{{ $afspraak->patient->Patientnummer }}</small>
                            </td>
                            <td>
                                <span class="agenda-treatment">{{ $afspraak->Behandeling }}</span>
                            </td>
                            <td>
                                <a class="agenda-action" href="{{ route('mondhygienist.afspraak', $afspraak->Id) }}">
                                    Bekijk details
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="agenda-cards">
            @foreach ($dagAfspraken as $afspraak)
                <article class="agenda-card">
                    <div class="agenda-card-time">{{ substr($afspraak->Tijd, 0, 5) }}</div>
                    <div>
                        <a class="agenda-patient-link" href="{{ route('mondhygienist.patient', $afspraak->patient->Patientnummer) }}">
                            {{ $afspraak->patient->volledigeNaam() }}
                        </a>
                        <small class="agenda-patient-number">{{ $afspraak->patient->Patientnummer }}</small>
                    </div>
                    <span class="agenda-treatment">{{ $afspraak->Behandeling }}</span>
                    <a class="agenda-action" href="{{ route('mondhygienist.afspraak', $afspraak->Id) }}">
                        Bekijk details
                    </a>
                </article>
            @endforeach
        </div>
    @endforeach
@endif

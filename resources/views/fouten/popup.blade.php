<div class="afspraak-popup-backdrop" id="database-fout-popup" role="dialog" aria-modal="true" aria-labelledby="popup-titel">
    <div class="afspraak-popup">
        <div class="afspraak-popup-db-icon" aria-hidden="true">
            @include('fouten.database-icoon')
        </div>
        <h2 id="popup-titel">Database werkt niet</h2>
        <p>{{ $melding }}</p>
    </div>
</div>

{{-- Harta interactivă a județului Mureș (site.js → site/hubmap.js). Fără JavaScript rămân căutarea și lista locațiilor. --}}
<div class="sv-hubmap" data-hub-map="{{ $mapUrl }}" data-highlight="{{ $highlight ?? '' }}">
    <form class="sv-hubmap__search" action="/zona-mures/cauta" method="get" role="search" id="cauta">
        <label class="sv-hubmap__label" for="sv-hub-q{{ $highlight ?? '' }}">În ce localitate locuiți?</label>
        <div class="sv-hubmap__field">
            <input id="sv-hub-q{{ $highlight ?? '' }}" name="localitate" type="search" list="sv-hub-places{{ $highlight ?? '' }}" autocomplete="off" placeholder="ex. Berghia, Band, Reghin" required>
            <button type="submit">Caută</button>
        </div>
        <datalist id="sv-hub-places{{ $highlight ?? '' }}"></datalist>
        @if (request()->query('negasit'))
            <p class="sv-hubmap__notfound">Nu am găsit localitatea. Verificați scrierea sau alegeți din lista de mai jos.</p>
        @endif
    </form>
    <div class="sv-hubmap__result" aria-live="polite" hidden></div>
    <div class="sv-hubmap__stage">
        <div class="sv-hubmap__canvas" aria-label="Harta județului Mureș cu locațiile Sevalia"></div>
        <aside class="sv-hubmap__card" aria-live="polite" hidden></aside>
    </div>
    <ul class="sv-hubmap__legend">
        @foreach ($network as $l)
            <li><span class="sv-hubmap__dot" aria-hidden="true"></span>
                @if ($l['url'])<a href="{{ $l['url'] }}">Sevalia {{ $l['short'] }}</a>@else Sevalia {{ $l['short'] }}@endif
                @if ($l['summary'])<span class="sv-hubmap__legend-sub"> — {{ $l['summary'] }}</span>@endif
            </li>
        @endforeach
    </ul>
    <p class="sv-hubmap__credit">{{ $attribution }}</p>
</div>

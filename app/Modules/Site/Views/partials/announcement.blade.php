{{-- Anunțul de pe site (Site → Setări site → Anunț): o singură dată pentru fiecare vizitator. --}}
<div id="sv-announce" class="sv-announce" role="dialog" aria-modal="true" aria-labelledby="sv-announce-title" data-announcement="{{ $announcement['id'] }}" hidden>
    <div class="sv-announce__backdrop" data-announce-close></div>
    <div class="sv-announce__box">
        <button type="button" class="sv-announce__close" data-announce-close aria-label="Închide anunțul">×</button>
        <p class="sv-announce__badge">Nou</p>
        <h2 id="sv-announce-title" class="sv-announce__title">{{ $announcement['title'] }}</h2>
        @if ($announcement['text'] !== '')<p class="sv-announce__text">{{ $announcement['text'] }}</p>@endif
        <div class="sv-announce__actions">
            @if ($announcement['link'])<a class="sv-announce__btn" href="{{ $announcement['link'] }}" data-announce-go>{{ $announcement['button'] }}</a>@endif
            <button type="button" class="sv-announce__later" data-announce-close>Mai târziu</button>
        </div>
    </div>
</div>

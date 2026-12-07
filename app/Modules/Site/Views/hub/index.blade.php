@extends('site::layout')
@section('main')
<div id="wrap" class="sv-hub">
    <section class="sv-hub__hero">
        <div class="container">
            <p class="sv-hub__eyebrow">Rețeaua Sevalia</p>
            <h1>Sevalia în județul Mureș</h1>
            <p class="sv-hub__lead">{{ count($network) }} locații, aceeași grijă pentru pacient: specialiști în Târgu Mureș și medicină de familie aproape de casă.
                Scrieți localitatea dumneavoastră și vedeți imediat care este cea mai apropiată locație Sevalia și unde găsiți specialistul de care aveți nevoie.</p>
        </div>
    </section>

    <section class="sv-hub__section">
        <div class="container">
            @include('site::hub.map', ['highlight' => null])
        </div>
    </section>

    <section class="sv-hub__section sv-hub__section--alt">
        <div class="container">
            <h2>Locațiile Sevalia</h2>
            <div class="sv-hub__cards">
                @foreach ($network as $l)
                    <article class="sv-hub__card">
                        <h3>@if ($l['url'])<a href="{{ $l['url'] }}">Sevalia {{ $l['short'] }}</a>@else Sevalia {{ $l['short'] }}@endif</h3>
                        <p class="sv-hub__addr">{{ $l['address'] }}</p>
                        @if ($l['specialties'])
                            <ul class="sv-hub__tags">
                                @foreach ($l['specialties'] as $s)
                                    <li>@if ($s['url'])<a href="{{ $s['url'] }}">{{ $s['name'] }}</a>@else {{ $s['name'] }}@endif</li>
                                @endforeach
                            </ul>
                        @endif
                        @if ($l['summary'])<p>{{ $l['summary'] }}.</p>@endif
                        @if ($l['phone'])<p><a class="sv-hub__tel" href="tel:{{ preg_replace('/[^0-9+]/', '', $l['phone']) }}">{{ $l['phone'] }}</a></p>@endif
                    </article>
                @endforeach
            </div>
            <p class="sv-hub__more">Toate specialitățile, pe scurt: <a href="/specialitati">specialitățile Sevalia și locațiile în care le găsiți</a>. Detalii despre program și acces: <a href="/locatii">pagina Locații</a>.</p>
        </div>
    </section>

    <section class="sv-hub__section">
        <div class="container">
            <h2>Toate localitățile din județul Mureș</h2>
            <p>Județul Mureș are {{ $uatCount }} de municipii, orașe și comune, cu {{ $placeCount }} de localități. Pentru fiecare găsiți
                satele componente, distanța până la fiecare locație Sevalia și unde se fac consultațiile de medicină de familie și de specialitate.
                Distanțele sunt calculate în linie dreaptă; drumul cu mașina sau cu autobuzul poate fi mai lung.</p>
            @foreach ($groups as $group => $list)
                <h3 class="sv-hub__group">{{ $group }}</h3>
                <ul class="sv-hub__uats">
                    @foreach ($list as $u)
                        <li><a href="/zona-mures/{{ $u['slug'] }}">{{ $u['name'] }}</a>
                            @if ($u['nearest'])<span class="sv-hub__near">{{ $u['nearest']['short'] }}, {{ \App\Modules\Site\Services\Hub\MuresArea::kmLabel($u['nearest']['km']) }}</span>@endif
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </section>

    <section class="sv-hub__section sv-hub__section--cta">
        <div class="container">
            <h2>Nu știți la ce specialist să mergeți?</h2>
            <p>Spuneți-ne ce vă supără și vă îndrumăm către medicul și locația potrivită. <a class="sv-hub__btn" href="/contactus">Scrieți-ne</a></p>
        </div>
    </section>
</div>
@endsection

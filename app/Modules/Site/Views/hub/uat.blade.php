@extends('site::layout')
@php
    use App\Modules\Site\Services\Hub\MuresArea;
    $km = fn ($k) => MuresArea::kmLabel($k);
    $tel = fn ($p) => preg_replace('/[^0-9+]/', '', (string) $p);
    $isSeatOnly = count($uat['villages']) === 1;
    $typeTitle = \Illuminate\Support\Str::ucfirst($typeLabel);
    $loc = fn ($l) => $l['url'] ? '<a href="'.e($l['url']).'">Sevalia '.e($l['short']).'</a>' : 'Sevalia '.e($l['short']);
@endphp
@section('main')
<div id="wrap" class="sv-hub">
    <section class="sv-hub__hero">
        <div class="container">
            <nav class="sv-hub__crumbs" aria-label="Fir de navigare"><a href="/">Acasă</a> › <a href="/zona-mures">Sevalia în județul Mureș</a> › <span>{{ $uat['name'] }}</span></nav>
            <h1>Servicii medicale Sevalia pentru {{ $typeLabel }} {{ $uat['name'] }}</h1>
            <p class="sv-hub__lead">
                {{ $typeTitle }} {{ $uat['name'] }}@if (! $isSeatOnly) (cu {{ count($uat['villages']) === 2 ? 'localitățile' : 'cele '.count($uat['villages']).' localități' }} {{ \App\Modules\Site\Http\Controllers\HubController::list(array_column($uat['villages'], 'name')) }})@endif
                se află la {{ $km($nearest['km']) }} în linie dreaptă de cea mai apropiată locație Sevalia: {!! $loc($nearest) !!}, {{ $nearest['address'] }}.
                @if ($nearest['summary']) Acolo găsiți: {{ mb_strtolower($nearest['summary']) }}.@endif
            </p>
            @if ($nearest['phone'])
                <p><a class="sv-hub__btn" href="tel:{{ $tel($nearest['phone']) }}">Sunați: {{ $nearest['phone'] }}</a> <a class="sv-hub__btn sv-hub__btn--ghost" href="/contactus">Scrieți-ne</a></p>
            @endif
        </div>
    </section>

    <section class="sv-hub__section">
        <div class="container">
            <h2>Cât de departe sunt locațiile Sevalia de {{ $uat['name'] }}</h2>
            <div class="sv-hub__table-wrap">
                <table class="sv-hub__table">
                    <thead><tr><th scope="col">Locația</th><th scope="col">Distanța (linie dreaptă)</th><th scope="col">Specialități</th><th scope="col">Telefon</th></tr></thead>
                    <tbody>
                        @foreach ($byDistance as $l)
                            <tr>
                                <th scope="row">{!! $loc($l) !!}<span class="sv-hub__addr">{{ $l['address'] }}</span></th>
                                <td>{{ $km($l['km']) }}</td>
                                <td>{{ implode(', ', array_column($l['specialties'], 'name')) ?: $l['summary'] }}</td>
                                <td>@if ($l['phone'])<a href="tel:{{ $tel($l['phone']) }}">{{ $l['phone'] }}</a>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="sv-hub__note">Distanțele sunt măsurate în linie dreaptă de la {{ $uat['name'] }}; pe drum pot fi mai mari. Programul fiecărei locații îl găsiți pe <a href="/locatii">pagina Locații</a>.</p>
        </div>
    </section>

    <section class="sv-hub__section sv-hub__section--alt">
        <div class="container"><div class="sv-hub__split">
            <div>
                <h2>Medicină de familie aproape de {{ $uat['name'] }}</h2>
                @if ($family)
                    <p>Cel mai apropiat cabinet Sevalia de medicină de familie este {!! $loc($family) !!} ({{ $km($family['km']) }}), {{ $family['address'] }}.
                        Medicul de familie consultă copii și adulți, urmărește bolile cronice și vă trimite la specialist atunci când este nevoie.
                        Pentru programări și pentru întrebări despre înscrierea pe lista medicului de familie, sunați la
                        @if ($family['phone'])<a href="tel:{{ $tel($family['phone']) }}">{{ $family['phone'] }}</a>@else locație @endif.</p>
                @else
                    <p>Pentru medicina de familie, contactați-ne și vă îndrumăm.</p>
                @endif
            </div>
            <div>
                <h2>Specialiști Sevalia pentru pacienții din {{ $uat['name'] }}</h2>
                <ul class="sv-hub__spec">
                    @foreach ($specialists as $item)
                        @continue($item['specialty']['slug'] === 'medicina-de-familie')
                        <li>
                            <strong>@if ($item['specialty']['url'])<a href="{{ $item['specialty']['url'] }}">{{ $item['specialty']['name'] }}</a>@else {{ $item['specialty']['name'] }}@endif</strong>
                            — {!! $loc($item['location']) !!}, {{ $km($item['location']['km']) }}
                        </li>
                    @endforeach
                </ul>
                <p><a href="/specialitati">Toate specialitățile Sevalia</a></p>
            </div>
        </div></div>
    </section>

    @unless ($isSeatOnly)
    <section class="sv-hub__section">
        <div class="container">
            <h2>Localitățile din {{ $typeLabel }} {{ $uat['name'] }}</h2>
            <p>Pentru fiecare localitate: codul poștal și cea mai apropiată locație Sevalia.</p>
            <div class="sv-hub__table-wrap">
                <table class="sv-hub__table sv-hub__table--compact">
                    <thead><tr><th scope="col">Localitatea</th><th scope="col">Cod poștal</th><th scope="col">Cea mai apropiată locație Sevalia</th></tr></thead>
                    <tbody>
                        @foreach ($villages as $v)
                            <tr id="{{ $v['anchor'] }}">
                                <th scope="row">{{ $v['name'] }}@if (! empty($v['hu']) && $v['hu'] !== $v['name'])<span class="sv-hub__alt" lang="hu"> ({{ $v['hu'] }})</span>@endif</th>
                                <td>{{ $v['postal'] ?? '—' }}</td>
                                <td>{!! $loc($v['nearest']) !!}, {{ $km($v['nearest']['km']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
    @endunless

    <section class="sv-hub__section sv-hub__section--alt">
        <div class="container">
            <h2>Harta: {{ $uat['name'] }} și locațiile Sevalia</h2>
            @include('site::hub.map', ['highlight' => $uat['slug']])
        </div>
    </section>

    <section class="sv-hub__section">
        <div class="container">
            <h2>Localități vecine</h2>
            <ul class="sv-hub__uats sv-hub__uats--inline">
                @foreach ($neighbours as $n)
                    <li><a href="/zona-mures/{{ $n['slug'] }}">{{ $n['name'] }}</a></li>
                @endforeach
                <li><a href="/zona-mures">Toate localitățile din județul Mureș</a></li>
            </ul>
        </div>
    </section>
</div>
@endsection

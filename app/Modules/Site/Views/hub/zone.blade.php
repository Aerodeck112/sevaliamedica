@php
    $tel = preg_replace('/[^0-9+]/', '', (string) $location['phone']);
    $names = array_column($uats, 'name');
@endphp
<section class="sv-zone pt48 pb48" aria-labelledby="sv-zone-{{ $location['slug'] }}">
    <div class="container">
        <p class="sv-hub__eyebrow">Sevalia în județul Mureș</p>
        <h2 id="sv-zone-{{ $location['slug'] }}">{{ $label }} la Sevalia {{ $location['short'] }}, aproape de dumneavoastră</h2>
        <p class="sv-zone__lead">{{ $label }}: Sevalia {{ $location['short'] }}, {{ $location['address'] }}. @if ($location['phone']) Programări la <a href="tel:{{ $tel }}">{{ $location['phone'] }}</a>. @endif
            Este cea mai apropiată locație Sevalia pentru pacienții din {{ \App\Modules\Site\Http\Controllers\HubController::list(array_slice($names, 0, 4)) }}{{ count($names) > 4 ? ' și din localitățile de mai jos' : '' }}.
            Pentru fiecare localitate găsiți, pe pagina ei, satele, distanța și celelalte specialități Sevalia din apropiere.</p>
        <ul class="sv-zone__list">
            @foreach ($uats as $u)
                <li><a href="/zona-mures/{{ $u['slug'] }}">{{ $u['name'] }}</a>
                    <span>{{ $u['type'] }}@if ($u['villages'] > 1), {{ $u['villages'] }} localități @endif · {{ \App\Modules\Site\Services\Hub\MuresArea::kmLabel($u['km']) }}</span></li>
            @endforeach
        </ul>
        <p class="sv-zone__note">Distanțele sunt în linie dreaptă, de la centrul fiecărei localități. <a href="/zona-mures">Căutați-vă localitatea pe harta județului Mureș</a> · <a href="/locatii">Toate locațiile Sevalia</a></p>
    </div>
</section>

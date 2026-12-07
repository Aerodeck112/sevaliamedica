@extends('site::layout')
@php $tel = fn ($p) => preg_replace('/[^0-9+]/', '', (string) $p); @endphp
@section('main')
<div id="wrap" class="sv-hub">
    <section class="sv-hub__hero">
        <div class="container">
            <nav class="sv-hub__crumbs" aria-label="Fir de navigare"><a href="/">Acasă</a> › <span>Specialități</span></nav>
            <h1>Specialitățile Sevalia</h1>
            <p class="sv-hub__lead">Sevalia reunește în județul Mureș {{ count($items) }} specialități medicale, în {{ count($network) }} locații:
                specialiști în Târgu Mureș și medicină de familie în Band și în Sâncraiu de Mureș. Mai jos găsiți, pentru fiecare specialitate,
                locația în care se face, adresa și telefonul pentru programare.</p>
        </div>
    </section>
    <section class="sv-hub__section">
        <div class="container">
            <div class="sv-hub__cards sv-hub__cards--wide">
                @foreach ($items as $item)
                    <article class="sv-hub__card" id="{{ $item['slug'] }}">
                        <h2 class="h3">@if ($item['url'])<a href="{{ $item['url'] }}">{{ $item['name'] }}</a>@else {{ $item['name'] }}@endif</h2>
                        @if ($item['text'])<p>{{ $item['text'] }}</p>@endif
                        <ul class="sv-hub__where">
                            @foreach ($item['locations'] as $l)
                                <li>@if ($l['url'])<a href="{{ $l['url'] }}">Sevalia {{ $l['name'] }}</a>@else Sevalia {{ $l['name'] }}@endif
                                    <span class="sv-hub__addr">{{ $l['address'] }}@if ($l['phone']) · <a href="tel:{{ $tel($l['phone']) }}">{{ $l['phone'] }}</a>@endif</span></li>
                            @endforeach
                        </ul>
                        @if ($item['url'])<p><a href="{{ $item['url'] }}">Detalii despre {{ mb_strtolower($item['name']) }}</a></p>@endif
                    </article>
                @endforeach
            </div>
            <p class="sv-hub__more">Terapiile de recuperare (kinetoterapie, fizioterapie, decompresie vertebrală și altele) sunt pe pagina <a href="/servicii">Servicii</a>.
                Nu știți ce specialist vă trebuie? <a href="/contactus">Scrieți-ne</a> și vă îndrumăm. Vedeți și <a href="/zona-mures">harta locațiilor Sevalia din județul Mureș</a>.</p>
        </div>
    </section>
</div>
@endsection

<section class="sv-zone sv-zone--services pt48 pb48">
    <div class="container">
        <h2>{{ $heading }}</h2>
        <ul class="sv-services">
            @foreach ($items as $item)
                <li><a href="{{ $item['url'] }}">{{ $item['name'] }}</a>@if ($item['text']) <span>{{ $item['text'] }}</span>@endif</li>
            @endforeach
        </ul>
        @if ($all)<p class="sv-zone__note"><a href="/servicii">Toate serviciile de recuperare Sevalia</a></p>@endif
    </div>
</section>

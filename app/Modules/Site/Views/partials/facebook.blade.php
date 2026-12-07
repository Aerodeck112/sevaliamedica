{{-- Postările paginii de Facebook (Page Plugin). Facebook poate folosi cookie-uri: cadrul se încarcă doar după
     consimțământul pentru marketing sau după ce vizitatorul apasă butonul (site/facebook.js). --}}
<div class="sv-fb" data-fb-page="{{ $url }}">
    <div class="sv-fb__intro">
        <p class="sv-fb__eyebrow">Sevalia pe Facebook</p>
        <h2 class="sv-fb__title">Noutăți, sfaturi și povești din clinică</h2>
        <p>Postăm zilnic pe pagina Sevalia Medica: noutăți din locații, sfaturi de la medici și terapeuți, oferte și evenimente.</p>
        <p><a class="sv-fb__follow" href="{{ $url }}" target="_blank" rel="noopener">Urmăriți Sevalia Medica pe Facebook</a></p>
    </div>
    <div class="sv-fb__frame" data-fb-frame>
        <div class="sv-fb__gate">
            <p>Postările sunt afișate direct de Facebook, care poate folosi cookie-uri. Le încărcăm doar cu acordul dumneavoastră.</p>
            <button type="button" class="sv-fb__load" data-fb-load>Afișează postările de pe Facebook</button>
        </div>
    </div>
</div>

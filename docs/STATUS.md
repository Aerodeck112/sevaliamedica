# Starea sinceră a funcționalităților

Tabel actualizat la fiecare etapă. Coloane: **implementat** · **testat local** (teste automate și/sau simulare
locală) · **testat staging** (pe hostingul clinicii) · **verificat cu serviciul extern** · **blocat de acces/date**.
„—” = nu se aplică. „Testat staging” rămâne „nu” până la existența unui staging pe hostingul clinicii.

## Pacienți și programări (etapa 4)

| Funcționalitate | Implementat | Testat local | Testat staging | Verificat cu serviciul extern | Blocat de acces/date |
|---|---|---|---|---|---|
| Fișa pacientului (identificare, contact, reprezentanți, preferințe comunicare, observații) | ✅ | ✅ | ❌ | — | — |
| CNP criptat + index orb, afișare mascată, dezvăluire auditată | ✅ | ✅ | ❌ | — | — |
| Duplicate: blocare la CNP/document, avertizare nume+dată/telefon, fără fuziuni automate | ✅ | ✅ | ❌ | — | — |
| Unirea fișelor (permisiune, reconfirmare, motiv, audit, mutare prin participanți) | ✅ | ✅ | ❌ | — | — |
| Relația de îngrijire + acces de urgență | ✅ | ✅ | ❌ | — | — |
| Program de lucru, pauze, concedii, ore suplimentare, închideri | ✅ | ✅ | ❌ | — | Programul real al personalului: îl introduce clinica |
| Rezervare simultană persoană + sală (capacitate) + aparat, alocare automată / manuală | ✅ | ✅ | ❌ | — | Sălile și aparatele reale: le introduce clinica (în demo sunt fictive) |
| Prevenirea conflictelor la cereri concurente (2 procese reale + control negativ) | ✅ | ✅ | ❌ | — | — |
| Statusuri și tranziții validate, istoric cu motive | ✅ | ✅ | ❌ | — | — |
| Serii de ședințe (plan cu conflicte și alternative, creare parțială cu acord, reprogramare) | ✅ | ✅ | ❌ | — | — |
| Listă de așteptare + potrivire la anulare + ofertă (eveniment pentru notificări) | ✅ | ✅ | ❌ | — | Trimiterea mesajului: modulul Notifications |
| Calendar zi/săptămână, coloane personal/săli, filtre, drag-and-drop, alternativă accesibilă | ✅ | ⚠️ randare testată automat; tragerea verificată manual în capturi, fără test automat de browser | ❌ | — | — |
| Solicitări de pe site (contract AppointmentIntake), confirmare automată după reguli | ✅ | ✅ | ❌ | — | Formularul public îl leagă modulul Site |
| Programare online pe site (`/programare-online`): serviciu → locație/specialist → zi → oră libere reale → date | ✅ | ✅ (teste + parcurgere completă în browser, desktop și mobil) | ❌ | — | Serviciile oferite online și programul real: le marchează clinica (Catalog servicii → „Programare online pe site”) |
| Reverificarea intervalului la trimitere; confirmare automată doar după regulile clinicii, altfel solicitare | ✅ | ✅ | ❌ | — | — |
| Ore online limitate la programul public al locației; bară „Sună acum / Programare online” pe mobil | ✅ | ✅ | ❌ | — | Programul de vineri e contradictoriu pe siteul vechi (vezi OBSERVATII-CONTINUT) |
| Linkuri pentru pacient (anulare, cerere reprogramare) | ✅ | ✅ | ❌ | — | Trimiterea linkului: modulul Notifications |
| Servicii efectuate (service_records) cu corectare fără ștergere | ✅ | ✅ | ❌ | — | — |
| Reguli de programare și acces editabile din panou, auditate | ✅ | ✅ | ❌ | — | Valorile reale: le stabilește clinica |
| Dashboard recepție / medic-terapeut | ✅ | ✅ | ❌ | — | — |

## Limitări cunoscute (etapa 4)

- Tragerea în calendar nu are încă test automat de browser (Playwright); validarea conflictelor e pe server și
  testată prin endpointul JSON.
- Seriile acceptă o ședință pe zi; mai multe ședințe în aceeași zi se programează individual.
- Capacitatea sălii se calculează ca suprapunere maximă în interval (corect pentru programări cu durate diferite).
- Fereastra relației de îngrijire bazată pe programări include programările viitoare confirmate.

## Actualizări, backup, recuperare, instalare (etapa 8)

| Funcționalitate | Implementat | Testat local | Testat staging | Verificat cu serviciul extern | Blocat de acces/date |
|---|---|---|---|---|---|
| Pachet ZIP cu manifest, semnătură Ed25519, SHA-256 pe fișier | da | da (teste + pachete reale 0.1.0/0.2.0/0.2.1) | nu | — | cheia de producție negenerată |
| Respingere pachet: manifest lipsă/corupt, semnătură greșită/cheie neautorizată, checksum, zip-slip, symlink, zip bomb, fișier nedeclarat | da | da (15 teste) | nu | — | — |
| Unelte de release: `sevalia:release:keygen`, `sevalia:release:build` (install/update) | da | da (pachete reale construite) | — | — | — |
| Tab „Actualizări” (încărcare, verificări preliminare, progres, changelog, istoric, erori, recuperare) | da | da (teste HTTP + capturi) | nu | — | — |
| Reautentificare parolă + MFA pentru încărcare, pornire, recuperare | da | da | nu | — | — |
| Verificări preliminare (spațiu, PHP, extensii, drepturi, versiune, BD, concurență) | da | da (inclusiv spațiu insuficient simulat, versiune incompatibilă) | nu | — | valorile reale ale hostingului |
| Mașina de stări cu pași reluabili, jurnal JSON, blocare concurentă (fișier + index unic) | da | da (întrerupere și reluare, două actualizări, doi pași simultani) | nu | — | — |
| Mentenanță pe durata instalării (scrieri și cron oprite) | da | da | nu | — | — |
| Backup verificat obligatoriu înainte de instalare | da | da | nu | — | — |
| Revenire automată a codului (eșec înainte de migrări, health check eșuat) | da | da | nu | — | — |
| Migrare eșuată: BD neatinsă automat, opțiuni explicite, restaurare exactă din backup | da | da (test + simulare cu pachet real 0.2.1) | nu | — | — |
| Health check al noului cod: în cererea web servită de noul cod (în proces); din CLI în proces separat (`sevalia:health`, limită 30 s) | da | da (teste: verificare amânată, cod nou neservit → revenire) | parțial: pe sevalia.ro, 0.9.2 a rămas blocată la vechea verificare în proces separat (LiteSpeed) | — | confirmarea pe hosting la instalarea 0.9.4 |
| Eroare fatală într-un pas (timp maxim de execuție) → pas eșuat + regulile obișnuite de revenire | da | da (test) | nu | — | — |
| Actualizare blocată (fără progres 5 min): fără reîncercare automată, „Oprește actualizarea blocată” | da | da (teste) | nu | — | — |
| `repara-actualizare.php` (deblocare unică pentru ≤ 0.9.3, cu cheia de recuperare: finalizare verificată sau revenire fără migrări) | da | da (simulare: finalizare, revenire, cheie greșită, autoștergere) | nu | — | rularea pe sevalia.ro |
| Actualizare peste o versiune cu date existente (date CMS/tarife păstrate) | da | da (test + simulare 0.1.0 → 0.2.0) | nu | — | — |
| Front controller `public_html/index.php` fără symlinkuri, `.htaccess` | da | da (simulare cu serverul PHP încorporat) | nu | — | comportamentul Apache/LiteSpeed real |
| Lansator stabil `<deploy>/artisan` pentru cron | da | da (simulare) | nu | — | — |
| `recovery.php` independent (cheie, limitare, comutare versiune, mentenanță, jurnal) | da | da (teste unitare + HTTP fără aplicație) | nu | — | — |
| `sevalia:install` (chei, migrări, seedere de instalare, admin, activare, publicare) | da | da (simulare instalare din pachet real) | nu | — | acces la hosting |
| `sevalia:install --check` — raport al mediului real | da | da | nu | — | rulare pe hosting |
| Backup BD în PHP pur, criptat, pe bucăți, reluabil, retenție, cron | da | da (restaurare cu date identice, întrerupere, trunchiere, modificare) | nu | — | — |
| Backup documente private, criptat, cu SHA-256 pe fișier | da | da | nu | — | — |
| Restaurare explicită într-o bază aleasă (implicit nu peste producție) | da | da | nu | — | baza de verificare se creează din cPanel |
| UI Backupuri (listă, creare, verificare, descărcare auditată) | da | da | nu | — | — |
| Copie externă a backupurilor (în afara serverului) | doar documentat | — | — | — | alegerea spațiului de stocare de către clinică |

## Tablete recepție: consimțăminte și recenzii (modulul Kiosk)

| Funcționalitate | Implementat | Testat local | Testat staging | Verificat cu serviciul extern | Blocat de acces/date |
|---|---|---|---|---|---|
| Asocierea tabletei cu un cod de 8 caractere (o singură dată), token păstrat doar ca hash, revocare | ✅ | ✅ | ❌ | — | — |
| Cod de 6 cifre per pacient (HMAC, expirare configurabilă, blocare după 5 coduri greșite) | ✅ | ✅ | ❌ | — | — |
| Semnarea consimțământului pe ecran: text versionat, bifă de acord, reprezentant legal opțional, refuz | ✅ | ✅ (teste + capturi în browser) | ❌ | — | Textele reale ale consimțămintelor: le introduce clinica |
| Semnătura salvată criptat ca document al pacientului + amprentele SHA-256 ale textului și semnăturii | ✅ | ✅ | ❌ | — | — |
| Recenzie după un serviciu efectuat: serviciu, specialist, 1–5 stele, comentariu opțional criptat | ✅ | ✅ | ❌ | — | — |
| Recenzie trimisă direct pe tabletă (se deschide singură, fără cod) | ✅ | ✅ | ❌ | — | — |
| Statistici pe specialiști și servicii, publicare pe site doar cu acordul pacientului | ✅ | ✅ | ❌ | — | Afișarea recenziilor publicate pe site: neimplementată încă |
| Cod QR către recenzia Google după orice recenzie (fără filtrare după notă) | ✅ | ⚠️ randare testată, linkul real lipsește | ❌ | ❌ | Linkul Google Business Profile al clinicii |
| Ecranul tabletei revine singur la început după inactivitate | ✅ | ⚠️ verificat manual | ❌ | — | — |

Semnătura desenată pe tabletă este o **semnătură electronică simplă**, nu o semnătură electronică calificată.
Dacă un anumit document cere semnătură calificată, clinica trebuie să folosească un serviciu calificat separat.
Modul „kiosk” al tabletei (fixarea aplicației/browserului pe ecran) se configurează din sistemul tabletei.

## Marketing: audit SEO automat, Google și vizibilitate AI (modulul Marketing)

| Funcționalitate | Implementat | Testat local | Testat staging | Verificat cu serviciul extern | Blocat de acces/date |
|---|---|---|---|---|---|
| Audit SEO automat al tuturor paginilor publicate (noaptea, pe loturi din cron; manual din panou) | ✅ | ✅ (teste + rulare reală pe 62 de pagini: scor 95) | ❌ | — | — |
| Corector SEO: propuneri pentru titluri, descrieri, noindex pe confirmări, pagini informative; aplicare cu istoric și re-audit; sarcini pentru ce cere conținut | ✅ | ✅ (teste + aplicare pe copia siteului: 97 → 100, 3 erori → 0; 5 pagini de servicii cer text) | ❌ | — | text de la clinică pentru /dry-needling, /neurologie, /recuperare-medicala-mures, /medicina-de-familie-band-mures, /ghid-intrebari-medicina-interna |
| Verificări: titlu, descriere, H1, canonical, limbă, alt, linkuri rupte, trimiteri la siteul vechi, JSON-LD, text puțin, duplicate | ✅ | ✅ | ❌ | — | — |
| Cuvinte cheie urmărite (22 implicite, cerute de clinică) cu potrivire în titlu/H1/descriere/text | ✅ | ✅ | ❌ | — | — |
| Istoric și evoluția scorului, widget pe ecranul principal | ✅ | ✅ | ❌ | — | — |
| Descriere implicită din primul paragraf al paginii, când lipsește în CMS (marcată în audit) | ✅ | ✅ | ❌ | — | Descrierile scrise de mână: clinica |
| Verificare Google Search Console și Bing (etichetă meta) | ✅ | ✅ | ❌ | ❌ | Contul Google/Bing al clinicii |
| Linkuri directe de inspectare/reindexare în Search Console | ✅ | ✅ | ❌ | ❌ | Proprietatea Search Console |
| Google Business Profile legat în datele structurate (`sameAs`) | ✅ | ✅ | ❌ | ❌ | Linkul profilului |
| IndexNow (Bing, Yandex…) la publicare, din cron, doar în producție | ✅ | ✅ (cerere simulată) | ❌ | ❌ | — |
| `/llms.txt` și accesul crawlerilor AI în robots.txt (permis / doar căutare / blocat) | ✅ | ✅ | ❌ | — | — |
| Poziții reale în Google și trafic (Search Console API) | ❌ | — | — | — | Necesită OAuth cu contul Google al clinicii; neimplementat |

Limite asumate: Google nu oferă un API de reindexare pentru siteuri obișnuite (Indexing API e doar pentru anunțuri de
joburi și transmisiuni live), iar ping-ul de sitemap a fost retras în 2023; reindexarea rămâne un clic în Search
Console. Auditul măsoară ce ține de site; poziția în Google depinde și de recenzii, profilul Google Business și
linkuri externe. Nimic din audit nu garantează locul 1.

## Site: schițe anatomice animate și harta corpului

| Funcționalitate | Implementat | Testat local | Testat staging | Verificat cu serviciul extern | Blocat de acces/date |
|---|---|---|---|---|---|
| Siluetă anatomică în linie pe copertele paginilor de servicii, desenată la apariție, cu zona tratată evidențiată | ✅ | ✅ (teste + capturi desktop/mobil) | ❌ | — | — |
| Harta „Unde simțiți durere sau disconfort?” pe prima pagină, cu legături doar spre pagini publicate | ✅ | ✅ | ❌ | — | — |
| Respectă `prefers-reduced-motion` (desen static), funcționează fără JavaScript, navigare din tastatură | ✅ | ⚠️ verificat manual | ❌ | — | — |
| Pornire/oprire și poziția hărții din Site → Setări | ✅ | ✅ | ❌ | — | — |

Asocierea zonă → terapie este navigare orientativă (pe baza paginilor existente), nu o recomandare medicală; harta
afișează mențiunea că tratamentul îl stabilește medicul. Conținutul și ordinea secțiunilor originale nu se schimbă:
harta se inserează la randare, după secțiunea aleasă.

## Site: asistentul Sevalia (modulul Assistant)

| Funcționalitate | Implementat | Testat local | Testat staging | Verificat cu serviciul extern | Blocat de acces/date |
|---|---|---|---|---|---|
| Asistent pe site: program, adrese, contact, programare, specialități și medici, din datele clinicii | ✅ | ✅ (teste + capturi desktop/mobil) | ❌ | — | — |
| Răspunsuri din conținutul public (întrebări frecvente, descrieri, texte), cu legătură la pagina-sursă | ✅ | ✅ | ❌ | — | — |
| Tarife și decontare: trimite la pagina de tarife / recepție; nu afișează prețuri inventate | ✅ | ✅ | ❌ | — | — |
| Urgențe (durere în piept, respirație, leșin, semne de AVC, sângerare, autovătămare) → 112 | ✅ | ✅ | ❌ | — | Linie de sprijin emoțional: de confirmat de clinică |
| Confidențialitate: fără AI extern, fără cookie, întrebarea doar în corpul cererii, nu se păstrează | ✅ | ✅ | ❌ | — | — |
| Model AI extern (opțional) | ❌ | — | — | — | Decizia clinicii + contract de prelucrare (INTREBARI.md, F) |

Asistentul nu înțelege limbajul ca un model AI: recunoaște intențiile practice după cuvinte și caută în textele
siteului. Întrebările formulate neobișnuit pot primi răspunsul „nu am găsit un răspuns sigur” cu trimitere la recepție.

## Aranjare pe ecrane (verificare automată)

`tools/screenshots/depasiri-panou.mjs` (panou: 88 de pagini, 5 roluri, 390/768/1440 px) și verificarea paginilor
publice (63 de pagini, 360/390/768/1440 px) nu găsesc elemente care ies din ecran (2026-10-28). Calendarul pe
telefon are derulare orizontală proprie când sunt multe coloane de personal (intenționat).

## Cerințe de hosting

Confirmate de clinică la 2026-10-25 (PHP 8.3+, SSH/Terminal, Composer, cron); **de verificat la instalare** cu
`php artisan sevalia:install --check`. Valorile reale se notează aici după prima rulare.

## Panoul pe etape și e-mailul pentru solicitări (0.9.9)

| Funcționalitate | Implementat | Testat local | Testat staging | Verificat cu serviciul extern | Blocat de acces/date |
|---|---|---|---|---|---|
| E-mail către clinică la fiecare solicitare (CRM și „Mesaje din site”), fără mesajul liber și data nașterii; adrese configurabile | ✅ | ✅ (teste: conținut, destinatari, gol = oprit, fallback) | ❌ | ❌ | livrarea reală depinde de SMTP/sendmail pe hosting |
| Funcții panou pe etape (meniu și carduri ascunse; etapa 1 mereu activă; audit la schimbare) | ✅ | ✅ (teste + capturi `docs/capturi/etapa-panou-simplu`) | ❌ | — | — |

## Sevalia Hub: județul Mureș (0.10.0)

- Implementat: `/zona-mures` (hartă interactivă, căutarea localității), 102 pagini de municipii, orașe și comune,
  `/specialitati`, secțiunile de pe prima pagină (hartă, Facebook), linkuri în meniul „Locații” și în subsol,
  coordonatele și specialitățile locațiilor editabile în Administrare → Locații. Detalii: `docs/HUB.md`.
- **Neconfirmat**: coordonatele exacte pentru Maurer (numărul străzii) și Band (str. Păcii 19) — aproximative, de
  corectat din panou.
- **Neverificat din mediul de dezvoltare**: afișarea postărilor Facebook — Facebook cere autentificare pentru
  traficul din centre de date; de verificat pe siteul public după instalare.
- Distanțele sunt în linie dreaptă și sunt afișate ca atare.


## SEO 100 și geo-SEO pe paginile de servicii (0.10.1)

- Implementat: analiza SEO din panou dă 100 pe toate cele 66 de pagini (0 erori, 0 avertismente pe pagini).
  Titluri și descrieri în limite, pagina de confirmare `noindex`, paginile informative marcate, H1 cu localitatea pe
  „Recuperare medicală”, secțiunile „aproape de dumneavoastră” (widgetul `zona`) și lista terapiilor de recuperare
  (widgetul `servicii`) pe paginile de servicii. Lista paginilor: `App\Modules\Cms\Services\SeoLaunch`.
- **Blocat de date (clinică)**: codul de verificare Google Search Console și linkul profilului Google Business
  (Marketing → Google și AI) — singurele avertismente rămase în auditul de site.
- Pozițiile în Google nu depind doar de site: profilul Google Business (unde Sevalia este deja prima, 4,9★, 156 de
  recenzii, la „recuperare medicală tg mureș”), recenziile și linkurile externe contează; reindexarea durează
  de la câteva zile la câteva săptămâni după publicare.

## Conținut pentru pacienți: recuperare medicală și kinetoterapie (0.10.2)

- Implementat: secțiuni informative și întrebări frecvente (FAQPage) pe `/recuperare-medicala-mures` (~2.200 de
  cuvinte pe pagină, față de ~55) și `/kinetoterapie`. Sursa: `App\Modules\Cms\Services\RecoveryContent`. Analiza SEO
  rămâne 100.
- **De validat (clinică)**: textele sunt informații medicale generale, scrise prudent (planul îl stabilește medicul,
  orientările după operații depind de chirurg); trebuie recitite de medicul de reabilitare medicală al Sevalia.
- **Confirmat de clinică (2026-12-08)**: se primesc pacienți cu bilet de trimitere pentru recuperare și
  kinetoterapie (0.10.3: secțiune dedicată și răspunsul „Da” în întrebările frecvente). **Neconfirmat**: condițiile
  concrete (actele, numărul de ședințe, termenele) — pagina îndrumă pacientul să sune. Tarifele nu apar pe pagini.

## Adresa canonică după APP_URL (0.10.4)

- Problemă găsită în producție (2026-12-08): canonical `https://www.sevalia.ro/...`, dar www redirecționează 301 la
  `https://sevalia.ro`; Search Console: 152 de pagini neindexate, 26 indexate (04.12.2026). Analiza SEO din panou
  dădea 80 (202 erori `legacy_reference` pe imaginile de pe sevalia.ro).
- Implementat: `sevalia.site.canonical_host` = `SEVALIA_CANONICAL_URL` sau, implicit, `APP_URL`; analiza tratează
  domeniul siteului cu/fără www ca propriu; verificarea de site `canonical_host_mismatch`; golirea cache-ului paginilor.
- **De făcut (clinică, după instalare)**: în Search Console — retrimiterea sitemapului `https://sevalia.ro/sitemap.xml`
  și „Validați remedierea” la motivele de neindexare; reindexarea durează zile–săptămâni.

## Fotografii ale locațiilor pe hartă (0.10.5)

- Implementat: `locations.photo_media_id`, câmpul „Fotografie a locației” (tip `image` în nomenclatoare,
  `ResourceController`), fotografia în fișa locației pe harta interactivă (`hubmap.js`).
- **Blocat de date (clinică)**: nu există fotografii reale ale clădirilor în arhivă (doar hărți de traseu, imagini de
  stoc și ilustrații); fotografiile se încarcă din panou pentru Unirii, Maurer, Band și Sâncraiu de Mureș.

## Actualizări la un clic (în lucru)

- Implementat: `App\Modules\Updates\Channel\UpdateChannel` (release-uri GitHub, verificare zilnică, descărcare
  limitată la gazdele GitHub), butonul „Instalează versiunea X” cu reconfirmarea parolei; semnătura se verifică la fel
  ca la încărcarea manuală.
- **Blocat (clinică)**: secretul `SEVALIA_FRAZA` în GitHub → Settings → Secrets and variables → Actions, pentru
  workflow-ul care va construi și semna release-urile (de adăugat după configurarea secretului).

## Sâncraiu de Mureș: personal și program (0.10.6)

- Implementat: `App\Modules\Cms\Services\SancraiuStaff` — numele „dr. Tovissi Gabriella” (confirmat de clinică la
  2026-12-09) în pagini și fișe; fișele de personal pentru medicul de familie și psiholog, legate de locația Sâncraiu,
  cu programul de cabinet din `SancraiuPage::SCHEDULE`.
- Corectat: `TeamBlock` dădea unei persoane noi fotografia cardului copiat; acum folosește
  `/images/echipa-fara-fotografie.svg`.
- **Blocat de date (clinică)**: fotografiile celor două persoane; gradul profesional al medicului (pe site apare doar
  „medic de familie”). Programarea online le oferă ore doar pentru serviciile din catalog marcate „programare online”
  pentru medicină de familie / psihologie (durata serviciului o stabilește clinica).


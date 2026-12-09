# Jurnalul modificărilor

Formatul: o secțiune `## [versiune] — dată` pentru fiecare release. Textul secțiunii este inclus în pachetul de
actualizare și afișat administratorului înainte de instalare.

## [0.10.6] — 2026-12-09

Se poate instala direct peste 0.9.1 – 0.10.5 (semnat cu cheia `3579dcd25cf84891`).

**Sâncraiu de Mureș: numele medicului și medicii la programare.**

- Numele corect al medicului de familie este **dr. Tovissi Gabriella** (cu doi „l”): corectat pe pagina locației, în
  descrierea pentru Google și oriunde mai apărea pe site.
- Dr. Tovissi Gabriella (medic de familie) și Godan Ioana (psiholog) apar în Clinică → Personal, la locația
  Sâncraiu de Mureș: în lista „Medic” a formularului de programare, în programarea online și în calendarul recepției,
  cu programul de cabinet confirmat (orele pe teren nu se oferă la programare). Apar și în secțiunea „Echipa”.
- Echipa: o persoană nouă fără fotografie apare cu simbolul Sevalia; înainte, cardul ei prelua din greșeală
  fotografia altui medic. Fotografiile se adaugă din Clinică → Personal.

## [0.10.5] — 2026-12-09

Se poate instala direct peste 0.9.1 – 0.10.4 (semnat cu cheia `3579dcd25cf84891`).

**Fotografii pe harta județului și pregătirea actualizărilor la un clic.**

- Clinică → Locații: câmp nou „Fotografie a locației”. Fotografia apare în fișa locației de pe harta interactivă
  (/zona-mures și paginile comunelor). Se acceptă JPG, PNG și WebP; imaginea este reencodată, iar datele de
  localizare și celelalte metadate din fișier se elimină.
- Actualizări: panoul poate afișa „Versiune nouă disponibilă” și instala pachetul semnat cu un clic (descărcare,
  verificarea semnăturii, backup, instalare), cu verificare automată zilnică. Butonul apare după ce versiunile încep
  să fie publicate automat pe GitHub; până atunci încărcarea manuală rămâne disponibilă.

## [0.10.4] — 2026-12-08

Se poate instala direct peste 0.9.1 – 0.10.3 (semnat cu cheia `3579dcd25cf84891`).

**Corectură importantă pentru indexarea în Google: adresa canonică.**

- Siteul răspunde pe `sevalia.ro` (www.sevalia.ro redirecționează aici), dar fiecare pagină îi declara lui Google ca
  adresă oficială `www.sevalia.ro/...` — adică o adresă care redirecționa înapoi. Semnalele contradictorii explică
  numărul mare de pagini neindexate din Search Console. Acum adresa canonică (canonical, og:url, sitemap, date
  structurate) urmează automat adresa siteului din `APP_URL`.
- Analiza SEO din panou nu mai marchează imaginile și linkurile de pe propriul domeniu drept „trimiteri la siteul
  vechi” (cele 202 erori și scorul 80 veneau de aici). Doar căile Odoo (`/web/image`, `/web/content`) rămân erori.
- Verificare nouă în analiza de site: semnalează dacă adresa canonică diferă de adresa siteului.
- La instalare se golește cache-ul paginilor publice, ca noua adresă să apară imediat.

## [0.10.3] — 2026-12-08

Se poate instala direct peste 0.9.1 – 0.10.2 (semnat cu cheia `3579dcd25cf84891`).

**Recuperare medicală și kinetoterapie cu bilet de trimitere.**

- Clinica a confirmat că primește pacienți cu bilet de trimitere. „Recuperare medicală” primește secțiunea
  „Recuperare medicală cu bilet de trimitere”, iar la întrebările frecvente de pe „Recuperare medicală” și
  „Kinetoterapie” răspunsul devine „Da”, cu îndrumarea de a suna la 0365 403 001 pentru acte și locuri disponibile.
- Se actualizează doar secțiunile rămase exact cum au fost publicate în 0.10.2; ce a modificat clinica din editor
  rămâne neschimbat.

## [0.10.2] — 2026-12-08

Se poate instala direct peste 0.9.1 – 0.10.1 (semnat cu cheia `3579dcd25cf84891`).

**Conținut pentru pacienți pe „Recuperare medicală” și „Kinetoterapie”.**

- „Recuperare medicală”: secțiuni noi — pentru cine este recuperarea (după operații, fracturi, leziuni sportive,
  coloană, afecțiuni reumatologice și neurologice), cum decurge un program (programare, consult, plan, ședințe,
  reevaluare), orientări după proteză, ligament încrucișat, fracturi, AVC și hernie de disc, ce aduceți la prima
  programare, semnele pentru care mergeți de urgență la medic și 8 întrebări frecvente.
- „Kinetoterapie”: kinetoterapia în afecțiunile frecvente (coloană, genunchi și șold, umăr, recuperare neurologică)
  și 6 întrebări frecvente (preț, bilet de trimitere, copii, număr de ședințe, îmbrăcăminte, exerciții acasă).
- Întrebările frecvente apar în Google ca date structurate (FAQPage). Fără tarife, fără condiții CAS și fără nume de
  medici în textele noi; pentru bilet de trimitere și preț pacientul este îndrumat să sune la 0365 403 001.
- Textele existente nu se modifică; secțiunile noi se pot edita sau ascunde din editorul paginii. **De recitit de
  medicul de reabilitare medicală al clinicii înainte de promovare.**

## [0.10.1] — 2026-12-08

Se poate instala direct peste 0.9.1 – 0.10.0 (semnat cu cheia `3579dcd25cf84891`).

**Scor SEO 100 și geo-SEO pe paginile de servicii.**

- Titluri și descrieri pentru Google în limitele recomandate (30–65 / 70–160 de caractere) pe prima pagină, blog,
  reumatologie, neurologie, AlterG, Baia Stanger, CPMotion, dry needling, cabinetul Maurer, termeni. Se schimbă doar
  valorile care sunt încă în afara limitelor; ce a corectat deja clinica din panou rămâne.
- Pagina de confirmare după formularul de contact este exclusă din Google; contact, locații, tarife, ghidul de
  medicină internă și pagina de ofertă Emsella sunt marcate „informative”.
- „Recuperare medicală”: titlul principal (H1) devine „Recuperare medicală în Târgu Mureș”, iar pagina primește lista
  tuturor terapiilor de recuperare Sevalia, fiecare cu descrierea de pe pagina ei.
- Pe paginile de servicii (recuperare, kinetoterapie, fizioterapie, reabilitare, reumatologie, medicină internă,
  neurologie, pediatrie, psihiatrie, cabinetul Maurer, Band, Sâncraiu de Mureș, dry needling, servicii): secțiunea
  „… aproape de dumneavoastră” cu adresa, telefonul și comunele din județ pentru care locația este cea mai apropiată,
  cu link spre pagina fiecărei comune.
- În analiza SEO din panou toate paginile au 100. Rămân de completat de clinică: codul Google Search Console și linkul
  profilului Google Business (Marketing → Google și AI).

## [0.10.0] — 2026-12-07

Se poate instala direct peste 0.9.1 – 0.9.14 (semnat cu cheia `3579dcd25cf84891`).

**Sevalia Hub — rețeaua Sevalia din județul Mureș.** Paginile existente rămân neschimbate; se adaugă:

- `/zona-mures`: harta interactivă a județului Mureș cu toate comunele și pinii celor patru locații Sevalia;
  căutarea localității („În ce localitate locuiți?”) arată cea mai apropiată locație, distanțele și unde găsiți
  medicina de familie; butoane „Zona locațiilor Sevalia” / „Tot județul”.
- O pagină pentru fiecare dintre cele 102 municipii, orașe și comune (`/zona-mures/panet`, `/zona-mures/reghin` …):
  satele cu cod poștal, distanța până la fiecare locație, specialiștii cei mai apropiați, localitățile vecine.
  Toate au scor SEO 100 în analiza internă și sunt în `sitemap.xml`.
- `/specialitati`: toate specialitățile Sevalia și locațiile în care se fac.
- Prima pagină: secțiunile „Sevalia, aproape de dumneavoastră în tot județul Mureș” (harta) și „Sevalia pe Facebook”
  (postările paginii Sevalia Medica, încărcate doar după acordul vizitatorului pentru cookie-uri).
- Meniul „Locații” și subsolul: link spre harta județului.
- Administrare → Locații: latitudine, longitudine, specialitățile din locație, pagina și rezumatul locației.
  Administrare → Specialități: pagina specialității.
- Imagine de distribuire (Facebook, WhatsApp) pentru paginile noi.

## [0.9.14] — 2026-12-07

Se poate instala direct peste 0.9.1 – 0.9.13 (semnat cu cheia `3579dcd25cf84891`).

- Harta Sâncraiu de Mureș arată acum punctul exact al clădirii de pe str. Principală nr. 98, la giratoriu
  (46.5510076, 24.526374, după OpenStreetMap), nu satul Nazna — pe pagina locației, pe `/locatii` și în subsol.
  Dacă în Administrare → Locații → „Adresă pentru hartă” clinica a scris deja altceva, valoarea ei rămâne.

## [0.9.13] — 2026-12-07

Se poate instala direct peste 0.9.1 – 0.9.12 (semnat cu cheia `3579dcd25cf84891`).

- Harta Sâncraiu de Mureș: căutarea pe hartă folosește adresa completă (str. Principală 98, cod poștal 547525).
  Toate hărțile locațiilor de pe site (pagina locației, `/locatii`, subsolul) urmează acum câmpul „Adresă pentru
  hartă” din Administrare → Locații: dacă Google tot nu fixează punctul corect, se pot lipi acolo coordonatele exacte
  copiate din Google Maps (clic dreapta pe punct) și toate hărțile se actualizează imediat.
- Subsol: locațiile apar ca grilă ordonată de carduri (specialități, adresă, hartă mică) — 2 × 2 pe calculator, una
  sub alta pe telefon — inclusiv Sâncraiu de Mureș.
- Subsol: „POWERED BY VITIM”, cu legătură către www.vitim.ro.

## [0.9.12] — 2026-12-07

Se poate instala direct peste 0.9.1 – 0.9.11. **Semnat cu cheia nouă `3579dcd25cf84891`**: dacă siteul nu are încă
0.9.11, urcați întâi fișierul `3579dcd25cf84891.pub` în `sevalia/releases/<versiunea activă>/config/update-keys/`.

- Sâncraiu de Mureș — textele și programul confirmate de clinică:
  - titlul paginii „Medicină de familie & Consiliere Psihologică în Sâncraiu de Mureș”; „pe strada Principală nr. 98,
    la giratoriu”; „din Sâncraiu de Mureș și Nazna”; „aceeași grijă cu care v-am obișnuit la Sevalia”; textul nou
    al secțiunii Medicină de familie (cu cardiologie pediatrică în lista specialităților din Târgu Mureș);
  - secțiunea „Program de funcționare”: dr. Tovissi Gabriela — medic de familie (cabinet și teren) și psiholog
    Godan Ioana, pe zile; întrebarea frecventă despre program;
  - programul locației în Administrare → Locații și în datele pentru Google; cardul de pe `/locatii` trimite la
    programul detaliat.
- Pagina editată între timp din CMS nu se suprascrie; doar versiunea generată automat în 0.9.11 se actualizează.

## [0.9.11] — 2026-12-07

Se poate instala direct peste 0.9.1 – 0.9.10.

- **Locație nouă: Sevalia Sâncraiu de Mureș** (deschidere 8 decembrie 2026), str. Principală nr. 98, la giratoriu,
  tel. 0759 023 105 / 0365 403 001, giratoriu@sevalia.ro — medicină de familie și psihologie:
  - pagina dedicată `/medicina-de-familie-sancraiu-de-mures` (scor SEO 100: titlu, descriere, H1, text, hartă,
    întrebări frecvente);
  - locația în Administrare → Locații (și în datele structurate pentru Google), specialitățile „Medicină de familie”
    și „Psihologie”;
  - cardul de pe `/locatii` și coloana „Sâncraiu de Mureș — nou” în meniul „Locații”.
- **Anunț pe site** (fereastră „Am deschis în Sâncraiu de Mureș!”), o singură dată fiecărui vizitator, după alegerea
  privind cookie-urile, până la 28.02.2027. Se modifică sau se oprește din Site → Setări site → „Anunț pe site”;
  când e activ, fereastra moștenită de pe siteul vechi nu mai apare.
- Textele pentru Google Business: `docs/marketing/GOOGLE-BUSINESS-SANCRAIU.md`.

## [0.9.10] — 2026-11-21

Se poate instala direct peste 0.9.1 – 0.9.9.

- **Verificare e-mail** (Administrare → Verificare e-mail): arată dacă e-mailurile pleacă și, dacă nu, de ce
  (mod aplicație, lipsa serverului de e-mail), adresele care primesc solicitările, ultimele 30 de trimiteri cu
  rezultatul și eroarea exactă, și un buton „Trimite testul”. Serverul de e-mail (SMTP: server, port, criptare,
  utilizator, parolă, expeditor) se poate configura direct din panou, fără Terminal; parola se păstrează criptată.
- **Programările de pe site rămân solicitări**: confirmarea automată este oprită (toate se confirmă de recepție);
  pe pagina de programare butonul devine „Trimite solicitarea”.

## [0.9.9] — 2026-11-20

Se poate instala direct peste 0.9.1 – 0.9.8.

- **E-mail la fiecare solicitare de programare** de pe site (formularul de contact, programarea online, inclusiv
  cele confirmate automat și cele păstrate în „Mesaje din site”) către **office@vitim.ro**. Adresele se schimbă din
  Administrare → Reguli programări → „E-mail pentru solicitări” (mai multe, separate prin virgulă; gol = fără
  e-mail). E-mailul conține numele, telefonul, e-mailul, contactul preferat, specialitatea/medicul/serviciul ales și
  linkul spre panou; mesajul liber al pacientului (poate conține informații medicale) și data nașterii rămân doar
  în panou. Trimiterea folosește SMTP-ul configurat la instalare sau, dacă lipsește, programul de e-mail al
  serverului cPanel; o eroare de trimitere apare pe pagina Reguli programări.
- **Panoul pe etape** (Administrare → Funcții panou): implicit doar etapa 1 — echipa, serviciile, programările și
  solicitările. Celelalte (pacienți și comunicare; site și marketing; medical și recuperare; rapoarte și control)
  se activează când clinica e pregătită. O etapă oprită ascunde doar meniul și cardurile de pe ecranul principal;
  datele, drepturile și linkurile dintre pagini rămân.

## [0.9.8] — 2026-11-11

Se poate instala direct peste 0.9.1 – 0.9.7.

- **Corector SEO** (Marketing → Audit SEO → Corector SEO): pentru erorile și avertismentele din audit propune
  valorile noi — titluri în 30–65 de caractere, descrieri în 70–160 compuse din frazele existente pe pagină,
  excluderea din Google a paginii de confirmare după formular, marcarea paginilor informative (contact, locații,
  tarife) —, editabile înainte de aplicare. Un clic publică versiunile noi (cu istoric) și recalculează scorul.
  Ce cere conținut sau date ale clinicii (text pe paginile de servicii, Search Console, Google Business) apare ca
  listă de sarcini cu link direct. Pe siteul actual: scor 97 → 100, 3 erori → 0.
- Auditul nu mai penalizează titlul, descrierea și H1 ale paginilor excluse din Google (noindex).

## [0.9.7] — 2026-11-02

Se poate instala direct peste 0.9.1 – 0.9.6. Auditul complet al siteului, cerut de clinică.

- Locații: meniu nou „Locații” (Târgu Mureș – Unirii, Târgu Mureș – Maurer, Band) și pagina `/locatii` cu adrese,
  telefoane, specialități și program; locația Band (Strada Păcii 19, 547065 Band, +40 742 281 438) apare în
  Administrare → Locații, în datele structurate pentru Google și pe harta din subsol (adresa exactă).
- Linkuri rupte (verificat automat pe toate cele 63 de pagini): `/neurologie` (din meniu și din pagina principală,
  rupt și pe siteul vechi) are acum pagină proprie, construită din textele clinicii (cabinetul Maurer, dr. Orban
  Emese); `/dry-needling` (din pagina Servicii) are pagină proprie.
- Titluri H1: fiecare pagină are exact un H1 cu text (8 pagini aveau H1 gol, inclusiv hero-ul de pe Pediatrie și
  Psihiatrie, care apărea fără titlu); paginile de servicii au H1 descriptiv, cu localitatea („Electroterapie în
  Târgu Mureș”), afișat la fel ca înainte; corectat „ULTRASONONTERAPIE”.
- Titluri pentru Google consecvente, cu diacritice (ex. „Contact Us” → „Contact și programări – Sevalia Târgu Mureș”).
- Corecturi de text: „Electroterapia este o componentă a fizioterapiei care…”, „Băi galvanice”, „Duș subacval”,
  „Târgu Mureș”, „fortificarea”, „te va contacta”, „Data nașterii”, „La [Clinică]” → „La Sevalia” (Pediatrie),
  marcajele „[u1]” din Politica de confidențialitate și Termeni, imaginea goală din articolul despre vitamina D.
- Bulinele din grilele de servicii și afecțiuni au iconițe potrivite (fulger, magnet, cadă, inimă, stetoscop…), în
  locul aceleiași săgeți.
- Butoanele „Programează o consultație” nu mai deschid o filă nouă.
- Formularul de contact: textul acordului se poate atinge pentru bifare (verificat: validări, trimitere, solicitarea
  ajunge în CRM la „Solicitări”).
- Meniul pe laptopuri mici (992–1199 px) trece pe două rânduri în loc să iasă din ecran; meniul la trecerea
  mouse-ului urmărește mai bine coborârea spre subcategorii.
- „Powered by Vitim” la baza paginii.

## [0.9.6] — 2026-10-28

Se poate instala direct peste 0.9.1 – 0.9.5.

- Corectură importantă: siteul fără stiluri (doar text și linkuri) când era deschis când cu `sevalia.ro`, când cu
  `www.sevalia.ro`. Pagina păstrată în cache trimitea stilurile de pe celălalt domeniu, pe care browserul le
  blochează. Acum `sevalia.ro` trimite permanent (301) la `www.sevalia.ro` (adresa din configurare), iar cache-ul
  paginilor ține cont de domeniu.
- Meniul de pe desktop: subcategoriile rămân deschise cât timp mouse-ul coboară spre ele, chiar încet sau pe
  diagonală peste alt buton; meniul se schimbă doar când mouse-ul se oprește pe alt buton și se închide la scurt
  timp după ce mouse-ul pleacă.
- Subsol: copyright 2026 și a treia hartă, „Medicină de familie | Band, jud. Mureș” (cerute de clinică; versiune
  nouă a subsolului, vizibilă în istoricul paginii).
- Selectorul de limbă a fost eliminat complet (antet, meniul mobil, setarea din panou).

## [0.9.5] — 2026-10-28

Se poate instala direct peste 0.9.1 – 0.9.4.

- Meniul de pe desktop: listele extinse („Specialitate medicală”, „Servicii”, „Terapii premium”, „Ghid pacient”) se
  deschid pe toată lățimea, sub bara de meniu, și nu mai ies din ecran în dreapta (verificat la 992–1440 px).
- Meniul de pe telefon: după deschidere, elementele se pot atinge din nou (fundalul gri stătea peste meniu și primea
  toate atingerile); bara „Sună acum / Programare online” și butonul asistentului se ascund cât timp meniul e deschis.
- După o actualizare, paginile siteului păstrate în cache se generează din nou, cu stilurile versiunii noi (înainte
  rămâneau până la 12 ore cele vechi, așa că unele corecturi nu se vedeau imediat). Așa apar și corecturile din
  0.9.3 pentru telefon: de exemplu, fotografiile medicilor de pe „Echipa noastră” nu mai sunt întinse.

## [0.9.4] — 2026-10-28

Se poate instala direct peste 0.9.1, 0.9.2 sau 0.9.3 (conține toate corecturile din 0.9.2 și 0.9.3).

- Corectură importantă pentru actualizări pe cPanel: la pasul „Verificări de funcționare”, actualizatorul pornea un
  proces PHP separat; pe hostingurile LiteSpeed/PHP-FPM acela nu este PHP CLI și se putea bloca, iar siteul rămânea
  în mentenanță (eroare 503). Acum noul cod se verifică direct, în prima cerere servită de el (bază de date,
  migrări, stocare); procesul separat se folosește doar din linia de comandă, cu limită de timp.
- O eroare fatală în timpul unui pas (ex. timpul maxim de execuție al hostingului) nu mai lasă actualizarea „în curs”:
  pasul se marchează eșuat și se aplică regulile obișnuite (dacă baza de date nu a fost modificată, codul revine
  automat la versiunea anterioară și siteul iese din mentenanță).
- Actualizare blocată (fila închisă, proces oprit de hosting): după 5 minute fără progres pagina nu mai reîncearcă
  singură și oferă „Continuă” sau „Oprește actualizarea blocată”.
- Pentru instalările rămase blocate în 0.9.2: `repara-actualizare.php` (se încarcă în public_html, se deschide o dată
  cu cheia de recuperare, finalizează sau anulează actualizarea blocată și se șterge singur).

## [0.9.3] — 2026-10-28

Se poate instala direct peste 0.9.1 sau 0.9.2 (conține și corecturile din 0.9.2).

- Panou pe telefon: nicio pagină nu mai iese din lățimea ecranului (ecranul principal, lista de așteptare, programul
  de lucru, programările, planurile de recuperare, fișa pacientului, tabletele, profilul etc.): coloanele nu se mai
  lărgesc după conținut, tabelele se derulează în interiorul panoului, butoanele trec pe rândul următor. Verificat
  automat pe toate paginile panoului la 390, 768 și 1440 px.
- Site pe telefon și tabletă: titlurile cu cuvinte lungi („antigravitațională”, „salinoterapie”) și imaginile mari din
  grilele preluate de pe siteul vechi nu mai împing pagina în lateral (verificat pe toate cele 63 de pagini la 360,
  390, 768 și 1440 px). Pe desktop aspectul rămâne neschimbat.
- Cuvinte cheie: câmpurile din tabel au stilul panoului.
- Ghid nou: programul medicilor și programările, pas cu pas (`docs/manuale/GHID-PROGRAM-SI-PROGRAMARI.md`).

## [0.9.2] — 2026-10-28

- Corectură importantă pentru hostingurile cPanel: dacă `public_html/.htaccess` exista deja (cPanel îl creează pentru
  versiunea PHP), instalarea 0.9.1 îl păstra fără regulile SEVALIA și toate paginile, în afară de prima, dădeau 404.
  Acum fișierul se îmbină la instalare, la fiecare actualizare și printr-o verificare automată la 5 minute: regulile
  SEVALIA se scriu, blocurile cPanel (versiunea PHP, setări php.ini) și regulile proprii se păstrează, iar fișierul
  vechi se salvează alături.
- Pentru instalările 0.9.1 existente: `repara-htaccess.php` (se încarcă în public_html, se deschide o dată, se șterge
  singur).
- Fereastra de anunț a siteului apare abia după alegerea privind cookie-urile (nu se mai suprapun), iar în banner
  niciun buton nu mai pare preselectat.
- Instalatorul se oprește, fără să creeze fișiere, dacă arhiva a fost dezarhivată în public_html sau dacă lipsește
  directorul „sevalia”, și explică remedierea; instrucțiuni de instalare mai clare.

## [0.9.1] — 2026-10-27

- Tablete la recepție: consimțăminte semnate pe ecran cu cod de 6 cifre și recenzii 1–5 stele după servicii
  (serviciu, specialist, comentariu), statistici pe specialiști și servicii, cod QR opțional către recenzia Google.
- Marketing: audit SEO automat (în fiecare noapte și la cerere) cu scor, istoric și cuvinte cheie urmărite;
  verificare Google Search Console și Bing, profil Google Business în datele structurate, IndexNow, `/llms.txt`
  și controlul accesului asistenților AI din robots.txt.
- Programare online pe site (`/programare-online`) cu intervalele libere reale din calendar: serviciu, locație,
  specialist (opțional), zi și oră; intervalul se reverifică la trimitere, iar confirmarea automată urmează
  regulile din panou. Bară „Sună acum / Programare online” pe telefoane.
- Asistentul Sevalia pe site: răspunde la program, adrese, programare, specialități și la întrebările despre
  terapii din conținutul public al siteului, cu legătură la pagina-sursă; urgențele sunt trimise la 112; fără
  AI extern și fără păstrarea întrebărilor. Se poate opri din Setări site.
- Schițe anatomice animate în linie pe copertele paginilor de servicii (zona tratată evidențiată) și harta
  „Unde simțiți durere sau disconfort?” pe prima pagină, cu legături spre terapii; se pot opri din Setări site.
- Performanță pe mobil: imaginea principală corectă preîncărcată pe telefoane, fonturi de bază cerute devreme
  (fără reașezarea textului), banner de cookie afișat imediat, favicon de 6,5 KB în loc de 43 KB, pictograme
  pentru telefon; corecturi de accesibilitate fără schimbări vizibile.
- După actualizare, permisiunile modulelor noi (Marketing, Tablete, Recenzii) se creează automat din cron și se
  acordă rolurilor implicite, fără a reface acordările retrase manual.
- Cheie nouă de semnare a actualizărilor: `config/update-keys/e9582d2db2648293.pub` (prima instalare se face cu 0.9.1).
- Paginile fără descriere SEO primesc automat începutul textului lor ca descriere; imaginea principală devine
  imaginea de distribuire.

## [0.9.0] — 2026-10-26

Prima versiune instalabilă pe hosting (pre-lansare; de verificat pe staging înainte de producție).

- Instalare din browser pe cPanel fără Terminal (`install.php`), cu cod de instalare, verificarea serverului,
  configurarea bazei de date și a administratorului, import reluabil al conținutului.
- Siteul public reconstruit fidel din arhiva completă a siteului vechi (pagini, texte, servicii, articole, fotografii),
  CMS cu editor pe blocuri controlate, versiuni, bibliotecă media, meniuri, redirecturi, SEO, consimțământ cookie propriu.
- Pacienți, programări (calendar, resurse fără conflicte, serii, listă de așteptare, solicitări de pe site),
  servicii efectuate.
- Dosar medical (fișe configurabile, finalizare și rectificare trasabilă, documente criptate, consimțăminte)
  și recuperare medicală (planuri, serii de ședințe, efectuare explicită, pachete).
- Notificări (e-mail, SMS, WhatsApp) cu șabloane, jurnal de livrări și fără duplicate.
- Cheia de semnare de producție pentru actualizări (înlocuită în 0.9.1, înainte de prima instalare).

## [0.1.0] — 2026-10-25

Prima versiune de lucru (nevalidată în producție).

- Fundația aplicației: autentificare cu MFA obligatoriu, roluri și permisiuni, jurnal de audit, antete de securitate.
- Date de referință ale clinicii: locații, specialități, personal, săli, aparatură, catalog de servicii.
- Actualizări prin pachete ZIP semnate Ed25519, cu verificări preliminare, backup verificat înainte de instalare,
  pași reluabili, revenire automată a codului și opțiuni explicite de recuperare a bazei de date.
- Backup criptat al bazei de date și al documentelor, verificare reală și restaurare într-o bază aleasă.
- Front controller pentru cPanel fără legături simbolice și `recovery.php` independent de aplicație.

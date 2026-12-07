# Sevalia Hub — rețeaua din județul Mureș

Cerut de clinică la 2026-12-07: Sevalia nu mai promovează doar reumatologia și recuperarea, ci rețeaua de patru
locații (Târgu Mureș – Unirii, Târgu Mureș – Maurer, Band, Sâncraiu de Mureș) și toate specialitățile, pentru
pacienții din tot județul Mureș. Paginile existente rămân neschimbate; se adaugă:

| Adresa | Ce conține |
|---|---|
| `/zona-mures` | harta interactivă a județului, căutarea localității, locațiile, lista celor 102 unități administrative |
| `/zona-mures/{unitate}` | câte o pagină pentru fiecare municipiu, oraș și comună: satele (cu cod poștal și denumirea maghiară), distanța în linie dreaptă până la fiecare locație, unde se fac medicina de familie și fiecare specialitate, localitățile vecine |
| `/specialitati` | specialitățile și locațiile în care se fac (textul vine din descrierea SEO a paginii fiecărei specialități) |
| `/zona-mures/cauta?localitate=…` | căutarea fără JavaScript: „Berghia” → `/zona-mures/panet#berghia` |
| prima pagină | două secțiuni noi: harta județului și postările de pe Facebook |

## De ce o pagină pe comună, nu pe fiecare sat

Google tratează paginile aproape identice făcute doar pentru nume de localități („doorway pages”) ca spam. De aceea:
o pagină pe unitate administrativă (102), fiecare cu date proprii (satele, codurile poștale, distanțele, locația cea
mai apropiată pentru fiecare specialitate, vecinii). Satele apar în tabelul comunei lor, deci o căutare
„medic de familie Berghia” găsește pagina comunei Pănet, la rândul satului Berghia.

Toate paginile hub trec analiza SEO internă fără observații (titlu 30–65 caractere, descriere 70–160, un singur H1,
canonical, JSON-LD valid, peste 250 de cuvinte, fără linkuri rupte) — verificat automat în `tests/Feature/Site/HubTest.php`.

## Date

- `resources/data/hub/mures.json` — generat cu `tools/hub/build_mures.py` din OpenStreetMap (© contributorii
  OpenStreetMap, licență ODbL; atribuirea apare sub hartă): conturul județului, cele 102 unități cu conturul lor,
  476 de localități cu cod SIRUTA, cod poștal, populație, coordonate. Regenerare: descărcați cele trei fișiere din
  Overpass (interogările sunt în antetul scriptului) și rulați `python3 -I tools/hub/build_mures.py <dir> resources/data/hub/mures.json`.
- Locațiile (Administrare → Locații): **latitudine/longitudine**, **specialitățile din locație**, **pagina locației**,
  **rezumatul**. Valorile inițiale (`HubSetup`) vin din pagina /locatii și paginile locațiilor:
  - Unirii: reumatologie, reabilitare medicală, medicină internă (+ recuperare și fizioterapie);
  - Maurer: pediatrie, cardiologie pediatrică, neurologie, psihiatrie;
  - Band: medicină de familie, centru de permanență;
  - Sâncraiu de Mureș: medicină de familie, psihologie.
- Coordonate: Sâncraiu — clădirea de la nr. 98 (OSM); Unirii — str. Constandin Hagi Stoian; Maurer — str. Ion
  Heliade Rădulescu (**aproximativ: numărul exact B26 / 86 e încă de confirmat**); Band — centrul localității
  (**strada Păcii nr. 19 nu are numere în OSM; de corectat din panou cu punctul din Google Maps**).
- Distanțele sunt **în linie dreaptă** și sunt afișate așa; nu sunt distanțe rutiere.

## Secțiuni în CMS

Orice pagină poate primi harta sau Facebook cu un bloc HTML gol: `<div data-sv-widget="harta-mures"></div>` sau
`<div data-sv-widget="facebook"></div>` (înlocuite la afișare de `Site\Services\Hub\Widgets`).

## Facebook

Pagina: `https://www.facebook.com/SevaliaMedica/` (din Site → Setări → rețele sociale). Postările se afișează cu
pluginul oficial de pagină Facebook, într-un cadru care **se încarcă doar după consimțământul pentru marketing sau
după clic pe „Afișează postările”** (Facebook poate folosi cookie-uri). Până atunci siteul nu contactează Facebook.

Varianta următoare, recomandată: preluarea postărilor pe server (cron), prin API-ul Meta, și afișarea lor în designul
siteului, fără cadru Facebook și fără cookie-uri. Cere o aplicație Meta și un cod de acces al paginii, generate de
clinică (nu se pot obține din server).

## Ce rămâne în afara siteului (cel mai mare efect pentru căutările locale)

- profil Google Business pentru fiecare locație (categorii, program, poze, postări, recenzii cerute constant);
- același nume, adresă și telefon peste tot (site, Google, Facebook, directoare);
- înscrierea în directoarele medicale și locale;
- Google Search Console: trimiterea `sitemap.xml` și urmărirea căutărilor pentru paginile `/zona-mures/…`.

# Observații de conținut — pentru revizuirea clinicii

Textele au fost importate **exact** cum apar pe site. Lista de mai jos semnalează formulări care ar merita
revizuite. La 2026-11-02 clinica a cerut corectarea lor: greșelile din secțiunea „Greșeli de exprimare / ortografie”
sunt corectate în 0.9.7 (`App\Modules\Cms\Services\SiteFixes`), cu excepția celor marcate „deschis”. Lista se completează pe măsură ce
paginile sunt verificate în CMS.

## Greșeli de exprimare / ortografie

| Pagina | Text actual | Observație |
|--------|-------------|-----------|
| `/echipa-noastra`, `/` | „Electroterapie este o componentă a fizioterapie ce…” | acord: „a fizioterapiei, care…” |
| `/echipa-noastra` | „…acționând prin fortifierea musculaturii planșeului pelvin” | „fortificarea” |
| `/contactus` | „unul dintre colegii noștri te vor contacta” | acord: „te va contacta” |
| `/contactus` | etichete „Data nasterii”, „Custom Text” | diacritice lipsă; „Custom Text” e o etichetă implicită Odoo |
| mai multe | „Programează o consultație​” | conține caractere invizibile (U+200B) moștenite din editorul Odoo |
| titluri | „Tîrgu Mureș”, „Târgu Mureș”, „Targu Mures” | grafie inconsecventă |
| titluri | „Bai galvanice”, „Dus subacval”, „Baia Stanger – … profunda” | diacritice lipsă în `<title>` |
| subsol | „© Copyright Sevalia Medica 2023” | an neactualizat |

## Afirmații care merită verificate (medical / comercial)

| Pagina | Afirmație | De ce |
|--------|-----------|-------|
| `/bai-galvanice` (titlu) | „Efecte dovedite în afecțiunile reumatologice și neurologice” | afirmație de eficacitate; recomandăm sursă sau reformulare |
| `/` | „Servicii decontate integral prin OMNIASIG, Allianz, CNAS” | depinde de contractele în vigoare și de serviciu; de confirmat |
| `/echipa-noastra`, `/contactus` | „Peste 1.000 de pacienți și-au îmbunătățit sănătatea” | afirmație cantitativă; de confirmat |
| `/` (hero) | „CARDIOLOGIE PEDIATRICĂ \| PEDIATRIE \| NEUROLOGIE \| PSIHIATRIE” | „Neurologie” are link 404 în meniu |
| `/contactus` | lista de medici din formular nu îl include pe dr. Crauciuc Andrei, prezent pe pagina echipei | de sincronizat |
| `/contactus` vs `/contactus-thank-you` | programul de vineri: „07:00 - 19:00” pe pagina de contact, „07:00 - 17:00” în caseta paginii de confirmare | contradicție; aplicația folosește programul de pe `/contactus` (07–19) pentru date structurate, llms.txt și programarea online — de confirmat de clinică (Clinică → Locații) |

## Accesibilitate (din designul original, nemodificat)

- Contrast insuficient pentru unele texte mici colorate `rgb(0, 159, 174)` și pentru linkurile din cuprinsul paginilor
  de servicii; titluri care sar niveluri (H1 → H4); linkuri marcate doar prin culoare. Detalii și măsurători în
  `docs/audit/PERFORMANTA-LIGHTHOUSE.md`.

## Probleme tehnice vizibile pentru vizitatori

- Articolul „Deficitul de vitamina D” conține o imagine goală (`<img>` fără sursă) după paragraful „Ce spun studiile?”.

- Hărțile din subsol afișează „O adresă trebuie specificată pentru a putea fi încorporată o hartă”.
- Link telefonic invalid către 0365 403 001.
- Meniul „Neurologie” și linkul `/dry-needling` duc la „Page Not Found”.

## Modificări cerute explicit de clinică (față de siteul original)

- 2026-10-28: anul din copyright, „© Copyright Sevalia Medica 2023” → „2026” (subsol).
- 2026-10-28: a treia hartă în subsol, „MEDICINĂ DE FAMILIE | BAND, JUD. MUREȘ”, după hărțile celor două locații din
  Târgu Mureș; adresa exactă din Band nu există în arhivă (vezi `docs/INTREBARI.md`, secțiunea G), harta indică
  localitatea.
- 2026-10-28: selectorul de limbă (română / English) a fost eliminat complet din antet și din meniul mobil.
- 2026-11-02 (0.9.7, audit): H1 pe toate paginile, titluri pentru Google, corecturile de mai sus, „La [Clinică]” →
  „La Sevalia” (Pediatrie), marcaje „[u1]” eliminate (Politica de confidențialitate, Termeni), pagini noi
  `/neurologie`, `/dry-needling`, `/locatii`, meniul „Locații”, iconițe în buline, „Powered by Vitim”.
- 2026-12-08 (0.10.1, SEO 100): H1 „Recuperare Medicală SEVALIA” → „Recuperare medicală în Târgu Mureș”
  (`/recuperare-medicala-mures`); titluri și descrieri pentru Google scurtate la limitele recomandate din textele
  existente (lista în `App\Modules\Cms\Services\SeoLaunch`); secțiuni noi, generate din date, pe paginile de
  servicii (localitățile din zonă, terapiile de recuperare). Textele paginilor nu s-au modificat.
- 2026-12-08 (0.10.2): secțiuni noi pentru pacienți pe `/recuperare-medicala-mures` și `/kinetoterapie`
  (`App\Modules\Cms\Services\RecoveryContent`), adăugate ca blocuri separate; textele originale (inclusiv lista de
  cuvinte-cheie fără diacritice de pe „Recuperare medicală”) nu s-au modificat.
- 2026-12-08 (0.10.3): după confirmarea clinicii, secțiunile noi spun că se primesc pacienți cu bilet de
  trimitere (fără condiții CAS detaliate).
- 2026-12-09 (0.10.6): „dr. Tovissi Gabriela” → „dr. Tovissi Gabriella”, la cererea clinicii (grafia corectă a numelui).
- Deschis: afirmațiile din secțiunea „Afirmații care merită verificate” (decontări, „peste 1.000 de pacienți”,
  „efecte dovedite”) și programul de vineri din pagina de confirmare — rămân neschimbate până la confirmarea clinicii.


<?php

namespace App\Modules\Cms\Services;

use App\Modules\Cms\Models\Page;
use App\Modules\Site\Services\PageCache;

/**
 * Conținut pentru căutările „recuperare medicală Târgu Mureș” și „kinetoterapie Târgu Mureș” (cerut de clinică la
 * 2026-12-08): informații medicale generale pentru pacienți — pentru cine este recuperarea, cum decurge, orientări
 * după operații, ce aduceți la prima programare, semnele care cer consult de urgență și întrebări frecvente
 * (marcate automat ca FAQPage în datele structurate).
 *
 * Reguli: informații generale, aliniate la practica uzuală de reabilitare și la textele existente ale clinicii; fără
 * tarife, fără condiții CAS (clinica a confirmat doar că primește pacienți cu bilet de trimitere), fără nume de
 * medici, fără promisiuni de rezultat; planul de recuperare îl stabilește medicul după evaluare (scris explicit pe
 * pagină). De validat de medicul de reabilitare medicală al clinicii (docs/STATUS.md). Se adaugă doar blocuri noi;
 * textele originale ale paginilor nu se modifică.
 *
 * Idempotent (după uid); un bloc propriu rămas exact ca într-o versiune anterioară (PREVIOUS) se actualizează, unul
 * editat din panou nu. O pagină cu ciornă nepublicată nu se atinge. Clasa se încarcă din versiunea care se instalează
 * (migrarea rulează cu codul vechi).
 */
final class RecoveryContent
{
    public const NOTE = 'Conținut pentru recuperare medicală și kinetoterapie (informații pentru pacienți)';

    private const PHONE = '0365 403 001';

    private const TEL = '+40365403001';

    /**
     * Amprentele (md5) versiunilor publicate anterior ale blocurilor care s-au schimbat. Un bloc identic cu o versiune
     * veche se actualizează; unul modificat din panou rămâne cum l-a lăsat clinica.
     *
     * 0.10.2 → 0.10.3: clinica a confirmat (2026-12-08) că primește pacienți cu bilet de trimitere.
     */
    private const PREVIOUS = [
        'sv-rec-intro' => ['0387eb57f8e2beed49fe0543acaff2db'],
        'sv-rec-faq' => ['a01eef777d1c0a704f529af7e5e99f25'],
        'sv-kt-faq' => ['2ce07e0ca3648a38b3e2ab2ad66b72e8'],
    ];

    /** @return array{pages: list<string>, skipped: list<string>} */
    public static function run(PageService $pages): array
    {
        $changed = [];
        $skipped = [];
        foreach (self::blocks() as $path => $new) {
            $page = Page::where('path', $path)->whereNotNull('published_version_id')->with('publishedVersion')->first();
            if (! $page) {
                continue;
            }
            if ($page->current_version_id !== $page->published_version_id) {
                $skipped[] = $path;

                continue;
            }
            $version = $page->publishedVersion;
            $blocks = $version->blocks;
            $byUid = array_column($new, null, 'uid');
            $updated = false;
            foreach ($blocks as $i => $b) {
                $uid = (string) ($b['uid'] ?? '');
                $html = (string) ($b['html'] ?? '');
                if (isset($byUid[$uid]) && $html !== $byUid[$uid]['html'] && in_array(md5($html), self::PREVIOUS[$uid] ?? [], true)) {
                    $blocks[$i]['html'] = $byUid[$uid]['html'];
                    $updated = true;
                }
            }
            $uids = array_column($blocks, 'uid');
            $add = array_values(array_filter($new, fn ($b) => ! in_array($b['uid'], $uids, true)));
            if ($add === [] && ! $updated) {
                continue;
            }
            // Înaintea secțiunilor automate (terapii, localități) și a banderolei de final, dacă există.
            $at = count($blocks);
            foreach ($blocks as $i => $b) {
                if (str_starts_with((string) ($b['uid'] ?? ''), 'sv-geo-') || str_contains((string) ($b['label'] ?? ''), 'CALL TO ACTION')) {
                    $at = $i;
                    break;
                }
            }
            array_splice($blocks, $at, 0, $add);
            $seo = (array) $version->seo;
            $seo['service_name'] ??= $path === '/kinetoterapie' ? 'Kinetoterapie' : 'Recuperare medicală';
            $saved = $pages->saveVersion($page, $blocks, $seo, (array) $version->settings, null, null, self::NOTE);
            $pages->publish($page->fresh(), $saved, null);
            $changed[] = $path;
        }
        PageCache::flush();

        return ['pages' => $changed, 'skipped' => $skipped];
    }

    /** @return array<string, list<array<string, mixed>>> */
    public static function blocks(): array
    {
        return [
            '/recuperare-medicala-mures' => [
                self::block('sv-rec-intro', 'Recuperare medicală: pentru cine', self::recoveryIntro()),
                self::block('sv-rec-pasi', 'Cum decurge recuperarea', self::recoverySteps()),
                self::block('sv-rec-operatii', 'Recuperarea după operații și accidente', self::recoveryAfter()),
                self::block('sv-rec-practic', 'Prima programare și semne de alarmă', self::recoveryPractical()),
                self::block('sv-rec-faq', 'Întrebări frecvente: recuperare medicală', self::faq('recFaq', 'Întrebări frecvente despre recuperarea medicală', self::recoveryFaq())),
            ],
            '/kinetoterapie' => [
                self::block('sv-kt-afectiuni', 'Kinetoterapia în afecțiunile frecvente', self::kinetoConditions()),
                self::block('sv-kt-faq', 'Întrebări frecvente: programare', self::faq('ktFaq', 'Programare, preț, bilet de trimitere: ce întreabă pacienții', self::kinetoFaq())),
            ],
        ];
    }

    private static function block(string $uid, string $label, string $html): array
    {
        return ['uid' => $uid, 'type' => 'html', 'label' => $label, 'hidden' => false, 'html' => $html];
    }

    private static function section(string $inner, bool $alt = false): string
    {
        return '<section class="sv-ghid pt48 pb48 o_colored_level'.($alt ? ' sv-ghid--alt' : '').'"><div class="container">'.$inner.'</div></section>';
    }

    private static function call(): string
    {
        return '<a href="tel:'.self::TEL.'">'.self::PHONE.'</a>';
    }

    private static function recoveryIntro(): string
    {
        return self::section(
            '<h2>Centru de recuperare medicală în Târgu Mureș</h2>'
            .'<p>Recuperarea medicală (reabilitarea) ajută corpul să-și recapete mișcarea, forța și independența după o boală, o operație sau un accident. '
            .'La Sevalia, în cartierul Unirii din Târgu Mureș, programul de recuperare îl stabilește medicul de reabilitare medicală după evaluare, '
            .'iar ședințele se desfășoară cu fiziokinetoterapeuți, folosind <a href="/kinetoterapie">kinetoterapie</a>, <a href="/fizioterapie-targu-mures">fizioterapie</a> și aparatură de recuperare.</p>'
            .'<h3>Pentru cine este recuperarea medicală</h3>'
            .'<ul>'
            .'<li><b>După operații ortopedice</b>: proteză de genunchi sau de șold, reconstrucția ligamentului încrucișat, operații de menisc, de umăr sau de coloană.</li>'
            .'<li><b>După fracturi, entorse și luxații</b>: refacerea mobilității articulației și a forței musculare după imobilizare.</li>'
            .'<li><b>Leziuni sportive</b>: întinderi și rupturi musculare, tendinite, leziuni de ligament, cu revenire treptată la efort.</li>'
            .'<li><b>Afecțiuni ale coloanei</b>: dureri lombare sau cervicale, hernie de disc, sciatică, posturi deficitare, scolioză.</li>'
            .'<li><b>Afecțiuni reumatologice</b>: artroză (gonartroză, coxartroză), spondilită anchilozantă, poliartrită reumatoidă, în perioadele în care boala permite.</li>'
            .'<li><b>Afecțiuni neurologice</b>: recuperarea după accident vascular cerebral (AVC), neuropatii, boala Parkinson, scleroză multiplă.</li>'
            .'</ul>'
            .'<h3>Recuperare medicală cu bilet de trimitere</h3>'
            .'<p>La Sevalia puteți face recuperare medicală și kinetoterapie și cu bilet de trimitere. Înainte de programare, sunați la '.self::call().': '
            .'vă spunem ce acte trebuie să aduceți și când este disponibil un loc.</p>'
            .'<p>Nu știți dacă afecțiunea dumneavoastră are nevoie de recuperare? Sunați la '.self::call().': vă spunem ce consult este potrivit pentru început.</p>'
        );
    }

    private static function recoverySteps(): string
    {
        return self::section(
            '<h2>Cum decurge un program de recuperare</h2>'
            .'<ol class="sv-steps">'
            .'<li><b>Programarea.</b> Ne sunați la '.self::call().' sau ne <a href="/contactus">scrieți</a>. Vă spunem ce documente să aduceți.</li>'
            .'<li><b>Consultul de reabilitare medicală.</b> Medicul vă ascultă, vă examinează (mobilitate, forță, durere, mers, echilibru) și citește documentele medicale. '
            .'Stabilește diagnosticul funcțional și obiectivele: de exemplu, mers fără cârje, urcatul scărilor sau revenirea la sport.</li>'
            .'<li><b>Planul de recuperare.</b> Medicul alege procedurile potrivite (kinetoterapie, electroterapie, ultrasunete, laser, magnetoterapie, hidroterapie și altele), numărul de ședințe și frecvența lor.</li>'
            .'<li><b>Ședințele.</b> Exercițiile se fac sub supravegherea fiziokinetoterapeutului, care le adaptează pe măsură ce progresați: amplitudine, număr de repetări, încărcare, echilibru.</li>'
            .'<li><b>Reevaluarea și exercițiile de acasă.</b> La finalul seriei se măsoară progresul și primiți un program de exerciții pentru acasă, ca rezultatele să se mențină.</li>'
            .'</ol>'
            .'<p>Recuperarea este activă: rezultatul depinde și de exercițiile făcute între ședințe și acasă.</p>',
            true
        );
    }

    private static function recoveryAfter(): string
    {
        return self::section(
            '<h2>Recuperarea după operații, accidente și AVC</h2>'
            .'<p>Momentul de început și ritmul recuperării le stabilesc chirurgul și medicul de reabilitare, în funcție de intervenție și de evoluția fiecărui pacient. Orientativ:</p>'
            .'<h3>Recuperare după proteză de genunchi sau de șold</h3>'
            .'<p>Mobilizarea începe, de regulă, încă din spital, în primele zile după operație. După externare, recuperarea continuă în ambulatoriu, de obicei câteva săptămâni, '
            .'cu exerciții pentru mobilitatea articulației, forța coapsei, mers și echilibru. Respectați restricțiile de mișcare indicate de chirurg.</p>'
            .'<h3>Recuperare după reconstrucția ligamentului încrucișat</h3>'
            .'<p>Programul are etape: controlul durerii și al umflăturii, refacerea extensiei și a flexiei genunchiului, apoi forță, stabilitate și, la final, exerciții specifice sportului. '
            .'Revenirea la sporturile cu pivotare se face, de regulă, după cel puțin 9 luni și după teste funcționale, nu doar după calendar.</p>'
            .'<h3>Recuperare după fracturi</h3>'
            .'<p>Încărcarea membrului se face doar cu acordul medicului ortoped, în funcție de consolidarea osului. Până atunci se lucrează pentru articulațiile din jur și pentru forța musculară.</p>'
            .'<h3>Recuperare după AVC</h3>'
            .'<p>Recuperarea începe cât mai devreme după stabilizarea pacientului. Cele mai mari progrese apar, de obicei, în primele luni, dar mersul, echilibrul și folosirea mâinii pot continua să se îmbunătățească și mai târziu, cu exerciții regulate.</p>'
            .'<h3>Dureri de spate și hernie de disc</h3>'
            .'<p>În majoritatea cazurilor, primul pas este tratamentul conservator: exerciții de stabilizare și mobilitate, corectarea posturii, proceduri pentru durere. Repausul prelungit la pat nu ajută. '
            .'Pentru cazurile potrivite, medicul poate recomanda și <a href="/decompresie-vertebrala-robotizata">decompresie vertebrală</a>.</p>'
        );
    }

    private static function recoveryPractical(): string
    {
        return self::section(
            '<div class="row">'
            .'<div class="col-lg-6"><h2>Ce aduceți la prima programare</h2><ul>'
            .'<li>Actul de identitate și, dacă aveți, biletul de trimitere.</li>'
            .'<li>Documentele medicale: scrisori medicale, biletul de externare, protocolul operator.</li>'
            .'<li>Rezultatele investigațiilor: radiografii, RMN, CT (raportul și, dacă îl aveți, CD-ul).</li>'
            .'<li>Lista medicamentelor pe care le luați.</li>'
            .'<li>Îmbrăcăminte comodă și încălțăminte sport pentru exerciții.</li>'
            .'</ul></div>'
            .'<div class="col-lg-6"><h2>Când mergeți de urgență la medic</h2>'
            .'<p>Recuperarea nu înlocuiește tratamentul de urgență. Sunați la 112 sau mergeți la urgențe dacă apar:</p><ul>'
            .'<li>semne de AVC: gură strâmbă, slăbiciune bruscă a unui braț sau a unui picior, vorbire greoaie;</li>'
            .'<li>durere de spate cu amorțeală în zona dintre coapse sau cu probleme la urinare sau la scaun;</li>'
            .'<li>slăbiciune bruscă și progresivă a unui picior;</li>'
            .'<li>după operație: febră, plaga roșie, caldă sau cu secreții, gamba umflată și dureroasă, durere în piept sau lipsă de aer.</li>'
            .'</ul></div>'
            .'</div>',
            true
        );
    }

    /** @return list<array{0: string, 1: string}> */
    private static function recoveryFaq(): array
    {
        return [
            ['Cât durează un program de recuperare medicală?', 'Depinde de afecțiune și de obiective. Medicul stabilește la evaluare numărul de ședințe; frecvent se lucrează în serii de câteva săptămâni, cu 2–5 ședințe pe săptămână, urmate de reevaluare.'],
            ['Am nevoie de consult înainte de ședințele de recuperare?', 'Da. Programul începe cu evaluarea medicului de reabilitare medicală, care stabilește diagnosticul funcțional, procedurile potrivite și eventualele contraindicații.'],
            ['Pot face recuperare medicală cu bilet de trimitere?', 'Da, la Sevalia primim pacienți pentru recuperare medicală și cu bilet de trimitere. Sunați înainte la '.self::PHONE.': vă spunem ce acte sunt necesare și când este disponibil un loc.'],
            ['Este dureroasă recuperarea?', 'Exercițiile pot produce un disconfort ușor, mai ales la început, dar nu ar trebui să provoace durere puternică. Spuneți-i terapeutului ce simțiți: intensitatea se adaptează.'],
            ['Care este diferența dintre recuperare medicală, kinetoterapie și fizioterapie?', 'Recuperarea medicală este programul complet, coordonat de medic. Kinetoterapia înseamnă exercițiile terapeutice, iar fizioterapia, procedurile cu agenți fizici (curenți, ultrasunete, laser, câmp magnetic, apă). De obicei se combină.'],
            ['Când pot începe recuperarea după operație?', 'Depinde de intervenție: după unele operații mobilizarea începe din primele zile, după altele se așteaptă indicația chirurgului. Aduceți biletul de externare la consult, ca medicul să respecte restricțiile recomandate.'],
            ['Faceți recuperare și pentru copii?', 'Da, kinetoterapia se face și pentru copii, cu programe adaptate vârstei. Detalii pe pagina <a href="/kinetoterapie">Kinetoterapie</a>.'],
            ['Unde se face recuperarea medicală Sevalia?', 'În Târgu Mureș, cartierul Unirii, str. Constandin Hagi Stoian nr. 3C. Programări la '.self::PHONE.'. Vedeți și <a href="/cum-ajung-la-clinica-sevalia">cum ajungeți la clinică</a>.'],
        ];
    }

    private static function kinetoConditions(): string
    {
        return self::section(
            '<h2>Kinetoterapie în Târgu Mureș pentru afecțiunile cele mai frecvente</h2>'
            .'<div class="row">'
            .'<div class="col-lg-6"><h3>Coloana vertebrală</h3><p>Dureri lombare și cervicale, hernie de disc, sciatică, scolioză și posturi deficitare: exerciții de stabilizare a trunchiului, mobilitate, corectarea posturii și învățarea mișcărilor sigure pentru viața de zi cu zi.</p></div>'
            .'<div class="col-lg-6"><h3>Genunchi și șold</h3><p>Gonartroză și coxartroză, recuperare după proteză sau după operații de menisc și ligament încrucișat: mobilitate, forța coapsei și a fesierilor, mers, echilibru.</p></div>'
            .'<div class="col-lg-6"><h3>Umăr</h3><p>Umăr dureros, tendinită, umăr „înghețat”, recuperare după luxații sau operații: refacerea treptată a amplitudinii mișcării și a forței.</p></div>'
            .'<div class="col-lg-6"><h3>Recuperare neurologică</h3><p>După AVC, în neuropatii sau în boala Parkinson: mers, echilibru, coordonare, folosirea mâinii și prevenirea căderilor.</p></div>'
            .'</div>'
            .'<p>La nevoie, kinetoterapia se combină cu <a href="/electroterapie">electroterapie</a>, <a href="/masaj">masaj terapeutic</a> sau <a href="/kinesio-taping">kinesio taping</a>, după recomandarea medicului.</p>'
        );
    }

    /** @return list<array{0: string, 1: string}> */
    private static function kinetoFaq(): array
    {
        return [
            ['Cât costă o ședință de kinetoterapie în Târgu Mureș?', 'Tariful depinde de procedurile din planul dumneavoastră și de durata ședinței. Tarifele actuale vi le spunem la '.self::PHONE.' sau la recepție.'],
            ['Pot face kinetoterapie cu bilet de trimitere?', 'Da, la Sevalia puteți face kinetoterapie și cu bilet de trimitere. Sunați înainte la '.self::PHONE.': vă spunem ce acte sunt necesare și când este disponibil un loc.'],
            ['Faceți kinetoterapie pentru copii?', 'Da, kinetoterapia pediatrică are programe adaptate vârstei: postură, scolioză, picior plat, dezvoltare motorie, echilibru și coordonare. Pentru vârsta copilului și programul potrivit, sunați la '.self::PHONE.'.'],
            ['Câte ședințe de kinetoterapie sunt necesare?', 'Numărul se stabilește la evaluare, în funcție de afecțiune și de obiective. Progresul se urmărește pe parcurs și se reevaluează la finalul seriei.'],
            ['Ce îmbrăcăminte port la kinetoterapie?', 'Haine comode, care permit mișcarea, și încălțăminte sport. Pentru genunchi sau șold sunt utili pantalonii scurți.'],
            ['Pot face exercițiile și acasă?', 'Da, și este important. La finalul programului primiți exerciții pentru acasă, pe care le faceți așa cum v-a arătat terapeutul.'],
        ];
    }

    /** @param list<array{0: string, 1: string}> $items */
    private static function faq(string $id, string $title, array $items): string
    {
        $html = '<h2>'.e($title).'</h2><div id="'.$id.'" class="accordion" role="tablist">';
        foreach ($items as $i => [$q, $a]) {
            $tab = $id.'Tab'.($i + 1);
            $html .= '<div class="card bg-white">'
                .'<a href="#" role="tab" data-bs-toggle="collapse" aria-expanded="false" class="card-header collapsed" data-bs-target="#'.$tab.'" aria-controls="'.$tab.'">'.e($q).'</a>'
                .'<div data-bs-parent="#'.$id.'" role="tabpanel" id="'.$tab.'" class="collapse"><div class="card-body"><p>'.$a.'</p></div></div>'
                .'</div>';
        }

        return '<section class="sv-ghid s_faq_collapse pt48 pb48 o_colored_level"><div class="container">'.$html.'</div></div></section>';
    }
}

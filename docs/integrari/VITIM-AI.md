# Legătura cu panoul VITIM AI

Conectorul `app/Support/Vitim.php` (versiunea din `Vitim::VERSION`) leagă platforma de panoul VITIM AI (ai.vitim.ro).
Fără `VITIM_CONNECTION_CODE` în `.env`, nu face nimic.

## Ce pleacă de pe site spre panou

O dată pe oră (`vitim-semnal`, din cron): adresa site-ului, versiunea platformei, versiunea PHP și Laravel, spațiul
liber pe disc și dacă site-ul rulează pe HTTPS. **Nu pleacă** cereri, programări, formulare, date ale pacienților sau
ale personalului. Asistentul de chat al panoului nu este încărcat pe site (clinica are asistentul ei).

## Ce poate cere panoul site-ului

Doar remedieri SEO, dintr-o listă fixă: titlu, descriere, adresă canonică, Open Graph, limba paginii, viewport, text
alternativ la imagini și datele structurate ale firmei pe prima pagină. Se completează numai ce lipsește; ce scrie
deja platforma nu se înlocuiește. `/llms.txt` rămâne cel al modulului Marketing.

- Comenzile vin la `POST /vitim/command`, semnate cu secretul site-ului, valabile 5 minute, acceptate o singură dată.
- Nu se ating: `/panou`, tabletele, portalul pacientului, paginile de autentificare și programare, orice pagină
  „noindex” (linkurile personale de programare) și orice pagină afișată unui utilizator autentificat.
  Lista de căi este în `config/services.php` → `vitim.except`.
- Starea remedierilor stă în `storage/app/vitim.json`. Ștergerea fișierului le oprește pe toate.
- Oprire completă a comenzilor: `VITIM_REMOTE_FIXES=false` în `.env`.

## Conectare

1. În panoul VITIM AI: fișa clientului → site-ul sevalia.ro → codul de conectare (`VITIM1-…`).
2. În `.env` de pe server (directorul „shared”): `VITIM_CONNECTION_CODE=VITIM1-…`. Codul conține secretul site-ului:
   nu se pune în depozit.
3. După primul semnal orar, site-ul apare în panou ca „poate primi remedieri”.

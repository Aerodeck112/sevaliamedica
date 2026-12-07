# Cheia de semnare a actualizărilor

- `cheie-semnare-3579dcd25cf84891.enc` — cheia **privată** Ed25519 de producție, **criptată** cu o frază de acces
  (Argon2id + XSalsa20-Poly1305). Fără fraza de acces fișierul nu poate fi folosit.
- Cheia **publică** corespunzătoare este `config/update-keys/3579dcd25cf84891.pub`; aplicația instalată acceptă doar
  pachete semnate cu această cheie.
- Fraza de acces o deține clinica (fișierul `FRAZA-CHEIE-SEMNARE-SEVALIA.txt`, comunicat o singură dată, în afara
  repository-ului; de păstrat într-un manager de parole). Se cere la construirea fiecărei actualizări:

```
SEVALIA_FRAZA='…' php tools/release/cheie-protejata.php decripteaza release/cheie-semnare-3579dcd25cf84891.enc /tmp/cheie.key
php artisan sevalia:release:build --type=update --from=0.9.1-0.9.99 --key=/tmp/cheie.key --out=/tmp/dist
rm /tmp/cheie.key
```

## Istoric

- `fb3391f2ed370c28` (2026-10-26): înlocuită la 2026-10-27, înainte de orice instalare.
- `e9582d2db2648293` (2026-10-27 – 2026-12-07): cheia instalării de pe sevalia.ro. Fraza ei s-a pierdut odată cu
  mașina de build, iar clinica nu o mai avea; a fost scoasă din `config/update-keys/` la 2026-12-07.
- `3579dcd25cf84891` (2026-12-07): cheia actuală. Instalarea existentă a primit-o manual: fișierul `.pub` urcat din
  cPanel → File Manager în `sevalia/releases/<versiunea activă>/config/update-keys/` (vezi
  `docs/ACTUALIZARI.md`, „Rotația cheii fără cheia veche”). De la prima actualizare semnată cu ea, cheia vine în
  pachet.

Dacă fraza de acces se pierde din nou: aceeași procedură — `sevalia:release:keygen`, cheia publică în
`config/update-keys/`, fișierul `.pub` urcat manual în versiunea activă de pe server, apoi pachetul semnat cu cheia nouă.

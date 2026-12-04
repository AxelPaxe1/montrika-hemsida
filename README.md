# Montrika – hemsidan

Hemsidan montrika.se med betaanmälan. Filerna ligger direkt i roten, så hela repot kan läggas i `public_html` på webbhotellet.

- `index.html` (svenska) och `en.html` (engelska), `integritet.html` och `privacy.html`, `style.css`, `logo.svg`.
- `anmal.php` tar emot formuläret, mejlar varje anmälan till `info@montrika.se` och sparar den i `anmalningar/anmalningar.csv`.
- `anmalningar/.htaccess` hindrar att CSV-filen kan laddas ned via webben. Den måste följa med.

`en.html` görs av `index.html` med `verktyg/hemsida_en.py` i Montrika-repot.

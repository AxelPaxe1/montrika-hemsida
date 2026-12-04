# Montrika – hemsidan

Hemsidan montrika.se med betaanmälan. Filerna ligger direkt i roten, så hela repot kan läggas i `public_html` på webbhotellet.

- `index.html` (svenska) och `en.html` (engelska), `integritet.html` och `privacy.html`, `style.css`, `logo.svg`.
- `anmal.php` tar emot formuläret, mejlar varje anmälan till `info@montrika.se` och sparar den i `anmalningar/anmalningar.csv`.
- Mejlet skickas med inloggning via `websmtp.simply.com` (port 587). Lösenordet till info@montrika.se ligger **inte** i repot, utan i en fil som skapas direkt på webbhotellet: `montrika_smtp.php` i mappen ovanför `public_html` (eller som reserv `public_html/anmalningar/smtp.php`) med innehållet `<?php return ['password' => '...'];`. Utan filen sparas anmälan bara i CSV-filen.
- `anmalningar/.htaccess` hindrar att CSV-filen kan laddas ned via webben. Den måste följa med.

`en.html` görs av `index.html` med `verktyg/hemsida_en.py` i Montrika-repot.

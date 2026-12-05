# Montrika – hemsidan

Hemsidan montrika.se med kundkonton. Filerna ligger direkt i roten, så hela repot kan läggas i `public_html` på webbhotellet.

- `index.html` (svenska) och `en.html` (engelska), `integritet.html` och `privacy.html`, `style.css`, `logo.svg`, `sida.js`.
- `konto.php`: kunderna skapar ett konto (60 dagars provperiod), loggar in och ser företagets status, nedladdningen och hur man köper en licens.
- `admin.php`: ägarens översikt över alla konton. Här sätts licensens slutdatum, paket, provperiodens slut och en anteckning, och konton tas bort.
- `inc/bas.php`: gemensam kod (lagring, inloggning, mejl). `inc/.htaccess` hindrar att mappen nås från webben.
- Kontona sparas i `montrika_data/konton.json` i mappen **ovanför** `public_html` (skapas automatiskt).
- Inställningarna ligger **inte** i repot, utan i en fil som skapas direkt på webbhotellet: `montrika_smtp.php` i mappen ovanför `public_html` (reserv: `public_html/anmalningar/smtp.php`):

  ```php
  <?php return [
      'password' => '...',        // lösenordet till info@montrika.se (mejl om nya konton)
      'admin_password' => '...',  // lösenordet till admin.php
      // 'download_url' => 'https://...',  // länken till installationsfilen, när den finns
  ];
  ```
- `anmalningar/.htaccess` skyddar gamla betaanmälningar på servern. Den måste följa med.

`en.html` görs av `index.html` med `verktyg/hemsida_en.py` i Montrika-repot.

<?php
// anmal.php – tar emot formuläret på index.html (svenska) och en.html (engelska), mejlar anmälan
// till NOTIFY_TO och sparar den i anmalningar/anmalningar.csv. Skickar sedan tillbaka besökaren
// till samma sida med ?ok=1 eller ?fel=1.

// Hit skickas ett mejl vid varje anmälan.
const NOTIFY_TO = 'info@montrika.se';
// Avsändare för mejlet. Måste vara en adress som finns på din egen domän, annars kan
// webbhotellet vägra skicka eller mejlet hamna i skräpposten.
const MAIL_FROM = 'info@montrika.se';

const DATA_FILE = __DIR__ . '/anmalningar/anmalningar.csv';

date_default_timezone_set('Europe/Stockholm');

// Visa aldrig PHP:s varningar för besökaren. En utskriven varning gör att header() nedan
// inte kan skicka tillbaka besökaren till sidan. Felen hamnar i stället i webbhotellets logg.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Det engelska formuläret skickar lang=en och ska få svaret på den engelska sidan.
define('PAGE', (isset($_POST['lang']) && $_POST['lang'] === 'en') ? 'en.html' : 'index.html');

function back($query) {
    header('Location: ' . PAGE . '?' . $query . '#ansok', true, 303);
    exit;
}

// Hämtar ett fält, tar bort radbrytningar och mellanslag i kanterna och kapar längden.
function field($name, $max) {
    $value = isset($_POST[$name]) ? (string) $_POST[$name] : '';
    $value = str_replace(["\r", "\n"], ' ', $value);
    return mb_substr(trim($value), 0, $max);
}

// Excel kör text som börjar med = + - @ som formel. En apostrof först gör den till vanlig text.
function safe_cell($value) {
    if ($value !== '' && strpos('=+-@', $value[0]) !== false) {
        return "'" . $value;
    }
    return $value;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    back('');
}

// Robotfällan: fältet är dolt för människor. Låtsas att allt gick bra så att roboten går vidare.
if (field('website', 200) !== '') {
    back('ok=1');
}

$name = field('name', 100);
$company = field('company', 100);
$email = mb_strtolower(field('email', 200));
$consent = isset($_POST['consent']);

if ($name === '' || $company === '' || !$consent || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    back('fel=1');
}

// Sparar anmälan som en rad i CSV-filen. Ger true om det gick.
// fputcsv får alltid alla fyra parametrar (avgränsare, citattecken, escape-tecken ''),
// annars varnar nyare PHP-versioner.
function save_csv($name, $company, $email) {
    // Skapa datamappen första gången. .htaccess i mappen hindrar att filen kan laddas ned.
    if (!is_dir(dirname(DATA_FILE)) && !@mkdir(dirname(DATA_FILE), 0700, true)) {
        return false;
    }
    $isNew = !file_exists(DATA_FILE);
    $file = @fopen(DATA_FILE, 'a');
    if ($file === false) {
        return false;
    }
    flock($file, LOCK_EX);  // två anmälningar samtidigt ska inte blandas ihop
    if ($isNew) {
        // BOM + semikolon så att svenska Excel öppnar filen med rätt å/ä/ö och kolumner.
        fwrite($file, "\xEF\xBB\xBF");
        fputcsv($file, ['Tid', 'Namn', 'Företag', 'E-post'], ';', '"', '');
    }
    $ok = fputcsv($file, [
        date('Y-m-d H:i'),
        safe_cell($name),
        safe_cell($company),
        safe_cell($email),
    ], ';', '"', '') !== false;
    flock($file, LOCK_UN);
    fclose($file);
    return $ok;
}

// Mejlar anmälan till NOTIFY_TO. Ger true om webbhotellet tog emot mejlet för leverans.
function send_mail($name, $company, $email) {
    $body = "Ny anmälan till Montrikas betatest\n\n"
        . "Namn: $name\nFöretag: $company\nE-post: $email\n";
    // Svar går direkt till den som anmälde sig. $email är kontrollerad ovan och kan inte innehålla radbrytningar.
    $headers = "From: Montrika <" . MAIL_FROM . ">\r\n"
        . "Reply-To: $email\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8";
    $subject = '=?UTF-8?B?' . base64_encode('Ny betaanmälan: ' . $company) . '?=';
    // -f sätter kuvertavsändaren, så att studsar och spamfilter ser en adress på den egna domänen.
    return @mail(NOTIFY_TO, $subject, $body, $headers, '-f' . MAIL_FROM);
}

$saved = save_csv($name, $company, $email);
$mailed = send_mail($name, $company, $email);

// Räcker att det ena gick: då finns anmälan antingen i mejlen eller i filen.
if (!$saved && !$mailed) {
    back('fel=1');
}

back('ok=1');

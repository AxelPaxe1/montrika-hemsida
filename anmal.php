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

// ---- Mejl via Simplys SMTP-server ----
// Simply rekommenderar att skript skickar mejl genom att logga in på websmtp.simply.com
// (port 587, STARTTLS) med en riktig e-postlåda, inte med PHP:s mail(). Inloggningen sker
// med MAIL_FROM och lösenordet till den lådan.
const SMTP_HOST = 'websmtp.simply.com';
const SMTP_PORT = 587;

// Lösenordet får ALDRIG ligga i git (repot är offentligt). Det läses från en egen fil på
// webbhotellet som du skapar själv. Första filen som finns används:
//  1. montrika_smtp.php i mappen OVANFÖR public_html (bäst: kan aldrig nås från webben och
//     skrivs inte över när du importerar från Git)
//  2. anmalningar/smtp.php (reserv om du inte kommer åt mappen ovanför; .htaccess skyddar den)
// Filen ska innehålla:  <?php return ['password' => 'lösenordet till info@montrika.se'];
function smtp_settings() {
    $files = [dirname(__DIR__) . '/montrika_smtp.php', __DIR__ . '/anmalningar/smtp.php'];
    foreach ($files as $file) {
        if (is_file($file)) {
            $settings = include $file;
            if (is_array($settings) && !empty($settings['password'])) {
                return $settings;
            }
        }
    }
    return null;
}

// Läser ett svar från servern (kan vara flera rader) och kontrollerar att koden är den väntade.
// Varje svar börjar med en tresiffrig kod; "250-" betyder att fler rader följer, "250 " är sista.
function smtp_expect($conn, $code) {
    $reply = '';
    while (($line = fgets($conn, 1000)) !== false) {
        $reply .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }
    if (substr($reply, 0, 3) !== (string) $code) {
        throw new Exception('SMTP väntade ' . $code . ', fick: ' . trim($reply));
    }
}

// Skickar ett kommando och kontrollerar svaret.
function smtp_send($conn, $command, $code) {
    fwrite($conn, $command . "\r\n");
    smtp_expect($conn, $code);
}

// Mejlar anmälan till NOTIFY_TO. Ger true om SMTP-servern tog emot mejlet.
function send_mail($name, $company, $email) {
    $settings = smtp_settings();
    if ($settings === null) {
        error_log('anmal.php: hittar ingen fil med SMTP-lösenordet, inget mejl skickat');
        return false;
    }
    $host = isset($settings['host']) ? $settings['host'] : SMTP_HOST;
    $port = isset($settings['port']) ? $settings['port'] : SMTP_PORT;

    $subject = '=?UTF-8?B?' . base64_encode('Ny betaanmälan: ' . $company) . '?=';
    $body = "Ny anmälan till Montrikas betatest\r\n\r\n"
        . "Namn: $name\r\nFöretag: $company\r\nE-post: $email\r\n";
    // Svar går direkt till den som anmälde sig. $email är kontrollerad ovan och kan inte innehålla radbrytningar.
    $message = 'Date: ' . date('r') . "\r\n"
        . 'From: Montrika <' . MAIL_FROM . ">\r\n"
        . 'To: <' . NOTIFY_TO . ">\r\n"
        . "Reply-To: $email\r\n"
        . "Subject: $subject\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n"
        . "\r\n"
        . $body;
    // En rad som börjar med punkt skulle avsluta mejlet i förtid: SMTP kräver en extra punkt.
    $message = preg_replace('/^\./m', '..', $message);

    $conn = @stream_socket_client("tcp://$host:$port", $errno, $errstr, 15);
    if ($conn === false) {
        error_log("anmal.php: kunde inte ansluta till $host:$port ($errstr)");
        return false;
    }
    stream_set_timeout($conn, 15);
    try {
        smtp_expect($conn, 220);                       // servern hälsar
        smtp_send($conn, 'EHLO montrika.se', 250);
        smtp_send($conn, 'STARTTLS', 220);             // byt till krypterad förbindelse
        if (!stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new Exception('STARTTLS misslyckades');
        }
        smtp_send($conn, 'EHLO montrika.se', 250);     // hälsa igen, nu krypterat
        smtp_send($conn, 'AUTH LOGIN', 334);           // logga in: användarnamn och lösenord i base64
        smtp_send($conn, base64_encode(MAIL_FROM), 334);
        smtp_send($conn, base64_encode($settings['password']), 235);
        smtp_send($conn, 'MAIL FROM:<' . MAIL_FROM . '>', 250);
        smtp_send($conn, 'RCPT TO:<' . NOTIFY_TO . '>', 250);
        smtp_send($conn, 'DATA', 354);
        smtp_send($conn, $message . "\r\n.", 250);     // en ensam punkt avslutar mejlet
        fwrite($conn, "QUIT\r\n");                   // mejlet är redan mottaget, svaret spelar ingen roll
        fclose($conn);
        return true;
    } catch (Exception $e) {
        error_log('anmal.php: ' . $e->getMessage());
        fclose($conn);
        return false;
    }
}

$saved = save_csv($name, $company, $email);
$mailed = send_mail($name, $company, $email);

// Räcker att det ena gick: då finns anmälan antingen i mejlen eller i filen.
if (!$saved && !$mailed) {
    back('fel=1');
}

back('ok=1');

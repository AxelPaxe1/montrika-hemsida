<?php
// inc/bas.php – det som konto.php (kundernas konton) och admin.php (din översikt) delar:
// inställningar, lagring av kontona, mejl, inloggning (session), spärr mot för många försök och sidans ram.
// Mappen inc/ är stängd för webben (inc/.htaccess): filen kan bara läsas in av andra PHP-filer.

date_default_timezone_set('Europe/Stockholm');

// Visa aldrig PHP:s varningar för besökaren (en utskriven varning stoppar dessutom header()). De hamnar i webbhotellets logg.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

const NOTIFY_TO = 'info@montrika.se';  // hit mejlas nya konton
const MAIL_FROM = 'info@montrika.se';  // avsändare, och kontot som loggar in på SMTP-servern
const SMTP_HOST = 'websmtp.simply.com';
const SMTP_PORT = 587;
const TRIAL_DAYS = 60;                 // samma provperiod som i programmet (backend/licensing.py)
const MIN_PASSWORD = 10;
const SITE_URL = 'https://montrika.se';  // fast adress i länkarna i mejlen (inte HTTP_HOST, som besökaren kan förfalska)
const VERIFY_DAYS = 7;                   // så länge länken i bekräftelsemejlet gäller

// ---------------------------------------------------------------------------
// Inställningar: en fil på webbhotellet som aldrig ligger i git (repot är offentligt)
// ---------------------------------------------------------------------------
// Första filen som finns används:
//  1. montrika_smtp.php i mappen OVANFÖR public_html (bäst: kan aldrig nås från webben och skrivs inte över vid import)
//  2. public_html/anmalningar/smtp.php (reserv; .htaccess skyddar mappen)
// Innehåll:
//  <?php return [
//      'password' => 'lösenordet till info@montrika.se',       // för mejlen
//      'admin_password' => 'ett långt eget lösenord',           // för admin.php (din översikt över kontona)
//      'download_url' => 'https://…/MontrikaSetup-0.4.0.exe',   // valfritt: nedladdningen som visas för kunderna
//  ];
function settings() {
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        $root = dirname(__DIR__, 2);  // mappen ovanför public_html
        foreach ([$root . '/montrika_smtp.php', dirname(__DIR__) . '/anmalningar/smtp.php'] as $file) {
            if (is_file($file)) {
                $loaded = include $file;
                if (is_array($loaded)) {
                    $settings = $loaded;
                    break;
                }
            }
        }
    }
    return $settings;
}

function setting($key) {
    $s = settings();
    return isset($s[$key]) ? (string) $s[$key] : '';
}

// ---------------------------------------------------------------------------
// Lagring: alla konton i en JSON-fil UTANFÖR public_html (montrika_data/konton.json)
// ---------------------------------------------------------------------------
// Utanför public_html kan filen aldrig laddas ned och den finns kvar när sidan importeras från Git igen.
function data_dir() {
    return dirname(__DIR__, 2) . '/montrika_data';
}

// Läser alla konton, låter $change ändra dem och sparar, med filen låst hela tiden (två samtidiga anrop blandas inte ihop).
// $change får arrayen ['next_id' => …, 'accounts' => [...]] som referens. Returnerar det $change returnerar.
// Utan $change: bara läsning. Kastar Exception om filen inte går att använda.
function with_accounts($change = null) {
    $dir = data_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0700, true)) {
        throw new Exception("Kan inte skapa $dir");
    }
    $fp = @fopen($dir . '/konton.json', 'c+');
    if ($fp === false) {
        throw new Exception("Kan inte öppna $dir/konton.json");
    }
    flock($fp, $change ? LOCK_EX : LOCK_SH);
    $data = json_decode(stream_get_contents($fp), true);
    if (!is_array($data) || !isset($data['accounts'])) {
        $data = ['next_id' => 1, 'accounts' => []];
    }
    $result = $data;
    if ($change) {
        $result = $change($data);
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, $json);
        fflush($fp);
    }
    flock($fp, LOCK_UN);
    fclose($fp);
    return $result;
}

function find_account($id) {
    foreach (with_accounts()['accounts'] as $a) {
        if ($a['id'] === $id) {
            return $a;
        }
    }
    return null;
}

// Kontots status räknas ut från datumen, så att den alltid stämmer med dagens datum.
// Ändras i admin.php: licensens slutdatum, paket och provperiodens slut.
function account_status($a) {
    if (!is_verified($a)) {
        return 'unverified';
    }
    $today = date('Y-m-d');
    if (!empty($a['license_until'])) {
        return $a['license_until'] >= $today ? 'licensed' : 'license_expired';
    }
    return $a['trial_end'] >= $today ? 'trial' : 'trial_expired';
}

// E-postadressen är bekräftad när kontot inte väntar på en länk (verify_hash).
// Konton skapade före bekräftelsen fanns saknar fältet och räknas som bekräftade.
function is_verified($a) {
    return empty($a['verify_hash']);
}

const STATUS_NAMES = [
    'unverified' => ['Ej bekräftad e-post', 'Email not confirmed'],
    'trial' => ['Provperiod', 'Trial'],
    'trial_expired' => ['Provperioden är slut', 'Trial ended'],
    'licensed' => ['Licensierad', 'Licensed'],
    'license_expired' => ['Licensen har gått ut', 'Licence expired'],
];

// ---------------------------------------------------------------------------
// Små hjälpare
// ---------------------------------------------------------------------------
function h($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Ett fält ur formuläret: utan radbrytningar och mellanslag i kanterna, högst $max tecken.
function field($name, $max) {
    $value = isset($_POST[$name]) ? (string) $_POST[$name] : '';
    $value = str_replace(["\r", "\n"], ' ', $value);
    return mb_substr(trim($value), 0, $max);
}

function redirect($url) {
    header('Location: ' . $url, true, 303);
    exit;
}

// Formulär får bara skickas från montrika.se själv. En annan webbplats kan annars låta besökarens webbläsare
// skicka formulär hit (t.ex. logga ut någon, eller ändra ett konto i admin).
function same_site_post() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    $origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : (isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '');
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
    return $origin === '' || parse_url($origin, PHP_URL_HOST) === parse_url('http://' . $host, PHP_URL_HOST);
}

// ---------------------------------------------------------------------------
// Inloggning: en sessionskaka, bara medan man är inloggad (strikt nödvändig, kräver inget samtycke)
// ---------------------------------------------------------------------------
function start_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('montrika');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    // Utloggning efter 8 timmar utan aktivitet
    if (isset($_SESSION['seen']) && $_SESSION['seen'] < time() - 8 * 3600) {
        $_SESSION = [];
    }
    $_SESSION['seen'] = time();
}

function log_in($key, $value) {
    start_session();
    session_regenerate_id(true);  // nytt id vid inloggning: ett gammalt id (t.ex. från en delad dator) blir värdelöst
    $_SESSION[$key] = $value;
}

function log_out() {
    start_session();
    $_SESSION = [];
    session_destroy();
    setcookie('montrika', '', ['expires' => time() - 3600, 'path' => '/']);
}

// Engångskod i varje formulär efter inloggning (ytterligare skydd mot förfalskade formulär).
function csrf_token() {
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_ok() {
    start_session();
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

// ---------------------------------------------------------------------------
// Spärr mot för många försök: högst $max gånger per $seconds från samma adress (adressen sparas bara som hash)
// ---------------------------------------------------------------------------
function too_many($what, $max, $seconds) {
    $file = data_dir() . '/takt.json';
    if (!is_dir(data_dir()) && !@mkdir(data_dir(), 0700, true)) {
        return false;  // spärren får aldrig stoppa en riktig kund för att filen inte går att skapa
    }
    $fp = @fopen($file, 'c+');
    if ($fp === false) {
        return false;
    }
    $now = time();
    $me = hash('sha256', $what . '|' . (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : ''));
    flock($fp, LOCK_EX);
    $all = json_decode(stream_get_contents($fp), true);
    $keep = [];
    $mine = 0;
    foreach (is_array($all) ? $all : [] as $e) {
        if (isset($e['t'], $e['a']) && $e['t'] > $now - 86400) {  // allt äldre än ett dygn tas bort
            $keep[] = $e;
            if ($e['a'] === $me && $e['t'] > $now - $seconds) {
                $mine++;
            }
        }
    }
    $blocked = $mine >= $max;
    if (!$blocked) {
        $keep[] = ['a' => $me, 't' => $now];
    }
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($keep));
    flock($fp, LOCK_UN);
    fclose($fp);
    return $blocked;
}

// ---------------------------------------------------------------------------
// Mejl via Simplys SMTP-server (websmtp.simply.com, port 587, STARTTLS, inloggning som MAIL_FROM).
// PHP:s mail() levererade inget hos Simply.
// ---------------------------------------------------------------------------
// Läser ett svar (kan vara flera rader: "250-" betyder att fler följer, "250 " är sista) och kontrollerar koden.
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

function smtp_send($conn, $command, $code) {
    fwrite($conn, $command . "\r\n");
    smtp_expect($conn, $code);
}

// Skickar ett textmejl. $to och $reply_to måste vara kontrollerade adresser (inga radbrytningar). Ger true om det gick.
function send_mail($to, $subject, $body, $reply_to = '') {
    $password = setting('password');
    if ($password === '') {
        error_log('montrika: inget SMTP-lösenord i inställningsfilen, inget mejl skickat');
        return false;
    }
    $host = setting('host') ?: SMTP_HOST;
    $port = setting('port') ?: SMTP_PORT;
    $message = 'Date: ' . date('r') . "\r\n"
        . 'From: Montrika <' . MAIL_FROM . ">\r\n"
        . "To: <$to>\r\n"
        . ($reply_to ? "Reply-To: $reply_to\r\n" : '')
        . 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n"
        . "\r\n"
        . str_replace("\n", "\r\n", str_replace("\r\n", "\n", $body));
    $message = preg_replace('/^\./m', '..', $message);  // en rad med bara punkt skulle avsluta mejlet i förtid

    $conn = @stream_socket_client("tcp://$host:$port", $errno, $errstr, 15);
    if ($conn === false) {
        error_log("montrika: kunde inte ansluta till $host:$port ($errstr)");
        return false;
    }
    stream_set_timeout($conn, 15);
    try {
        smtp_expect($conn, 220);
        smtp_send($conn, 'EHLO montrika.se', 250);
        smtp_send($conn, 'STARTTLS', 220);
        if (!stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new Exception('STARTTLS misslyckades');
        }
        smtp_send($conn, 'EHLO montrika.se', 250);
        smtp_send($conn, 'AUTH LOGIN', 334);
        smtp_send($conn, base64_encode(MAIL_FROM), 334);
        smtp_send($conn, base64_encode($password), 235);
        smtp_send($conn, 'MAIL FROM:<' . MAIL_FROM . '>', 250);
        smtp_send($conn, "RCPT TO:<$to>", 250);
        smtp_send($conn, 'DATA', 354);
        smtp_send($conn, $message . "\r\n.", 250);
        fwrite($conn, "QUIT\r\n");
        fclose($conn);
        return true;
    } catch (Exception $e) {
        error_log('montrika: ' . $e->getMessage());
        fclose($conn);
        return false;
    }
}

// ---------------------------------------------------------------------------
// Sidans ram (samma utseende som index.html). $en = engelska.
// ---------------------------------------------------------------------------
function page_start($title, $en = false) {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');  // kontosidor sparas aldrig i webbläsarens cache
    $home = $en ? 'en.html' : 'index.html';
    echo '<!doctype html><html lang="' . ($en ? 'en' : 'sv') . '"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
        . '<title>' . h($title) . ' – Montrika</title><link rel="icon" href="logo.svg" type="image/svg+xml">'
        . '<link rel="stylesheet" href="style.css?v=11"></head><body>'
        . '<header class="nav"><div class="wrap"><a class="logo" href="' . $home . '"><img src="logo.svg" alt="">MONTRIKA</a></div></header>'
        . '<main class="doc account">';
}

function page_end($en = false) {
    echo '</main><footer><div class="wrap"><div class="foot-bottom">'
        . '<a href="' . ($en ? 'privacy.html' : 'integritet.html') . '">' . ($en ? 'Privacy policy' : 'Integritetspolicy') . '</a>'
        . '<a href="mailto:info@montrika.se">info@montrika.se</a>'
        . '</div></div></footer></body></html>';
}

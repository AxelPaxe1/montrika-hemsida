<?php
// konto.php – kundernas konton på montrika.se.
//   Inte inloggad: formulär för att logga in och för att skapa ett konto (samma formulär finns på index.html/en.html).
//   Inloggad: "Mitt konto" med företagets status (provperiod/licens), nedladdningen och hur man köper en licens.
// Kontona sparas i montrika_data/konton.json utanför public_html (inc/bas.php). Du ser och ändrar dem i admin.php.
// ?lang=en (eller lang=en i formuläret) ger sidan på engelska.

require __DIR__ . '/inc/bas.php';

$EN = (isset($_REQUEST['lang']) && $_REQUEST['lang'] === 'en');
function tr($sv, $en) {
    global $EN;
    return $EN ? $en : $sv;
}
$LANG_FIELD = $EN ? '<input type="hidden" name="lang" value="en">' : '';
$SELF = 'konto.php' . ($EN ? '?lang=en' : '');

start_session();
$error = '';
$form = ['company' => '', 'name' => '', 'email' => ''];  // ifyllt igen när något var fel

// ---------------------------------------------------------------------------
// Formulären
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    try {
        if (!same_site_post()) {
            $error = tr('Formuläret kom inte från montrika.se.', 'The form did not come from montrika.se.');
        } elseif ($action === 'register') {
            $error = register($form);
        } elseif ($action === 'login') {
            $error = login();
        } elseif ($action === 'logout' && csrf_ok()) {
            log_out();
            redirect($EN ? 'en.html' : 'index.html');
        }
    } catch (Exception $e) {
        error_log('konto.php: ' . $e->getMessage());
        $error = tr('Något gick fel hos oss. Försök igen om en stund eller mejla info@montrika.se.',
                    'Something went wrong on our side. Try again shortly or email info@montrika.se.');
    }
}

// Skapar ett konto och loggar in. Returnerar ett felmeddelande, eller skickar vidare till "Mitt konto".
function register(&$form) {
    $form = ['company' => field('company', 100), 'name' => field('name', 100), 'email' => mb_strtolower(field('email', 200))];
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
    if (field('website', 200) !== '') {  // robotfällan (dolt fält som bara robotar fyller i)
        return tr('Kontot kunde inte skapas.', 'The account could not be created.');
    }
    if ($form['company'] === '' || $form['name'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        return tr('Fyll i företag, namn och en giltig e-postadress.', 'Fill in company, name and a valid email address.');
    }
    if (mb_strlen($password) < MIN_PASSWORD || mb_strlen($password) > 200) {
        return tr('Lösenordet ska vara minst ' . MIN_PASSWORD . ' tecken.', 'The password must be at least ' . MIN_PASSWORD . ' characters.');
    }
    if (!isset($_POST['consent'])) {
        return tr('Du behöver godkänna att vi sparar uppgifterna.', 'You need to agree that we store the details.');
    }
    if (too_many('registrera', 5, 3600)) {
        return tr('För många nya konton från din adress. Försök igen om en timme.', 'Too many new accounts from your address. Try again in an hour.');
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $id = with_accounts(function (&$data) use ($form, $hash) {
        foreach ($data['accounts'] as $a) {
            if ($a['email'] === $form['email']) {
                return 0;
            }
        }
        $id = $data['next_id']++;
        $data['accounts'][] = [
            'id' => $id,
            'created' => date('Y-m-d H:i'),
            'company' => $form['company'],
            'name' => $form['name'],
            'email' => $form['email'],
            'password_hash' => $hash,
            'trial_end' => date('Y-m-d', strtotime('+' . TRIAL_DAYS . ' days')),
            'license_until' => '',
            'plan' => '',
            'note' => '',
            'last_login' => date('Y-m-d H:i'),
        ];
        return $id;
    });
    if ($id === 0) {
        return tr('Det finns redan ett konto med den e-postadressen. Logga in i stället.',
                  'There is already an account with that email address. Log in instead.');
    }
    send_mail(NOTIFY_TO, 'Nytt konto: ' . $form['company'],
        "Ett nytt konto har skapats på montrika.se\n\nFöretag: {$form['company']}\nNamn: {$form['name']}\nE-post: {$form['email']}\n\n"
        . "Se alla konton: https://montrika.se/admin.php\n", $form['email']);
    log_in('account_id', $id);
    redirect($GLOBALS['SELF']);
}

function login() {
    $email = mb_strtolower(field('email', 200));
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
    if (too_many('logga-in', 10, 900)) {
        return tr('För många inloggningsförsök. Vänta en kvart och försök igen.', 'Too many login attempts. Wait 15 minutes and try again.');
    }
    $found = null;
    foreach (with_accounts()['accounts'] as $a) {
        if ($a['email'] === $email) {
            $found = $a;
        }
    }
    // Samma svar oavsett om kontot finns: ingen ska kunna ta reda på vilka adresser som har konto
    if (!$found || !password_verify($password, $found['password_hash'])) {
        return tr('Fel e-postadress eller lösenord.', 'Wrong email address or password.');
    }
    with_accounts(function (&$data) use ($found) {
        foreach ($data['accounts'] as &$a) {
            if ($a['id'] === $found['id']) {
                $a['last_login'] = date('Y-m-d H:i');
            }
        }
    });
    log_in('account_id', $found['id']);
    redirect($GLOBALS['SELF']);
}

// ---------------------------------------------------------------------------
// Sidan
// ---------------------------------------------------------------------------
$account = null;
if (!empty($_SESSION['account_id'])) {
    try {
        $account = find_account($_SESSION['account_id']);
    } catch (Exception $e) {
        error_log('konto.php: ' . $e->getMessage());
    }
}

if ($account) {
    page_start(tr('Mitt konto', 'My account'), $EN);
    $status = account_status($account);
    $licensed = !empty($account['license_until']);
    $M = $EN ? '?lang=en' : '';

    // Överst: företaget och läget i rutor (samma känsla som framsidan)
    $facts = [
        [tr('Status', 'Status'), '<b class="st-' . h($status) . '">' . h(STATUS_NAMES[$status][$EN ? 1 : 0]) . '</b>'],
        $licensed ? [tr('Licensen gäller till', 'Licence valid until'), '<b class="mono">' . h($account['license_until']) . '</b>']
                  : [tr('Provperioden slutar', 'Trial ends'), '<b class="mono">' . h($account['trial_end']) . '</b>'],
        [tr('Kontaktperson', 'Contact'), '<b>' . h($account['name']) . '</b>'],
        [tr('E-post', 'Email'), '<b>' . h($account['email']) . '</b>'],
    ];
    if ($account['plan'] !== '') {
        $facts[] = [tr('Paket', 'Plan'), '<b>' . h($account['plan']) . '</b>'];
    }
    echo '<span class="eyebrow">' . tr('Mitt konto', 'My account') . '</span><h1>' . h($account['company']) . '</h1><div class="acc-facts">';
    foreach ($facts as $f) {
        echo "<div><span>{$f[0]}</span>{$f[1]}</div>";
    }
    echo '</div>';

    // Ladda ned och installera: ordningen (servern först) och Windows varningar ska vara omöjliga att missa
    echo '<section class="acc-block"><h2>' . tr('Ladda ned och installera', 'Download and install') . '</h2>';
    $url = setting('download_url');
    if ($url !== '') {
        echo '<p class="acc-lead">' . tr('Montrika har <b>en server</b> där all data sparas. Laptoparna på arbetsplatsen och mobilerna ansluter till servern. Installera i den här ordningen:',
                'Montrika has <b>one server</b> where all data is stored. The laptops at the workplace and the phones connect to the server. Install in this order:') . '</p>'
            . '<ol class="install-steps">'
            . '<li class="first"><span>01</span><b>' . tr('Servern först', 'The server first') . '</b><p>'
            . tr('Ladda ned och installera på <b>datorn som ska vara server</b>: den som alltid är påslagen, inloggad i Windows och kopplad till företagets nätverk. Välj <b>Servern</b> på sidan "Vilken dator är det här?" i installationen.',
                 'Download and install on <b>the computer that will be the server</b>: the one that is always on, signed in to Windows and connected to the company network. Choose <b>The server</b> on the page "Which computer is this?" in the installer.') . '</p></li>'
            . '<li><span>02</span><b>' . tr('Sedan laptoparna', 'Then the laptops') . '</b><p>'
            . tr('Installera på varje laptop på arbetsplatsen och välj <b>Laptop på arbetsplatsen</b>. Skriv serverns adress när installationen frågar. Den står i Montrika på servern under <b>Anslut Montrika Go</b>.',
                 'Install on each laptop at the workplace and choose <b>Laptop at the workplace</b>. Enter the server address when the installer asks. It is shown in Montrika on the server under <b>Connect Montrika Go</b>.') . '</p></li>'
            . '<li><span>03</span><b>' . tr('Sist mobilerna', 'Finally the phones') . '</b><p>'
            . tr('Välj <b>Anslut Montrika Go</b> i Montrika och skanna QR-koden med mobilens kamera. Mobilen ska vara i samma nätverk som servern.',
                 'Choose <b>Connect Montrika Go</b> in Montrika and scan the QR code with the phone camera. The phone must be on the same network as the server.') . '</p></li>'
            . '</ol>'
            . '<p>' . tr('Valde du fel i installationen? Ingen fara: kör installationsfilen igen och välj rätt. Ingen data tas bort.',
                         'Chose wrong in the installer? No problem: run the installer again and choose correctly. No data is deleted.') . '</p>'
            . '<div class="acc-download"><a class="btn big" href="' . h($url) . '">' . tr('Ladda ned Montrika för Windows', 'Download Montrika for Windows') . '</a>'
            . '<span class="acc-file">' . h(basename((string) parse_url($url, PHP_URL_PATH))) . '</span></div>'
            . '<div class="acc-warn"><b>' . tr('Windows varnar för filen', 'Windows warns about the file') . '</b><p>'
            . tr('Installationsfilen är inte signerad än, därför varnar Edge och Windows. Gör så här:', 'The installer is not signed yet, so Edge and Windows show warnings. Do this:') . '</p><ol>'
            . '<li>' . tr('I Edge: öppna nedladdningarna med <b>Ctrl+J</b>, klicka på <b>…</b> vid filen och välj <b>Behåll</b>. Välj sedan <b>Visa mer</b> och <b>Behåll ändå</b>.',
                          'In Edge: open the downloads with <b>Ctrl+J</b>, click <b>…</b> next to the file and choose <b>Keep</b>. Then choose <b>Show more</b> and <b>Keep anyway</b>.') . '</li>'
            . '<li>' . tr('Kör filen. Visar Windows "Windows har skyddat datorn": tryck på <b>Kör ändå</b> (syns knappen inte, tryck först på <b>Mer information</b>).',
                          'Run the file. If Windows shows "Windows protected your PC": click <b>Run anyway</b> (if the button is not there, click <b>More info</b> first).') . '</li>'
            . '<li>' . tr('På servern: frågar Windows brandvägg om Montrika får använda nätverket, välj <b>Tillåt</b> för privata nätverk eller domännätverk. Annars når laptoparna och mobilerna inte servern.',
                          'On the server: if Windows Firewall asks whether Montrika may use the network, choose <b>Allow</b> for private or domain networks. Otherwise the laptops and phones cannot reach the server.') . '</li>'
            . '</ol><p>' . tr('Går filen inte att köra alls stoppar troligen er IT program som inte är signerade. Be dem om hjälp.',
                              'If the file cannot be run at all, your IT department probably blocks unsigned programs. Ask them for help.') . '</p></div>';
    } else {
        echo '<p class="acc-lead">' . tr('Nedladdningen är inte öppen än. Vi mejlar dig när den finns.', 'The download is not open yet. We will email you when it is.') . '</p>';
    }
    echo '</section>';

    // Manualen och licensen bredvid varandra
    echo '<div class="acc-cards"><section class="acc-card"><span class="tag">' . tr('Manual', 'Manual') . '</span>'
        . '<h3>' . tr('Hur man gör allt i Montrika', 'How to do everything in Montrika') . '</h3>'
        . '<p>' . tr('Del 1 sätter upp Montrika steg för steg. Del 2 svarar på frågor om admin, laptoparna och mobilen.',
                     'Part 1 sets up Montrika step by step. Part 2 answers questions about admin, the laptops and the phone.') . '</p>'
        . '<a class="link" href="manual.php' . $M . '">' . tr('Öppna manualen', 'Open the manual') . '</a></section>'
        . '<section class="acc-card"><span class="tag">' . tr('Licens', 'Licence') . '</span>';
    if ($licensed) {
        echo '<h3>' . tr('Licens till ' . h($account['license_until']), 'Licence until ' . h($account['license_until'])) . '</h3><p>'
            . tr('Licenskoden ligger på IT-sidan i Montrika. Vill ni förlänga eller byta paket, mejla <a href="mailto:info@montrika.se">info@montrika.se</a>.',
                 'The licence code is on the IT page in Montrika. To renew or change plan, email <a href="mailto:info@montrika.se">info@montrika.se</a>.') . '</p>';
    } else {
        echo '<h3>' . tr(TRIAL_DAYS . ' dagars provperiod', TRIAL_DAYS . '-day trial') . '</h3><p>'
            . tr('Allt ingår under provperioden. Vill ni fortsätta efter det, mejla <a href="mailto:info@montrika.se">info@montrika.se</a> så skickar vi en faktura och en licenskod som ni lägger in på IT-sidan i Montrika.',
                 'Everything is included during the trial. To continue after that, email <a href="mailto:info@montrika.se">info@montrika.se</a> and we will send an invoice and a licence code that you enter on the IT page in Montrika.') . '</p>';
    }
    echo '</section></div>';

    echo '<form method="post" action="konto.php" class="inline">' . $LANG_FIELD
        . '<input type="hidden" name="action" value="logout"><input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'
        . '<button class="btn outline" type="submit">' . tr('Logga ut', 'Log out') . '</button></form>'
        . '<p class="privacy">' . tr('Vill du ta bort kontot? Mejla info@montrika.se.', 'Want to delete the account? Email info@montrika.se.') . '</p>';
    page_end($EN);
    exit;
}

// Inte inloggad: logga in och skapa konto
page_start(tr('Konto', 'Account'), $EN);
echo '<h1>' . tr('Konto', 'Account') . '</h1>';
if ($error !== '') {
    echo '<div class="notice">' . h($error) . '</div>';
}
echo '<div class="account-forms">';

echo '<form method="post" action="konto.php">' . $LANG_FIELD . '<input type="hidden" name="action" value="login">'
    . '<h3>' . tr('Logga in', 'Log in') . '</h3>'
    . '<div class="field"><label for="l-email">' . tr('E-post', 'Email') . '</label><input type="email" id="l-email" name="email" required maxlength="200" autocomplete="email"></div>'
    . '<div class="field"><label for="l-pw">' . tr('Lösenord', 'Password') . '</label><input type="password" id="l-pw" name="password" required autocomplete="current-password"></div>'
    . '<button class="btn" type="submit">' . tr('Logga in', 'Log in') . '</button>'
    . '<p class="privacy">' . tr('Glömt lösenordet? Mejla info@montrika.se.', 'Forgot the password? Email info@montrika.se.') . '</p></form>';

echo '<form method="post" action="konto.php">' . $LANG_FIELD . '<input type="hidden" name="action" value="register">'
    . '<h3>' . tr('Skapa konto', 'Create account') . '</h3>'
    . '<div class="field"><label for="company">' . tr('Företag', 'Company') . '</label><input type="text" id="company" name="company" required maxlength="100" autocomplete="organization" value="' . h($form['company']) . '"></div>'
    . '<div class="field"><label for="name">' . tr('Namn', 'Name') . '</label><input type="text" id="name" name="name" required maxlength="100" autocomplete="name" value="' . h($form['name']) . '"></div>'
    . '<div class="field"><label for="email">' . tr('E-post', 'Email') . '</label><input type="email" id="email" name="email" required maxlength="200" autocomplete="email" value="' . h($form['email']) . '"></div>'
    . '<div class="field"><label for="password">' . tr('Lösenord (minst ' . MIN_PASSWORD . ' tecken)', 'Password (at least ' . MIN_PASSWORD . ' characters)') . '</label><input type="password" id="password" name="password" required minlength="' . MIN_PASSWORD . '" maxlength="200" autocomplete="new-password"></div>'
    . '<div class="trap" aria-hidden="true"><label for="website">Lämna tomt</label><input type="text" id="website" name="website" tabindex="-1" autocomplete="off"></div>'
    . '<label class="consent"><input type="checkbox" name="consent" value="1" required><span>'
    . tr('Montrika får spara uppgifterna för mitt konto.', 'Montrika may store these details for my account.') . '</span></label>'
    . '<button class="btn" type="submit">' . tr('Skapa konto', 'Create account') . '</button>'
    . '<p class="privacy"><a href="' . ($EN ? 'privacy.html' : 'integritet.html') . '">' . tr('Integritetspolicy', 'Privacy policy') . '</a></p></form>';

echo '</div>';
page_end($EN);

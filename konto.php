<?php
// konto.php – kundernas konton på montrika.se.
//   Inte inloggad: formulär för att logga in och för att skapa ett konto (samma formulär finns på index.html/en.html).
//   Inloggad: "Mitt konto" med företagets status (provperiod/licens), nedladdningen och hur man köper en licens.
// Kontona sparas i montrika_data/konton.json utanför public_html (inc/bas.php). Du ser och ändrar dem i admin.php.
// Nytt konto: kunden får ett bekräftelsemejl med en länk (konto.php?id=…&verify=…). När länken är klickad startar
// provperioden, kunden får ett välkomstmejl, nedladdningen visas och info@ får mejlet om det nya kontot.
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
$action = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
} elseif (isset($_GET['verify'], $_GET['id'])) {
    $action = 'verify';  // länken i bekräftelsemejlet (en vanlig länk, därför GET)
}
if ($action !== '') {
    try {
        if ($action === 'verify') {
            $error = verify((int) $_GET['id'], (string) $_GET['verify']);
        } elseif (!same_site_post()) {
            $error = tr('Formuläret kom inte från montrika.se.', 'The form did not come from montrika.se.');
        } elseif ($action === 'register') {
            $error = register($form);
        } elseif ($action === 'login') {
            $error = login();
        } elseif ($action === 'resend' && csrf_ok()) {
            $error = resend();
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
    $token = bin2hex(random_bytes(16));
    $id = with_accounts(function (&$data) use ($form, $hash, $token) {
        $index = null;
        foreach ($data['accounts'] as $i => $a) {
            if ($a['email'] === $form['email']) {
                if (is_verified($a)) {
                    return 0;
                }
                $index = $i;  // obekräftat konto med samma adress skrivs över: adressens ägare har aldrig klickat på länken
            }
        }
        $account = [
            'id' => $index === null ? $data['next_id']++ : $data['accounts'][$index]['id'],
            'created' => date('Y-m-d H:i'),
            'company' => $form['company'],
            'name' => $form['name'],
            'email' => $form['email'],
            'password_hash' => $hash,
            'trial_end' => date('Y-m-d', strtotime('+' . TRIAL_DAYS . ' days')),  // räknas om när adressen bekräftas
            'license_until' => '',
            'plan' => '',
            'note' => '',
            'last_login' => date('Y-m-d H:i'),
        ] + verify_fields($token);
        if ($index === null) {
            $data['accounts'][] = $account;
        } else {
            $data['accounts'][$index] = $account;
        }
        return $account['id'];
    });
    if ($id === 0) {
        return tr('Det finns redan ett konto med den e-postadressen. Logga in i stället.',
                  'There is already an account with that email address. Log in instead.');
    }
    $sent = send_verify($form + ['id' => $id], $token);
    log_in('account_id', $id);
    if (!$sent) {
        $_SESSION['sent'] = 'fail';
    }
    redirect($GLOBALS['SELF']);
}

// Fälten som gör att kontot väntar på bekräftelse. Bara en hash av koden sparas: den som läser konton.json kan inte bekräfta.
function verify_fields($token) {
    return [
        'verify_hash' => hash('sha256', $token),
        'verify_until' => date('Y-m-d H:i', strtotime('+' . VERIFY_DAYS . ' days')),
    ];
}

// Mejl 1, när kontot skapas: länken som bekräftar adressen. $a behöver id, name och email. Ger true om det skickades.
function send_verify($a, $token) {
    global $EN;
    $link = SITE_URL . '/konto.php?id=' . $a['id'] . '&verify=' . $token . ($EN ? '&lang=en' : '');
    $body = tr(
        "Hej {$a['name']}!\n\n"
        . "Klicka på länken för att bekräfta din e-postadress och starta provperioden i Montrika:\n$link\n\n"
        . "Länken gäller i " . VERIFY_DAYS . " dagar.\n\n"
        . "Har du inte skapat något konto på montrika.se? Då kan du strunta i mejlet.\n\n"
        . "Montrika\n",
        "Hi {$a['name']}!\n\n"
        . "Click the link to confirm your email address and start your Montrika trial:\n$link\n\n"
        . "The link is valid for " . VERIFY_DAYS . " days.\n\n"
        . "Did not create an account on montrika.se? Then you can ignore this email.\n\n"
        . "Montrika\n");
    $small = 'style="margin:22px 0 0;font-size:13px;line-height:1.6;color:#999999"';
    $html = mail_html($EN,
        tr('Ett klick kvar: bekräfta din e-postadress och starta provperioden.', 'One click left: confirm your email address and start your trial.'),
        tr('Bekräfta e-post', 'Confirm email'),
        tr('Bekräfta din e-postadress', 'Confirm your email address'),
        '<p style="margin:0 0 14px">' . h(tr("Hej {$a['name']}!", "Hi {$a['name']}!")) . '</p>'
        . '<p style="margin:0">' . h(tr('Klicka på knappen för att bekräfta din e-postadress och starta provperioden i Montrika.',
                                        'Click the button to confirm your email address and start your Montrika trial.')) . '</p>',
        [tr('Bekräfta e-postadressen', 'Confirm email address'), $link],
        "<p $small>" . h(tr('Länken gäller i ' . VERIFY_DAYS . ' dagar. Fungerar inte knappen? Kopiera länken till webbläsaren:',
                            'The link is valid for ' . VERIFY_DAYS . ' days. Button not working? Copy the link into your browser:'))
        . '<br><a href="' . h($link) . '" style="color:#ffffff;word-break:break-all">' . h($link) . '</a></p>'
        . "<p $small>" . h(tr('Har du inte skapat något konto på montrika.se? Då kan du strunta i mejlet.',
                              'Did not create an account on montrika.se? Then you can ignore this email.')) . '</p>');
    return send_mail($a['email'], tr('Bekräfta din e-postadress', 'Confirm your email address'), $body, '', $html);
}

// Mejl 2, när adressen är bekräftad: välkommen till provperioden.
function send_welcome($a) {
    global $EN;
    $q = $EN ? '?lang=en' : '';
    $body = tr(
        "Hej {$a['name']}!\n\n"
        . "Välkommen till Montrika! Provperioden för {$a['company']} har startat och gäller till {$a['trial_end']}. Allt ingår.\n\n"
        . "Kom igång:\n"
        . "1. Ladda ned Montrika under Mitt konto: " . SITE_URL . "/konto.php$q\n"
        . "2. Installera på servern först, sedan på laptoparna. Mitt konto visar ordningen.\n"
        . "3. Manualen visar steg för steg hur du sätter upp allt: " . SITE_URL . "/manual.php$q\n\n"
        . "Vill ni fortsätta efter provperioden? Svara på det här mejlet så skickar vi en faktura och en licenskod.\n\n"
        . "Har du frågor? Svara på mejlet, så hjälper vi till.\n\n"
        . "Vänliga hälsningar\nMontrika\n",
        "Hi {$a['name']}!\n\n"
        . "Welcome to Montrika! The trial for {$a['company']} has started and runs until {$a['trial_end']}. Everything is included.\n\n"
        . "Get started:\n"
        . "1. Download Montrika under My account: " . SITE_URL . "/konto.php$q\n"
        . "2. Install on the server first, then on the laptops. My account shows the order.\n"
        . "3. The manual shows step by step how to set everything up: " . SITE_URL . "/manual.php$q\n\n"
        . "Want to continue after the trial? Reply to this email and we will send an invoice and a licence code.\n\n"
        . "Questions? Reply to this email and we will help.\n\n"
        . "Kind regards\nMontrika\n");
    // Tre steg som på Mitt konto: gula nummer, vit rubrik, grå text
    $manual = SITE_URL . "/manual.php$q";
    $steps = '';
    foreach ([
        [tr('Ladda ned', 'Download'), h(tr('Installationsfilen finns under Mitt konto.', 'The installer is under My account.'))],
        [tr('Servern först', 'The server first'), h(tr('Installera på servern, sedan på laptoparna. Mitt konto visar ordningen.',
                                                       'Install on the server, then on the laptops. My account shows the order.'))],
        [tr('Följ manualen', 'Follow the manual'), h(tr('Manualen visar steg för steg hur du sätter upp allt.', 'The manual shows step by step how to set everything up.'))
            . ' <a href="' . h($manual) . '" style="color:#ffffff;font-weight:700">' . h(tr('Öppna manualen', 'Open the manual')) . '</a>'],
    ] as $i => $s) {
        $steps .= '<tr><td valign="top" width="40" style="padding:14px 0;border-top:1px solid #333333;font-family:Consolas,Menlo,monospace;font-size:15px;font-weight:700;color:#ffc400">0' . ($i + 1) . '</td>'
            . '<td style="padding:14px 0;border-top:1px solid #333333"><b style="color:#ffffff">' . h($s[0]) . '</b><br>' . $s[1] . '</td></tr>';
    }
    $html = mail_html($EN,
        tr("Provperioden för {$a['company']} har startat och gäller till {$a['trial_end']}.", "The trial for {$a['company']} has started and runs until {$a['trial_end']}."),
        tr('Provperioden har startat', 'Your trial has started'),
        tr('Välkommen till Montrika', 'Welcome to Montrika'),
        '<p style="margin:0 0 14px">' . h(tr("Hej {$a['name']}!", "Hi {$a['name']}!")) . '</p>'
        . '<p style="margin:0">' . h(tr("Provperioden för {$a['company']} har startat och gäller till", "The trial for {$a['company']} has started and runs until"))
        . ' <b style="color:#ffffff">' . h($a['trial_end']) . '</b>. ' . h(tr('Allt ingår.', 'Everything is included.')) . '</p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:24px 0 0;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#cccccc">'
        . $steps . '</table>',
        [tr('Gå till Mitt konto', 'Go to My account'), SITE_URL . "/konto.php$q"],
        '<p style="margin:22px 0 0">' . h(tr('Vill ni fortsätta efter provperioden? Svara på det här mejlet, så skickar vi en faktura och en licenskod. Har du frågor? Svara på mejlet, så hjälper vi till.',
                                            'Want to continue after the trial? Reply to this email and we will send an invoice and a licence code. Questions? Reply to this email and we will help.')) . '</p>');
    return send_mail($a['email'], tr('Välkommen till Montrika', 'Welcome to Montrika'), $body, '', $html);
}

// Länken i bekräftelsemejlet: bekräftar adressen, startar provperioden och loggar in. Returnerar ett felmeddelande annars.
function verify($id, $token) {
    $hash = hash('sha256', $token);
    $now = date('Y-m-d H:i');
    $account = with_accounts(function (&$data) use ($id, $hash, $now) {
        foreach ($data['accounts'] as &$a) {
            if ($a['id'] === $id && !is_verified($a) && hash_equals($a['verify_hash'], $hash) && $a['verify_until'] >= $now) {
                unset($a['verify_hash'], $a['verify_until']);
                $a['trial_end'] = date('Y-m-d', strtotime('+' . TRIAL_DAYS . ' days'));  // provperioden räknas från bekräftelsen
                return $a;
            }
        }
        return null;
    });
    if ($account) {
        send_welcome($account);
        send_mail(NOTIFY_TO, 'Nytt konto: ' . $account['company'],
            "Ett nytt konto har bekräftats på montrika.se\n\nFöretag: {$account['company']}\nNamn: {$account['name']}\nE-post: {$account['email']}\n\n"
            . "Se alla konton: " . SITE_URL . "/admin.php\n", $account['email']);
        log_in('account_id', $account['id']);
        redirect($GLOBALS['SELF']);
    }
    $existing = find_account($id);
    if ($existing && is_verified($existing)) {
        redirect($GLOBALS['SELF']);  // redan bekräftad (länken klickad en gång till)
    }
    return tr('Länken fungerar inte eller är för gammal. Logga in så kan du få ett nytt mejl.',
              'The link does not work or is too old. Log in to get a new email.');
}

// Knappen "Skicka mejlet igen" på Mitt konto: ny länk (den gamla slutar gälla).
function resend() {
    $account = empty($_SESSION['account_id']) ? null : find_account($_SESSION['account_id']);
    if (!$account || is_verified($account)) {
        redirect($GLOBALS['SELF']);
    }
    if (too_many('bekrafta-igen', 3, 3600)) {
        return tr('Du har skickat mejlet för många gånger. Försök igen om en timme.', 'You have sent the email too many times. Try again in an hour.');
    }
    $token = bin2hex(random_bytes(16));
    with_accounts(function (&$data) use ($account, $token) {
        foreach ($data['accounts'] as &$a) {
            if ($a['id'] === $account['id']) {
                $a = verify_fields($token) + $a;
            }
        }
    });
    $_SESSION['sent'] = send_verify($account, $token) ? 'ok' : 'fail';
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
    $facts = [[tr('Status', 'Status'), '<b class="st-' . h($status) . '">' . h(STATUS_NAMES[$status][$EN ? 1 : 0]) . '</b>']];
    if ($licensed) {
        $facts[] = [tr('Licensen gäller till', 'Licence valid until'), '<b class="mono">' . h($account['license_until']) . '</b>'];
    } elseif ($status !== 'unverified') {  // obekräftat: provperioden har inte startat
        $facts[] = [tr('Provperioden slutar', 'Trial ends'), '<b class="mono">' . h($account['trial_end']) . '</b>'];
    }
    $facts[] = [tr('Kontaktperson', 'Contact'), '<b>' . h($account['name']) . '</b>'];
    $facts[] = [tr('E-post', 'Email'), '<b>' . h($account['email']) . '</b>'];
    if ($account['plan'] !== '') {
        $facts[] = [tr('Paket', 'Plan'), '<b>' . h($account['plan']) . '</b>'];
    }
    echo '<span class="eyebrow">' . tr('Mitt konto', 'My account') . '</span><h1>' . h($account['company']) . '</h1><div class="acc-facts">';
    foreach ($facts as $f) {
        echo "<div><span>{$f[0]}</span>{$f[1]}</div>";
    }
    echo '</div>';
    if ($error !== '') {
        echo '<div class="notice">' . h($error) . '</div>';
    }
    if (isset($_SESSION['sent'])) {  // svaret på "Skicka mejlet igen", eller att bekräftelsemejlet inte gick att skicka
        echo $_SESSION['sent'] === 'ok'
            ? '<div class="notice ok">' . tr('Mejlet är skickat.', 'The email has been sent.') . '</div>'
            : '<div class="notice">' . tr('Mejlet kunde inte skickas. Försök igen om en stund eller mejla info@montrika.se.',
                                         'The email could not be sent. Try again shortly or email info@montrika.se.') . '</div>';
        unset($_SESSION['sent']);
    }

    // Ladda ned och installera: ordningen (servern först) och Windows varningar ska vara omöjliga att missa
    echo '<section class="acc-block"><h2>' . tr('Ladda ned och installera', 'Download and install') . '</h2>';
    $url = setting('download_url');
    if ($status === 'unverified') {
        // Nedladdningen visas först när e-postadressen är bekräftad
        echo '<p class="acc-lead">' . tr('Bekräfta din e-postadress först. Vi har skickat ett mejl till <b>' . h($account['email']) . '</b>. Klicka på länken i mejlet, så startar provperioden och nedladdningen visas här.',
                'Confirm your email address first. We have sent an email to <b>' . h($account['email']) . '</b>. Click the link in the email to start the trial, and the download will appear here.') . '</p>'
            . '<form method="post" action="konto.php" class="inline">' . $LANG_FIELD
            . '<input type="hidden" name="action" value="resend"><input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'
            . '<button class="btn outline" type="submit">' . tr('Skicka mejlet igen', 'Send the email again') . '</button></form>'
            . '<p class="privacy">' . tr('Kom inget mejl? Titta i skräpposten.', 'No email? Check your spam folder.') . '</p>';
    } elseif ($url !== '') {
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

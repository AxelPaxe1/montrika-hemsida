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
    $rows = [
        [tr('Företag', 'Company'), h($account['company'])],
        [tr('Kontaktperson', 'Contact'), h($account['name'])],
        [tr('E-post', 'Email'), h($account['email'])],
        [tr('Status', 'Status'), '<b>' . h(STATUS_NAMES[$status][$EN ? 1 : 0]) . '</b>'],
        $licensed ? [tr('Licensen gäller till', 'Licence valid until'), h($account['license_until'])]
                  : [tr('Provperioden slutar', 'Trial ends'), h($account['trial_end'])],
    ];
    if ($account['plan'] !== '') {
        $rows[] = [tr('Paket', 'Plan'), h($account['plan'])];
    }
    echo '<h1>' . tr('Mitt konto', 'My account') . '</h1><table class="facts">';
    foreach ($rows as $r) {
        echo "<tr><th>{$r[0]}</th><td>{$r[1]}</td></tr>";
    }
    echo '</table>';

    echo '<h2>' . tr('Manual', 'Manual') . '</h2><p>' . tr('Hur man gör allt i Montrika, steg för steg.', 'How to do everything in Montrika, step by step.')
        . '</p><p><a class="btn outline" href="manual.php' . ($EN ? '?lang=en' : '') . '">' . tr('Öppna manualen', 'Open the manual') . '</a></p>';

    echo '<h2>' . tr('Ladda ned Montrika', 'Download Montrika') . '</h2>';
    $url = setting('download_url');
    if ($url !== '') {
        echo '<p><a class="btn" href="' . h($url) . '">' . tr('Ladda ned Montrika för Windows', 'Download Montrika for Windows') . '</a></p>'
            . '<ol><li>' . tr('Installera på datorn som ska vara server och välj att den ska vara server.', 'Install on the computer that will be the server and choose to make it the server.') . '</li>'
            . '<li>' . tr('Logga in och lägg upp arbetsuppgifterna i admin.', 'Log in and add the work tasks in admin.') . '</li>'
            . '<li>' . tr('Anslut mobilerna med QR-koden under "Anslut Montrika Go".', 'Connect the phones with the QR code under "Connect Montrika Go".') . '</li></ol>';
    } else {
        echo '<p>' . tr('Nedladdningen är inte öppen än. Vi mejlar dig när den finns.', 'The download is not open yet. We will email you when it is.') . '</p>';
    }

    echo '<h2>' . tr('Licens', 'Licence') . '</h2><p>';
    if ($licensed) {
        echo tr('Ni har en licens till och med ' . h($account['license_until']) . '. Licenskoden ligger på IT-sidan i Montrika. Vill ni förlänga eller byta paket, mejla <a href="mailto:info@montrika.se">info@montrika.se</a>.',
                'You have a licence until ' . h($account['license_until']) . '. The licence code is on the IT page in Montrika. To renew or change plan, email <a href="mailto:info@montrika.se">info@montrika.se</a>.');
    } else {
        echo tr('Provperioden är ' . TRIAL_DAYS . ' dagar med allt. Vill ni fortsätta efter det, mejla <a href="mailto:info@montrika.se">info@montrika.se</a> så skickar vi en faktura och en licenskod som ni lägger in på IT-sidan i Montrika.',
                'The trial is ' . TRIAL_DAYS . ' days with everything included. To continue after that, email <a href="mailto:info@montrika.se">info@montrika.se</a> and we will send an invoice and a licence code that you enter on the IT page in Montrika.');
    }
    echo '</p>';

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

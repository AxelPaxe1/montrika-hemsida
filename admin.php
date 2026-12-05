<?php
// admin.php – din översikt över kundernas konton (bara för dig, inte för kunderna).
// Logga in med 'admin_password' ur inställningsfilen (se inc/bas.php). Finns inget sådant lösenord går sidan inte att använda.
// Här ser du alla konton och deras status, och sätter licensens slutdatum, paket, provperiodens slut och en anteckning
// när en kund har köpt (licenskoden skapar du med verktyg/skapa_licens.py i Montrika-repot).

require __DIR__ . '/inc/bas.php';

start_session();
$error = '';
$message = '';

// ---------------------------------------------------------------------------
// Formulären
// ---------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    if (!same_site_post()) {
        $error = 'Formuläret kom inte från montrika.se.';
    } elseif ($action === 'login') {
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
        $right = setting('admin_password');
        if (too_many('admin', 5, 900)) {
            $error = 'För många försök. Vänta en kvart.';
        } elseif ($right === '' || !hash_equals($right, $password)) {
            $error = $right === '' ? "Inget admin-lösenord är satt. Lägg till 'admin_password' i inställningsfilen (se inc/bas.php)."
                                   : 'Fel lösenord.';
        } else {
            log_in('admin', true);
            redirect('admin.php');
        }
    } elseif (empty($_SESSION['admin']) || !csrf_ok()) {
        $error = 'Logga in igen.';
    } elseif ($action === 'logout') {
        log_out();
        redirect('admin.php');
    } elseif ($action === 'save' || $action === 'delete') {
        $id = (int) (isset($_POST['id']) ? $_POST['id'] : 0);
        $error = $action === 'save' ? save_account($id) : delete_account($id);
        if ($error === '') {
            redirect('admin.php?sparat=' . $id);
        }
    }
}

function valid_date($text) {
    return $text === '' || (preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) && strtotime($text) !== false);
}

function save_account($id) {
    $license = field('license_until', 10);
    $trial = field('trial_end', 10);
    if (!valid_date($license) || !valid_date($trial) || $trial === '') {
        return 'Skriv datum som ÅÅÅÅ-MM-DD (provperiodens slut måste finnas).';
    }
    $plan = field('plan', 50);
    $note = mb_substr(trim(isset($_POST['note']) ? (string) $_POST['note'] : ''), 0, 2000);
    $found = with_accounts(function (&$data) use ($id, $license, $trial, $plan, $note) {
        foreach ($data['accounts'] as &$a) {
            if ($a['id'] === $id) {
                $a['license_until'] = $license;
                $a['trial_end'] = $trial;
                $a['plan'] = $plan;
                $a['note'] = $note;
                return true;
            }
        }
        return false;
    });
    return $found ? '' : 'Kontot finns inte.';
}

function delete_account($id) {
    if (empty($_POST['confirm'])) {
        return 'Kryssa i rutan för att bekräfta att kontot ska tas bort.';
    }
    with_accounts(function (&$data) use ($id) {
        $data['accounts'] = array_values(array_filter($data['accounts'], function ($a) use ($id) {
            return $a['id'] !== $id;
        }));
    });
    return '';
}

// ---------------------------------------------------------------------------
// Sidan
// ---------------------------------------------------------------------------
page_start('Konton');

if (empty($_SESSION['admin'])) {
    echo '<h1>Konton</h1>';
    if ($error !== '') {
        echo '<div class="notice">' . h($error) . '</div>';
    }
    echo '<form method="post" action="admin.php" class="narrow"><input type="hidden" name="action" value="login">'
        . '<h3>Logga in</h3>'
        . '<div class="field"><label for="pw">Admin-lösenord</label><input type="password" id="pw" name="password" required autocomplete="current-password"></div>'
        . '<button class="btn" type="submit">Logga in</button></form>';
    page_end();
    exit;
}

try {
    $accounts = with_accounts()['accounts'];
} catch (Exception $e) {
    error_log('admin.php: ' . $e->getMessage());
    $accounts = [];
    $error = 'Kontona kunde inte läsas: ' . $e->getMessage();
}
usort($accounts, function ($a, $b) {
    return strcmp($b['created'], $a['created']);  // nyast först
});

$csrf = h(csrf_token());
$counts = array_fill_keys(array_keys(STATUS_NAMES), 0);
foreach ($accounts as $a) {
    $counts[account_status($a)]++;
}

echo '<div class="admin-head"><h1>Konton</h1><form method="post" action="admin.php" class="inline">'
    . '<input type="hidden" name="action" value="logout"><input type="hidden" name="csrf" value="' . $csrf . '">'
    . '<button class="btn outline" type="submit">Logga ut</button></form></div>';
if ($error !== '') {
    echo '<div class="notice">' . h($error) . '</div>';
}
if (isset($_GET['sparat'])) {
    echo '<div class="notice ok">Sparat.</div>';
}
echo '<p>' . count($accounts) . (count($accounts) === 1 ? ' konto' : ' konton');
foreach ($counts as $status => $n) {
    if ($n) {
        echo ' · ' . h(STATUS_NAMES[$status][0]) . ': ' . $n;
    }
}
echo '</p>';
if (setting('password') === '') {
    echo '<div class="notice">Inget SMTP-lösenord i inställningsfilen: du får inga mejl om nya konton.</div>';
}

echo '<table class="accounts"><tr><th>Företag</th><th>Kontakt</th><th>Status</th><th>Slutar</th><th>Skapat</th><th>Senast inloggad</th></tr>';
foreach ($accounts as $a) {
    $status = account_status($a);
    $end = $a['license_until'] !== '' ? $a['license_until'] : $a['trial_end'];
    echo '<tr class="st-' . $status . '"><td><b>' . h($a['company']) . '</b>' . ($a['plan'] !== '' ? ' (' . h($a['plan']) . ')' : '') . '</td>'
        . '<td>' . h($a['name']) . '<br><a href="mailto:' . h($a['email']) . '">' . h($a['email']) . '</a></td>'
        . '<td>' . h(STATUS_NAMES[$status][0]) . '</td><td>' . h($end) . '</td>'
        . '<td>' . h($a['created']) . '</td><td>' . h($a['last_login']) . '</td></tr>'
        . '<tr class="edit"><td colspan="6"><details' . (isset($_GET['sparat']) && (int) $_GET['sparat'] === $a['id'] ? ' open' : '') . '><summary>Ändra</summary>'
        . '<form method="post" action="admin.php" class="edit-form"><input type="hidden" name="csrf" value="' . $csrf . '">'
        . '<input type="hidden" name="id" value="' . $a['id'] . '">'
        . '<div class="field"><label>Licensen gäller till (tomt = ingen licens)</label><input type="text" name="license_until" value="' . h($a['license_until']) . '" placeholder="ÅÅÅÅ-MM-DD"></div>'
        . '<div class="field"><label>Paket</label><input type="text" name="plan" value="' . h($a['plan']) . '"></div>'
        . '<div class="field"><label>Provperioden slutar</label><input type="text" name="trial_end" value="' . h($a['trial_end']) . '" placeholder="ÅÅÅÅ-MM-DD"></div>'
        . '<div class="field wide"><label>Anteckning (syns bara här)</label><textarea name="note" rows="3">' . h($a['note']) . '</textarea></div>'
        . '<button class="btn" type="submit" name="action" value="save">Spara</button>'
        . '<label class="consent"><input type="checkbox" name="confirm" value="1"><span>Ta bort kontot för gott (t.ex. när kunden ber om det)</span></label>'
        . '<button class="btn outline" type="submit" name="action" value="delete">Ta bort</button>'
        . '</form></details></td></tr>';
}
echo '</table>';
if (!$accounts) {
    echo '<p>Inga konton än.</p>';
}
page_end();

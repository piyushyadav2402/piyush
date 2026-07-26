<?php
// admin.php — edit portfolio content (data/portfolio.json) + upload resume.pdf
// Auth is file-based (no database): password hash in data/admin.json,
// reset codes in data/reset.json, SMTP settings in data/mail.json.
session_start();

const ADMIN_EMAIL = 'piyushyadav2497@gmail.com'; // reset codes only ever go here

$DATA_FILE  = __DIR__ . '/data/portfolio.json';
$ADMIN_FILE = __DIR__ . '/data/admin.json';
$RESET_FILE = __DIR__ . '/data/reset.json';
$MAIL_FILE  = __DIR__ . '/data/mail.json';
$LOCK_FILE  = __DIR__ . '/data/lockout.json';
$msg = ''; $err = ''; $showReset = false;

// fail2ban-style login protection: 5 failed passwords within 10 min => 15-min IP ban
const F2B_MAXRETRY = 5;
const F2B_FINDTIME = 600;
const F2B_BANTIME  = 900;

function f2b_load() {
    global $LOCK_FILE;
    $j = file_exists($LOCK_FILE) ? json_decode(file_get_contents($LOCK_FILE), true) : [];
    // purge expired bans and stale strike windows
    foreach ($j as $ip => $rec) {
        if (($rec['until'] ?? 0) < time() && time() - ($rec['first'] ?? 0) > F2B_FINDTIME) unset($j[$ip]);
    }
    return $j ?: [];
}
function f2b_save($j) { global $LOCK_FILE; file_put_contents($LOCK_FILE, json_encode($j), LOCK_EX); }
function f2b_banned_for(): int {  // seconds remaining, 0 = not banned
    $j = f2b_load();
    $rec = $j[$_SERVER['REMOTE_ADDR']] ?? null;
    return $rec && ($rec['until'] ?? 0) > time() ? $rec['until'] - time() : 0;
}
function f2b_strike() {
    $j = f2b_load();
    $ip = $_SERVER['REMOTE_ADDR'];
    $rec = $j[$ip] ?? ['fails' => 0, 'first' => time(), 'until' => 0];
    if (time() - $rec['first'] > F2B_FINDTIME) { $rec = ['fails' => 0, 'first' => time(), 'until' => 0]; }
    $rec['fails']++;
    if ($rec['fails'] >= F2B_MAXRETRY) $rec['until'] = time() + F2B_BANTIME;
    $j[$ip] = $rec;
    f2b_save($j);
    return $rec;
}
function f2b_clear() {
    $j = f2b_load();
    unset($j[$_SERVER['REMOTE_ADDR']]);
    f2b_save($j);
}

// minimal SMTP client (STARTTLS 587 / SSL 465) so localhost can send via Gmail app password
function smtp_send(array $cfg, string $to, string $subject, string $body) {
    $port = (int)($cfg['port'] ?? 587);
    $ssl  = $port === 465;
    $fp = @stream_socket_client(($ssl ? 'ssl://' : 'tcp://') . $cfg['host'] . ':' . $port, $en, $es, 12);
    if (!$fp) return "connect failed: $es";
    stream_set_timeout($fp, 12);
    $read = function () use ($fp) {
        $s = '';
        while ($l = fgets($fp, 515)) { $s .= $l; if (strlen($l) < 4 || $l[3] === ' ') break; }
        return $s;
    };
    $cmd = function ($c) use ($fp, $read) { fwrite($fp, $c . "\r\n"); return $read(); };
    $read();
    $cmd('EHLO localhost');
    if (!$ssl) {
        if (strpos($cmd('STARTTLS'), '220') !== 0) return 'server refused STARTTLS';
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) return 'TLS handshake failed';
        $cmd('EHLO localhost');
    }
    $cmd('AUTH LOGIN');
    $cmd(base64_encode($cfg['user']));
    if (strpos($cmd(base64_encode($cfg['pass'])), '235') !== 0) return 'authentication failed — check username / app password';
    $cmd('MAIL FROM:<' . $cfg['user'] . '>');
    if (strpos($cmd('RCPT TO:<' . $to . '>'), '250') !== 0) return 'recipient refused';
    $cmd('DATA');
    $from = ($cfg['from'] ?? 'Portfolio Admin') . ' <' . $cfg['user'] . '>';
    $data = "From: $from\r\nTo: <$to>\r\nSubject: $subject\r\n" .
            "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n$body";
    if (strpos($cmd($data . "\r\n."), '250') !== 0) return 'message rejected';
    $cmd('QUIT');
    fclose($fp);
    return true;
}

// send to the fixed admin address; SMTP config if present, PHP mail() as fallback
function send_admin_mail(string $subject, string $body) {
    global $MAIL_FILE;
    if (file_exists($MAIL_FILE)) {
        $cfg = json_decode(file_get_contents($MAIL_FILE), true);
        if (!empty($cfg['host']) && !empty($cfg['user']) && !empty($cfg['pass'])) {
            return smtp_send($cfg, ADMIN_EMAIL, $subject, $body);
        }
    }
    return @mail(ADMIN_EMAIL, $subject, $body) ? true
        : 'no email transport — open "Email / SMTP settings" in the admin panel and add a Gmail app password';
}

if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
$csrfOk = fn() => hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '');
$loggedIn = !empty($_SESSION['admin_ok']);
$hasAccount = file_exists($ADMIN_FILE);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'setup' && !$hasAccount) {
        if (!$csrfOk()) { $err = 'Session expired — try again.'; }
        elseif (strlen($_POST['password'] ?? '') < 6) { $err = 'Password must be at least 6 characters.'; }
        elseif ($_POST['password'] !== ($_POST['password2'] ?? '')) { $err = 'Passwords do not match.'; }
        else {
            file_put_contents($ADMIN_FILE, json_encode(['hash' => password_hash($_POST['password'], PASSWORD_DEFAULT)]), LOCK_EX);
            $_SESSION['admin_ok'] = true;
            $loggedIn = true; $hasAccount = true;
            $msg = 'Admin password created — you are logged in.';
        }
    }

    if ($action === 'login' && $hasAccount) {
        $stored = json_decode(file_get_contents($ADMIN_FILE), true);
        $banLeft = f2b_banned_for();
        if ($banLeft > 0) {
            $err = '⛔ Too many failed attempts — your IP is banned for ' . ceil($banLeft / 60) . ' more minute(s). (fail2ban rule: 5 strikes = 15-min ban)';
        }
        elseif (!$csrfOk()) { $err = 'Session expired — try again.'; }
        elseif (password_verify($_POST['password'] ?? '', $stored['hash'] ?? '')) {
            f2b_clear();
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
            $_SESSION['admin_ok'] = true;
            $loggedIn = true;
        } else {
            $rec = f2b_strike();
            $left = F2B_MAXRETRY - $rec['fails'];
            $err = $left > 0
                ? 'Wrong password — ' . $left . ' attempt(s) left before your IP is banned for 15 minutes.'
                : '⛔ Wrong password — your IP is now banned for 15 minutes (fail2ban style).';
            sleep(1);
        }
    }

    if ($action === 'logout') {
        session_destroy();
        header('Location: admin.php'); exit;
    }

    // "forgot password" — email a 6-digit code to ADMIN_EMAIL (never to user input)
    if ($action === 'forgot' && $hasAccount) {
        $pending = file_exists($RESET_FILE) ? json_decode(file_get_contents($RESET_FILE), true) : null;
        if (!$csrfOk()) { $err = 'Session expired — try again.'; }
        elseif ($pending && time() - ($pending['created'] ?? 0) < 60) {
            $err = 'A code was sent less than a minute ago — check ' . ADMIN_EMAIL . ' (and spam).';
            $showReset = true;
        } else {
            $code = (string) random_int(100000, 999999);
            file_put_contents($RESET_FILE, json_encode([
                'hash' => password_hash($code, PASSWORD_DEFAULT),
                'exp' => time() + 900, 'created' => time(), 'tries' => 0,
            ]), LOCK_EX);
            $sent = send_admin_mail('Portfolio admin — password reset code',
                "Your admin password reset code is: $code\n\nIt is valid for 15 minutes. " .
                "If you did not request this, you can ignore this email.\n\n— localhost/Piyush admin");
            if ($sent === true) {
                $msg = 'Reset code sent to ' . ADMIN_EMAIL . ' — enter it below with your new password.';
                $showReset = true;
            } else {
                unlink($RESET_FILE); // failed to send → code is unusable, don't leave it pending
                $err = 'Could not send email: ' . $sent;
            }
        }
    }

    // redeem the emailed code → set a new password
    if ($action === 'reset' && $hasAccount) {
        $pending = file_exists($RESET_FILE) ? json_decode(file_get_contents($RESET_FILE), true) : null;
        $showReset = true;
        if (!$csrfOk()) { $err = 'Session expired — try again.'; }
        elseif (!$pending || time() > $pending['exp']) { $err = 'No valid code pending — request a new one.'; $showReset = false; @unlink($RESET_FILE); }
        elseif ($pending['tries'] >= 5) { $err = 'Too many wrong attempts — request a new code.'; $showReset = false; unlink($RESET_FILE); }
        elseif (strlen($_POST['password'] ?? '') < 6) { $err = 'New password must be at least 6 characters.'; }
        elseif ($_POST['password'] !== ($_POST['password2'] ?? '')) { $err = 'Passwords do not match.'; }
        elseif (!password_verify(trim($_POST['code'] ?? ''), $pending['hash'])) {
            $pending['tries']++;
            file_put_contents($RESET_FILE, json_encode($pending), LOCK_EX);
            $err = 'Wrong code (' . (5 - $pending['tries']) . ' attempts left).';
            sleep(1);
        } else {
            file_put_contents($ADMIN_FILE, json_encode(['hash' => password_hash($_POST['password'], PASSWORD_DEFAULT)]), LOCK_EX);
            unlink($RESET_FILE);
            $msg = 'Password reset — log in with your new password.';
            $showReset = false;
        }
    }

    if ($action === 'save' && $loggedIn) {
        if (!$csrfOk()) { $err = 'Session expired — reload and try again.'; }
        else {
            $data = json_decode($_POST['data'] ?? '', true);
            $required = ['profile', 'stats', 'facts', 'skills', 'experience', 'projects', 'education', 'languages', 'interests', 'contact'];
            if (!is_array($data) || array_diff($required, array_keys($data))) {
                $err = 'Invalid data — nothing was saved.';
            } else {
                copy($DATA_FILE, $DATA_FILE . '.bak'); // keep one backup of the previous version
                file_put_contents($DATA_FILE, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
                $msg = 'Saved. The site is updated — refresh localhost/Piyush to see it.';
            }
        }
    }

    if ($action === 'upload' && $loggedIn) {
        if (!$csrfOk()) { $err = 'Session expired — reload and try again.'; }
        elseif (empty($_FILES['resume']['tmp_name'])) { $err = 'No file selected.'; }
        elseif ($_FILES['resume']['size'] > 10 * 1024 * 1024) { $err = 'File too large (max 10 MB).'; }
        else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['resume']['tmp_name']);
            if ($mime !== 'application/pdf') { $err = 'Only PDF files are accepted.'; }
            else {
                copy(__DIR__ . '/resume.pdf', __DIR__ . '/resume.pdf.bak');
                move_uploaded_file($_FILES['resume']['tmp_name'], __DIR__ . '/resume.pdf');
                $msg = 'Resume replaced — the Download Resume buttons now serve the new PDF.';
            }
        }
    }

    if ($action === 'mailcfg' && $loggedIn) {
        if (!$csrfOk()) { $err = 'Session expired — try again.'; }
        else {
            $old = file_exists($MAIL_FILE) ? json_decode(file_get_contents($MAIL_FILE), true) : [];
            $cfg = [
                'host' => trim($_POST['host'] ?? ''),
                'port' => (int)($_POST['port'] ?? 587),
                'user' => trim($_POST['user'] ?? ''),
                // blank password field keeps the previously saved one
                'pass' => ($_POST['pass'] ?? '') !== '' ? $_POST['pass'] : ($old['pass'] ?? ''),
                'from' => trim($_POST['from'] ?? 'Portfolio Admin'),
            ];
            file_put_contents($MAIL_FILE, json_encode($cfg, JSON_PRETTY_PRINT), LOCK_EX);
            $msg = 'Email settings saved. Use "Send test email" to verify.';
        }
    }

    if ($action === 'mailtest' && $loggedIn) {
        if (!$csrfOk()) { $err = 'Session expired — try again.'; }
        else {
            $sent = send_admin_mail('Portfolio admin — test email',
                "This is a test email from your portfolio admin panel (localhost/Piyush).\n" .
                "If you are reading this, password-reset emails will work too.");
            if ($sent === true) $msg = 'Test email sent to ' . ADMIN_EMAIL . ' — check your inbox.';
            else $err = 'Test failed: ' . $sent;
        }
    }

    if ($action === 'passwd' && $loggedIn) {
        if (!$csrfOk()) { $err = 'Session expired — try again.'; }
        elseif (strlen($_POST['password'] ?? '') < 6) { $err = 'New password must be at least 6 characters.'; }
        else {
            file_put_contents($ADMIN_FILE, json_encode(['hash' => password_hash($_POST['password'], PASSWORD_DEFAULT)]), LOCK_EX);
            $msg = 'Password changed.';
        }
    }
}

$D = json_decode(file_get_contents($DATA_FILE), true);
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin — Portfolio Editor</title>
<meta name="robots" content="noindex, nofollow">
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=3">
<link rel="stylesheet" href="assets/css/admin.css?v=1">
</head>
<body class="admin-body">

<nav class="nav">
  <div class="nav-inner">
    <a href="index.php" class="nav-logo"><span class="prompt-sign">root@piyush</span>:~# nano portfolio.json</a>
    <?php if ($loggedIn): ?>
    <form method="post" class="inline-form">
      <input type="hidden" name="action" value="logout">
      <button class="btn btn-ghost btn-sm" type="submit">logout</button>
    </form>
    <?php endif; ?>
  </div>
</nav>

<div class="admin-wrap">
<?php if ($msg): ?><div class="flash flash-ok"><?= e($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="flash flash-err"><?= e($err) ?></div><?php endif; ?>

<?php if (!$loggedIn): ?>
  <div class="card auth-card">
    <?php if (!$hasAccount): ?>
      <h2>⚙ First-time setup</h2>
      <p class="t-mut-p">Create an admin password. You'll use it to edit the portfolio from now on.</p>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="setup">
        <label>New password <input type="password" name="password" required minlength="6" autocomplete="new-password"></label>
        <label>Repeat password <input type="password" name="password2" required minlength="6" autocomplete="new-password"></label>
        <button class="btn btn-primary" type="submit">Create &amp; log in</button>
      </form>
    <?php elseif ($showReset): ?>
      <h2>📧 Reset password</h2>
      <p class="t-mut-p">Enter the 6-digit code sent to <b><?= e(ADMIN_EMAIL) ?></b> and choose a new password.
      The code is valid for 15 minutes.</p>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="reset">
        <label>Reset code <input type="text" name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" autofocus></label>
        <label>New password <input type="password" name="password" required minlength="6" autocomplete="new-password"></label>
        <label>Repeat new password <input type="password" name="password2" required minlength="6" autocomplete="new-password"></label>
        <button class="btn btn-primary" type="submit">Set new password</button>
      </form>
      <form method="post" class="auth-alt">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="forgot">
        <button class="btn-link" type="submit">Send a new code</button>
      </form>
    <?php else: ?>
      <h2>🔐 Admin login</h2>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="login">
        <label>Password <input type="password" name="password" required autocomplete="current-password" autofocus></label>
        <button class="btn btn-primary" type="submit">Log in</button>
      </form>
      <form method="post" class="auth-alt">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input type="hidden" name="action" value="forgot">
        <button class="btn-link" type="submit">Forgot password? Email a reset code to <?= e(ADMIN_EMAIL) ?></button>
      </form>
    <?php endif; ?>
  </div>

<?php else: ?>

  <div class="admin-head">
    <h1>Portfolio Editor</h1>
    <p class="t-mut-p">Everything on <a href="index.php" target="_blank">the site</a> — hero, stats, about, skills,
    experience, projects, education, contact and the terminal content — is generated from this data. Edit and hit
    <b>Save all changes</b>.</p>
  </div>

  <div id="editor"></div>

  <div class="save-bar">
    <form method="post" id="saveForm">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="data" id="saveData">
      <button class="btn btn-primary btn-lg" type="submit">💾 Save all changes</button>
    </form>
  </div>

  <div class="card admin-side">
    <h3>📊 ATS-friendly resume</h3>
    <p class="t-mut-p">A clean single-column resume built from this same data — standard headings, no graphics or
    tables, so ATS software parses it reliably (your designed Canva PDF scores poorly on structure). Open it,
    hit <b>Print → Save as PDF</b>, then upload the result below as your downloadable resume if you like.</p>
    <a class="btn btn-ghost" href="resume-ats.php" target="_blank">Open ATS resume →</a>
  </div>

  <div class="card admin-side">
    <h3>📄 Replace resume PDF</h3>
    <p class="t-mut-p">Current file: <a href="resume.pdf" target="_blank">resume.pdf</a>. Uploading replaces it
    (previous version kept as resume.pdf.bak).</p>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" value="upload">
      <input type="file" name="resume" accept="application/pdf" required>
      <button class="btn btn-ghost" type="submit">Upload new resume</button>
    </form>
  </div>

  <?php $mailCfg = file_exists($MAIL_FILE) ? json_decode(file_get_contents($MAIL_FILE), true) : []; ?>
  <div class="card admin-side">
    <h3>✉️ Email / SMTP settings <span class="cfg-state"><?= !empty($mailCfg['host']) ? '● configured' : '○ not configured' ?></span></h3>
    <p class="t-mut-p">Needed so "forgot password" can email a reset code to <b><?= e(ADMIN_EMAIL) ?></b> from localhost
    (no database — settings are stored in a local file). For Gmail: keep host <code>smtp.gmail.com</code>, port
    <code>587</code>, your Gmail address as username, and create an <b>App Password</b> at
    Google Account → Security → 2-Step Verification → App passwords. Never use your real Gmail password.</p>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" value="mailcfg">
      <div class="ed-row">
        <div class="grow"><label>SMTP host</label><input type="text" name="host" value="<?= e($mailCfg['host'] ?? 'smtp.gmail.com') ?>"></div>
        <div class="w-md"><label>Port</label><input type="number" name="port" value="<?= e($mailCfg['port'] ?? 587) ?>"></div>
      </div>
      <label>Username (your Gmail address)</label><input type="text" name="user" value="<?= e($mailCfg['user'] ?? ADMIN_EMAIL) ?>">
      <label>App password <?= !empty($mailCfg['pass']) ? '(saved — leave blank to keep)' : '' ?></label>
      <input type="password" name="pass" autocomplete="off" placeholder="<?= !empty($mailCfg['pass']) ? '••••••••••••••••' : 'xxxx xxxx xxxx xxxx' ?>">
      <label>From name</label><input type="text" name="from" value="<?= e($mailCfg['from'] ?? 'Portfolio Admin') ?>">
      <div class="ed-row" style="margin-top:14px">
        <button class="btn btn-ghost" type="submit">Save email settings</button>
      </div>
    </form>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" value="mailtest">
      <button class="btn btn-ghost" type="submit">📨 Send test email to <?= e(ADMIN_EMAIL) ?></button>
    </form>
  </div>

  <div class="card admin-side">
    <h3>🔑 Change admin password</h3>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
      <input type="hidden" name="action" value="passwd">
      <label>New password <input type="password" name="password" required minlength="6" autocomplete="new-password"></label>
      <button class="btn btn-ghost" type="submit">Change password</button>
    </form>
  </div>

  <script>window.PORTFOLIO = <?= json_encode($D, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
  <script src="assets/js/admin.js?v=2"></script>
  <script src="assets/js/ats.js?v=1"></script>
<?php endif; ?>
</div>

</body>
</html>

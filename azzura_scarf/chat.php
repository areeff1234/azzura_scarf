<?php
require_once 'includes/config.php';
header('Content-Type: application/json');
header('Cache-Control: no-cache');

$db     = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ── Auto-create tables ────────────────────────────────────────────────────
$db->exec("CREATE TABLE IF NOT EXISTS chat_sessions (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT DEFAULT NULL,
    session_key   VARCHAR(64) NOT NULL UNIQUE,
    guest_name    VARCHAR(100) DEFAULT 'Pelanggan',
    guest_email   VARCHAR(200) DEFAULT '',
    status        ENUM('open','closed') DEFAULT 'open',
    last_message  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user   (user_id),
    INDEX idx_status (status),
    INDEX idx_key    (session_key)
)");

$db->exec("CREATE TABLE IF NOT EXISTS chat_messages (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    sender     ENUM('user','admin') NOT NULL,
    message    TEXT NOT NULL,
    is_read    TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_session (session_id),
    INDEX idx_read    (is_read)
)");

// ── Helper: get/create session ────────────────────────────────────────────
function getOrCreateSession($db) {
    $key = $_COOKIE['chat_session'] ?? null;

    if ($key) {
        $stmt = $db->prepare("SELECT * FROM chat_sessions WHERE session_key=?");
        $stmt->execute([$key]);
        $sess = $stmt->fetch();
        if ($sess) return $sess;
    }

    // Create new session
    $key     = bin2hex(random_bytes(24));
    $userId  = isLoggedIn() ? $_SESSION['user_id'] : null;
    $name    = 'Pelanggan';
    $email   = '';

    if ($userId) {
        $u = $db->prepare("SELECT name, email FROM users WHERE id=?");
        $u->execute([$userId]);
        $row = $u->fetch();
        if ($row) { $name = $row['name']; $email = $row['email']; }
    }

    $db->prepare("INSERT INTO chat_sessions (user_id,session_key,guest_name,guest_email) VALUES (?,?,?,?)")
       ->execute([$userId, $key, $name, $email]);

    setcookie('chat_session', $key, time() + 60*60*24*30, '/', '', false, true);
    $_COOKIE['chat_session'] = $key;

    $stmt = $db->prepare("SELECT * FROM chat_sessions WHERE session_key=?");
    $stmt->execute([$key]);
    return $stmt->fetch();
}

// ─────────────────────────────────────────────────────────────────────────
// ACTION: init — buat/ambil sesi chat
// ─────────────────────────────────────────────────────────────────────────
if ($action === 'init') {
    $sess = getOrCreateSession($db);

    // Ambil pesan
    $msgs = $db->prepare("SELECT * FROM chat_messages WHERE session_id=? ORDER BY created_at ASC");
    $msgs->execute([$sess['id']]);
    $messages = $msgs->fetchAll();

    // Mark admin messages as read
    $db->prepare("UPDATE chat_messages SET is_read=1 WHERE session_id=? AND sender='admin'")
       ->execute([$sess['id']]);

    echo json_encode(['ok'=>true, 'session'=>$sess, 'messages'=>$messages]);
    exit;
}

// ─────────────────────────────────────────────────────────────────────────
// ACTION: send — kirim pesan dari user
// ─────────────────────────────────────────────────────────────────────────
if ($action === 'send' && $_SERVER['REQUEST_METHOD']==='POST') {
    $msg  = trim($_POST['message'] ?? '');
    $name = sanitize($_POST['guest_name'] ?? '');
    if (!$msg || mb_strlen($msg) > 2000) { echo json_encode(['ok'=>false,'err'=>'Pesan tidak valid']); exit; }

    $sess = getOrCreateSession($db);

    // Update nama guest kalau baru isi
    if ($name && $sess['guest_name'] === 'Pelanggan') {
        $db->prepare("UPDATE chat_sessions SET guest_name=? WHERE id=?")->execute([sanitize($name), $sess['id']]);
    }

    $db->prepare("INSERT INTO chat_messages (session_id,sender,message) VALUES (?,?,?)")
       ->execute([$sess['id'], 'user', $msg]);

    // Update last_message
    $db->prepare("UPDATE chat_sessions SET last_message=NOW(),status='open' WHERE id=?")->execute([$sess['id']]);

    // Return latest messages
    $msgs = $db->prepare("SELECT * FROM chat_messages WHERE session_id=? ORDER BY created_at ASC");
    $msgs->execute([$sess['id']]);
    echo json_encode(['ok'=>true, 'messages'=>$msgs->fetchAll()]);
    exit;
}

// ─────────────────────────────────────────────────────────────────────────
// ACTION: poll — long-poll untuk pesan baru (user side)
// ─────────────────────────────────────────────────────────────────────────
if ($action === 'poll') {
    $sess      = getOrCreateSession($db);
    $lastId    = (int)($_GET['last_id'] ?? 0);

    $msgs = $db->prepare("SELECT * FROM chat_messages WHERE session_id=? AND id>? ORDER BY created_at ASC");
    $msgs->execute([$sess['id'], $lastId]);
    $new = $msgs->fetchAll();

    if (!empty($new)) {
        // Mark admin messages as read
        $db->prepare("UPDATE chat_messages SET is_read=1 WHERE session_id=? AND sender='admin'")
           ->execute([$sess['id']]);
    }

    echo json_encode(['ok'=>true, 'messages'=>$new]);
    exit;
}

// ─────────────────────────────────────────────────────────────────────────
// ACTION: set_info — simpan nama & email guest sebelum chat
// ─────────────────────────────────────────────────────────────────────────
if ($action === 'set_info' && $_SERVER['REQUEST_METHOD']==='POST') {
    $name  = sanitize($_POST['name']  ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $sess  = getOrCreateSession($db);
    $db->prepare("UPDATE chat_sessions SET guest_name=?,guest_email=? WHERE id=?")
       ->execute([$name ?: 'Pelanggan', $email, $sess['id']]);
    echo json_encode(['ok'=>true]);
    exit;
}

echo json_encode(['ok'=>false,'err'=>'Action tidak dikenali']);

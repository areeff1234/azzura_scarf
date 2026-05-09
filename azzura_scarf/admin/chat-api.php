<?php
require_once '../includes/config.php';
if (!isAdmin()) { http_response_code(403); echo json_encode(['ok'=>false]); exit; }
header('Content-Type: application/json');

$db     = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ── List semua sesi ───────────────────────────────────────────────────────
if ($action === 'sessions') {
    $sessions = $db->query("
        SELECT s.*,
            (SELECT COUNT(*) FROM chat_messages WHERE session_id=s.id AND is_read=0 AND sender='user') as unread,
            (SELECT message FROM chat_messages WHERE session_id=s.id ORDER BY id DESC LIMIT 1) as last_msg
        FROM chat_sessions s
        ORDER BY s.last_message DESC
        LIMIT 100
    ")->fetchAll();
    echo json_encode(['ok'=>true, 'sessions'=>$sessions]);
    exit;
}

// ── Pesan dalam sesi ─────────────────────────────────────────────────────
if ($action === 'messages') {
    $sessId = (int)($_GET['session_id'] ?? 0);
    if (!$sessId) { echo json_encode(['ok'=>false]); exit; }

    $lastId = (int)($_GET['last_id'] ?? 0);
    $msgs = $db->prepare("SELECT * FROM chat_messages WHERE session_id=? AND id>? ORDER BY created_at ASC");
    $msgs->execute([$sessId, $lastId]);
    $messages = $msgs->fetchAll();

    // Mark user messages as read
    $db->prepare("UPDATE chat_messages SET is_read=1 WHERE session_id=? AND sender='user' AND is_read=0")
       ->execute([$sessId]);

    // Session info
    $sessInfo = $db->prepare("SELECT * FROM chat_sessions WHERE id=?");
    $sessInfo->execute([$sessId]);

    echo json_encode(['ok'=>true, 'messages'=>$messages, 'session'=>$sessInfo->fetch()]);
    exit;
}

// ── Kirim pesan (admin) ───────────────────────────────────────────────────
if ($action === 'send' && $_SERVER['REQUEST_METHOD']==='POST') {
    $sessId = (int)($_POST['session_id'] ?? 0);
    $msg    = trim($_POST['message'] ?? '');
    if (!$sessId || !$msg || mb_strlen($msg) > 2000) { echo json_encode(['ok'=>false]); exit; }

    $db->prepare("INSERT INTO chat_messages (session_id,sender,message,is_read) VALUES (?,?,?,1)")
       ->execute([$sessId, 'admin', $msg]);

    $db->prepare("UPDATE chat_sessions SET last_message=NOW() WHERE id=?")->execute([$sessId]);

    echo json_encode(['ok'=>true]);
    exit;
}

// ── Toggle status sesi ────────────────────────────────────────────────────
if ($action === 'toggle_status' && $_SERVER['REQUEST_METHOD']==='POST') {
    $sessId = (int)($_POST['session_id'] ?? 0);
    $db->prepare("UPDATE chat_sessions SET status = CASE WHEN status='open' THEN 'closed' ELSE 'open' END WHERE id=?")
       ->execute([$sessId]);
    echo json_encode(['ok'=>true]);
    exit;
}

// ── Total unread (untuk badge) ────────────────────────────────────────────
if ($action === 'unread_count') {
    $count = $db->query("
        SELECT COUNT(*) FROM chat_messages m
        JOIN chat_sessions s ON s.id=m.session_id
        WHERE m.is_read=0 AND m.sender='user'
    ")->fetchColumn();
    echo json_encode(['ok'=>true, 'count'=>(int)$count]);
    exit;
}

echo json_encode(['ok'=>false,'err'=>'Action tidak dikenali']);

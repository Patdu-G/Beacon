<?php
/**
 * BEACON API — shared setup for every endpoint in api/.
 * The mobile app signs in with POST api/login.php and then sends
 *   Authorization: Bearer <token>
 * on every request. All responses are JSON.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/users-data.php';    // initials()
require_once __DIR__ . '/../includes/resident-data.php'; // $incidentTypes, $purokPoints, $hotlines, e(), ...

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // token auth (no cookies), so any origin is fine — needed for Expo web
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

set_exception_handler(function (Throwable $e) {
    error_log('[BEACON API] ' . $e);
    json_out(['error' => 'Something went wrong on the server.'], 500);
});

// ---------- Responses ----------
function json_out(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fail(int $status, string $message, array $fields = []): never
{
    json_out(['error' => $message] + ($fields ? ['fields' => $fields] : []), $status);
}

function require_method(string ...$methods): string
{
    $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($m, $methods, true)) fail(405, 'Method not allowed.');
    return $m;
}

/** JSON body, or form fields for multipart uploads. */
function input(): array
{
    static $data = null;
    if ($data === null) {
        $type = $_SERVER['CONTENT_TYPE'] ?? '';
        $data = str_contains($type, 'application/json') ? (json_decode(file_get_contents('php://input'), true) ?: []) : $_POST;
    }
    return $data;
}

function base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $root  = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
    return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . $root;
}

function iso(?string $datetime): ?string
{
    return $datetime ? date('c', strtotime($datetime)) : null;
}

// ---------- Auth ----------
function bearer_token(): ?string
{
    $headers = function_exists('getallheaders') ? array_change_key_case(getallheaders(), CASE_LOWER) : [];
    $auth = $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    return preg_match('/^Bearer\s+([A-Za-z0-9]{20,})$/', trim($auth), $m) ? $m[1] : null;
}

/** The signed-in user, or a 401. Pass roles to also require one of them (403 otherwise). */
function api_user(string ...$roles): array
{
    static $user = null;
    if ($user === null) {
        $token = bearer_token();
        if (!$token) fail(401, 'Please log in.');
        $st = db()->prepare('SELECT u.* FROM api_tokens t JOIN users u ON u.id = t.user_id
                             WHERE t.token_hash = ? AND t.expires_at > NOW() AND u.account = "verified"');
        $st->execute([hash('sha256', $token)]);
        $user = $st->fetch() ?: null;
        if (!$user) fail(401, 'Your session has ended. Please log in again.');
        db()->prepare('UPDATE api_tokens SET last_used_at = NOW() WHERE token_hash = ?')->execute([hash('sha256', $token)]);
        db()->prepare('UPDATE users SET last_active_at = NOW() WHERE id = ?')->execute([$user['id']]);
    }
    if ($roles && !in_array($user['role'], $roles, true)) fail(403, 'Your account can’t do this.');
    return $user;
}

function user_out(array $u): array
{
    $prefs = json_decode($u['prefs'] ?? '', true) ?: ['sms' => true, 'push' => true, 'advisories' => false];
    return [
        'id' => (int) $u['id'], 'name' => $u['name'], 'initials' => initials($u['name']),
        'email' => $u['email'], 'contact' => $u['contact'], 'role' => $u['role'],
        'position' => $u['position'], 'purok' => $u['purok'],
        'address' => $u['address'], 'emergencyName' => $u['emergency_name'], 'emergencyContact' => $u['emergency_contact'],
        'prefs' => $prefs,
        'onDuty' => (bool) $u['on_duty'], 'dutySince' => iso($u['duty_since']),
    ];
}

// ---------- Incidents ----------
const INCIDENT_SELECT = 'SELECT i.*, r.name AS responder_name, r.position AS responder_position, r.contact AS responder_contact
                         FROM incidents i LEFT JOIN users r ON r.id = i.responder_id';

function find_incident(string $id): ?array
{
    $st = db()->prepare(INCIDENT_SELECT . ' WHERE i.id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function incident_out(array $i): array
{
    global $incidentTypes, $purokPoints;
    $steps = [
        ['key' => 'sent',      'label' => 'Report sent',               'at' => $i['reported_at']],
        ['key' => 'received',  'label' => 'Received by Barangay Wawa', 'at' => $i['reported_at']],
        ['key' => 'responder', 'label' => 'Responder on the way',      'at' => $i['responded_at']],
        ['key' => 'arrived',   'label' => 'Responder arrived',         'at' => $i['arrived_at']],
        ['key' => 'resolved',  'label' => 'Resolved',                  'at' => $i['resolved_at']],
    ];
    return [
        'id' => $i['id'], 'type' => $i['type'], 'typeLabel' => $incidentTypes[$i['type']]['label'],
        'status' => $i['status'], 'purok' => $i['purok'], 'landmark' => $i['landmark'],
        'note' => $i['note'],
        'photoUrl' => $i['photo'] && is_file(__DIR__ . '/../uploads/incidents/' . $i['photo']) ? base_url() . '/uploads/incidents/' . rawurlencode($i['photo']) : null,
        'gps' => $i['lat'] !== null ? ['lat' => (float) $i['lat'], 'lng' => (float) $i['lng'], 'accuracy' => $i['accuracy_m'] !== null ? (int) $i['accuracy_m'] : null] : null,
        'mapPoint' => $purokPoints[$i['purok']] ?? null,
        'reporter' => ['id' => $i['reporter_id'] ? (int) $i['reporter_id'] : null, 'name' => $i['reporter_name'], 'contact' => $i['reporter_contact']],
        'responder' => $i['responder_id'] ? ['id' => (int) $i['responder_id'], 'name' => $i['responder_name'], 'position' => $i['responder_position'], 'contact' => $i['responder_contact']] : null,
        'outcome' => $i['outcome'], 'injuries' => $i['injuries'] === null ? null : (bool) $i['injuries'], 'resolutionNote' => $i['resolution_note'],
        'reportedAt' => iso($i['reported_at']), 'respondedAt' => iso($i['responded_at']),
        'arrivedAt' => iso($i['arrived_at']), 'resolvedAt' => iso($i['resolved_at']),
        'timeline' => array_map(fn($s) => ['key' => $s['key'], 'label' => $s['label'], 'at' => iso($s['at'])], $steps),
    ];
}

/** Residents may only see their own reports; staff and responders see all. */
function can_view_incident(array $user, array $incident): bool
{
    return $user['role'] !== 'resident' || (int) $incident['reporter_id'] === (int) $user['id'];
}

/** Optional photo: JPG, PNG or WebP up to 5 MB, saved as uploads/incidents/<name>.<ext>. Returns the file name or null. */
function save_photo(?array $file, string $name): ?string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) fail(422, 'Choose a photo up to 5 MB.', ['photo' => 'Choose a photo up to 5 MB.']);
    $info = @getimagesize($file['tmp_name']);
    $exts = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($exts[$info[2]])) fail(422, 'The photo must be a JPG, PNG or WebP image.', ['photo' => 'Use a JPG, PNG or WebP image.']);
    $dir = __DIR__ . '/../uploads/incidents/';
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $out = $name . '.' . $exts[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . $out)) fail(500, 'The photo couldn’t be saved.');
    return $out;
}

// ---------- Push notifications (Expo) ----------
/** Send a push to these users' phones. Failures are logged, never shown to the app. */
function push_to(array $userIds, string $title, string $body, array $data = [], bool $urgent = false): void
{
    $userIds = array_values(array_unique(array_map('intval', $userIds)));
    if (!$userIds || !function_exists('curl_init')) return;
    $in = implode(',', array_fill(0, count($userIds), '?'));
    $st = db()->prepare("SELECT token FROM push_tokens WHERE user_id IN ($in)");
    $st->execute($userIds);
    $messages = array_map(fn($t) => [
        'to' => $t, 'title' => $title, 'body' => $body, 'data' => $data,
        'sound' => 'default', 'priority' => $urgent ? 'high' : 'default',
        'channelId' => $urgent ? 'emergency' : 'default',
    ], $st->fetchAll(PDO::FETCH_COLUMN));
    if (!$messages) return;

    $ch = curl_init('https://exp.host/--/api/v2/push/send');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_POSTFIELDS => json_encode($messages),
    ]);
    if (curl_exec($ch) === false) error_log('[BEACON push] ' . curl_error($ch));
    curl_close($ch);
}

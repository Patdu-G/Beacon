<?php
/**
 * BEACON — labels and small helpers shared by every page.
 * Data itself comes from the database (see includes/db.php).
 */

require_once __DIR__ . '/db.php';

date_default_timezone_set('Asia/Manila');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
}

$barangay = 'Barangay Wawa';

// Incident types: label and the soft background behind its icon
$incidentTypes = [
    'fire'     => ['label' => 'Fire',     'iconBg' => 'var(--brand-red-soft)'],
    'medical'  => ['label' => 'Medical',  'iconBg' => 'var(--status-received-soft)'],
    'crime'    => ['label' => 'Crime',    'iconBg' => 'var(--status-received-soft)'],
    'disaster' => ['label' => 'Disaster', 'iconBg' => 'var(--brand-gold-soft)'],
];

$statusLabels = [
    'received'   => 'RECEIVED',
    'responding' => 'RESPONDING',
    'resolved'   => 'RESOLVED',
];

$roles = [
    'admin'     => 'Admin',
    'official'  => 'Official',
    'responder' => 'Responder',
    'resident'  => 'Resident',
];

$outcomes = [
    'on_site'     => 'Resolved on site',
    'turned_over' => 'Turned over to BFP / PNP',
    'false_alarm' => 'False alarm',
];

$genders = ['Male', 'Female'];

/** Escape text before putting it in HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    return $_SESSION['bcn_csrf'] ??= bin2hex(random_bytes(16));
}

/** True when a form was sent from one of our own pages. */
function csrf_ok(): bool
{
    return hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''));
}

/** The puroks from the database: [purok_id => ['name' => ..., 'latitude' => ..., 'longitude' => ...]] */
function puroks(): array
{
    static $list = null;
    return $list ??= array_column(db_rows('get_puroks'), null, 'purok_id');
}

/** 'Juan S. Dela Cruz' -> 'JD' */
function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim(preg_replace('/^(Kap|Kgd|Sec|Dr|Engr)\.\s*/i', '', $name)));
    return strtoupper(substr($parts[0] ?? '', 0, 1) . substr(end($parts) ?: '', 0, 1));
}

/** '+639171234567' -> '0917 123 4567' */
function format_mobile(?string $n): string
{
    $d = preg_replace('/\D/', '', (string) $n);
    if (str_starts_with($d, '63')) $d = '0' . substr($d, 2);
    return strlen($d) === 11 ? substr($d, 0, 4) . ' ' . substr($d, 4, 3) . ' ' . substr($d, 7) : (string) $n;
}

/** '0917 123 4567', '917...' or '+63917...' -> '+639171234567' (the database format), or '' if empty */
function mobile_for_db(?string $input): string
{
    $d = preg_replace('/\D/', '', (string) $input);
    if ($d === '') return '';
    if (str_starts_with($d, '63')) $d = substr($d, 2);
    return '+63' . ltrim($d, '0');
}

/** '+639171234567' -> '0917 ••• 4567' */
function mask_contact(?string $n): string
{
    $d = format_mobile($n);
    return strlen($d) === 13 ? substr($d, 0, 4) . ' ••• ' . substr($d, -4) : $d;
}

/** "Just now", "4 mins ago", "3 hrs ago", "Yesterday", "Nov 28" */
function time_ago(?string $datetime): string
{
    if (!$datetime) return '—';
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'Just now';
    if ($diff < 3600)   return ($m = intdiv($diff, 60)) . ($m === 1 ? ' min ago' : ' mins ago');
    if ($diff < 86400)  return ($h = intdiv($diff, 3600)) . ($h === 1 ? ' hr ago' : ' hrs ago');
    if ($diff < 172800) return 'Yesterday';
    return date('M j', strtotime($datetime));
}

/** 'Dec 11, 2026 · 4:32 PM' */
function fmt_full(?string $datetime): string
{
    return $datetime ? date('M j, Y · g:i A', strtotime($datetime)) : '—';
}

/** '4:32 PM' */
function fmt_time(?string $datetime): string
{
    return $datetime ? date('g:i A', strtotime($datetime)) : '—';
}

/** Minutes between two times, or null if one is missing */
function minutes_between(?string $from, ?string $to): ?float
{
    return ($from && $to) ? (strtotime($to) - strtotime($from)) / 60 : null;
}

/** 7 -> '7 min', 95 -> '1 hr 35 min' */
function fmt_minutes($minutes): string
{
    if ($minutes === null || $minutes === '') return '—';
    if ((float) $minutes < 1) return 'under 1 min';
    $m = (int) round((float) $minutes);
    return $m < 60 ? "$m min" : intdiv($m, 60) . ' hr ' . ($m % 60) . ' min';
}

/** 350 -> '350 m away', 1240 -> '1.2 km away' */
function distance_label($meters): string
{
    if ($meters === null) return '';
    return $meters < 1000 ? round($meters) . ' m away' : round($meters / 1000, 1) . ' km away';
}

/**
 * A map box. assets/js/map.js turns it into a real map (Leaflet + OpenStreetMap).
 * $o keys (all optional):
 *   pins   => [['id' => .., 'type' => 'fire', 'lat' => .., 'lng' => .., 'title' => .., 'meta' => .., 'status' => ..]]
 *   home   => [lat, lng]                      blue dot for the person's home
 *   circle => ['lat' => .., 'lng' => .., 'r' => meters]
 *   pick   => ['lat' => inputId, 'lng' => inputId, 'purok' => selectId]   draggable pin that fills a form
 *   puroks => true                             send the purok pins (to pick the nearest purok)
 *   height => pixels
 */
function map_tag(string $id, array $o = []): string
{
    if (!empty($o['puroks']) || empty($o['pins']) && empty($o['home'])) {
        $o['purokPins'] = array_values(array_map(
            fn($p) => ['id' => $p['purok_id'], 'lat' => (float) $p['latitude'], 'lng' => (float) $p['longitude']],
            puroks()));
    }
    $height = (int) ($o['height'] ?? 268);
    unset($o['height'], $o['puroks']);
    return '<div class="bcn-lmap" id="' . e($id) . '" style="height:' . $height . 'px" data-map="'
         . e(json_encode($o, JSON_UNESCAPED_UNICODE)) . '"></div>';
}

/** <link>/<script> tags for pages with maps. $root = path to the site root ('../' or ''). */
function map_assets(string $root): string
{
    return '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">'
         . '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" defer></script>'
         . '<script src="' . $root . 'assets/js/map.js" data-icons="' . $root . 'assets/img/icons/" defer></script>';
}

/** Reloads the page when something new happens (see updates.php). */
function live_assets(string $root): string
{
    return '<script src="' . $root . 'assets/js/live.js" data-url="' . $root . 'updates.php" defer></script>';
}

/**
 * Reads the personal details form (includes/person-fields.php) and the home pin.
 * Returns [$val, $errors]: $val holds the values ready for create_user / update_user.
 * The database checks everything again; this only gives quick, per-field messages.
 */
function read_person_form(array $in): array
{
    global $genders;
    $val = [
        'first_name'     => trim($in['first_name'] ?? ''),
        'middle_name'    => trim($in['middle_name'] ?? ''),
        'last_name'      => trim($in['last_name'] ?? ''),
        'gender'         => $in['gender'] ?? '',
        'birth_date'     => $in['birth_date'] ?? '',
        'mobile_no'      => mobile_for_db($in['mobile_no'] ?? ''),
        'purok_id'       => (int) ($in['purok_id'] ?? 0),
        'street'         => trim($in['street'] ?? ''),
        'house_no'       => trim((string) ($in['house_no'] ?? '')),
        'home_latitude'  => is_numeric($in['home_latitude'] ?? null) ? (float) $in['home_latitude'] : null,
        'home_longitude' => is_numeric($in['home_longitude'] ?? null) ? (float) $in['home_longitude'] : null,
    ];
    $e = [];
    if ($val['first_name'] === '') $e['first_name'] = 'Enter the first name.';
    if ($val['last_name'] === '')  $e['last_name']  = 'Enter the last name.';
    if (!in_array($val['gender'], $genders, true)) $e['gender'] = 'Select Male or Female.';
    $birth = DateTime::createFromFormat('!Y-m-d', $val['birth_date']);
    if (!$birth || $birth > new DateTime('today') || $birth < new DateTime('1900-01-01')) $e['birth_date'] = 'Pick a valid birthdate.';
    if (!preg_match('/^\+639\d{9}$/', $val['mobile_no'])) $e['mobile_no'] = 'Enter a 10-digit mobile number starting with 9.';
    if (!isset(puroks()[$val['purok_id']])) $e['purok_id'] = 'Select the purok.';
    if ($val['street'] === '')   $e['street']   = 'Enter the street.';
    if (!preg_match('/^[0-9]{1,4}$/', $val['house_no']) || (int) $val['house_no'] < 1) {
        $e['house_no'] = 'Enter the house number as a number from 1 to 9999.';
    } else {
        $val['house_no'] = (int) $val['house_no'];
    }
    return [$val, $e];
}

/** The 'p_' arguments create_user and update_user expect, from read_person_form() values. */
function person_args(array $val): array
{
    $args = [];
    foreach (['first_name', 'middle_name', 'last_name', 'gender', 'birth_date', 'mobile_no',
              'purok_id', 'street', 'house_no', 'home_latitude', 'home_longitude'] as $k) {
        $args["p_$k"] = $val[$k];
    }
    return $args;
}

/** Password rule shared by sign up, profile and Users & Roles. Returns an error or null. */
function password_problem(string $pw): ?string
{
    $ok = strlen($pw) >= 8 && strlen($pw) <= 12
        && preg_match('/[A-Za-z]/', $pw) && preg_match('/\d/', $pw) && preg_match('/[^A-Za-z\d]/', $pw);
    return $ok ? null : 'Use 8–12 characters with letters, numbers and a symbol.';
}

/**
 * Saves an uploaded photo (JPG, PNG or WebP, up to 5 MB) in uploads/incidents/ under a random name.
 * Returns the file name, null when no photo was chosen, or throws UserError when it can't be used.
 */
function save_photo(?array $file): ?string
{
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    $exts = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    $info = $file['error'] === UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
    if (!$info || !isset($exts[$info[2]]) || $file['size'] > 5 * 1024 * 1024) {
        throw new UserError('The photo must be a JPG, PNG or WebP up to 5 MB.');
    }
    $name = bin2hex(random_bytes(10)) . '.' . $exts[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/incidents/' . $name)) {
        throw new UserError('The photo could not be saved. Please try again.');
    }
    return $name;
}

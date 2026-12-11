<?php
/**
 * BEACON — sample data for the resident web pages (Figma "04 · Resident Web").
 * Reports are kept in the PHP session so a report you send shows up in My Reports.
 * Replace these functions with database queries once the backend is ready.
 */

require_once __DIR__ . '/data.php';

/**
 * Inline an icon from assets/img/icons so it takes the text colour (currentColor).
 * Use for single-colour line icons only (not brand-mark.svg).
 */
function icon(string $name, int $size = 20, string $class = ''): string
{
    static $cache = [];
    if (!isset($cache[$name])) {
        $svg = (string) @file_get_contents(__DIR__ . '/../assets/img/icons/' . $name . '.svg');
        $svg = preg_replace('#<metadata>.*?</metadata>#s', '', $svg);
        $svg = preg_replace('/\sxmlns:c2pa="[^"]*"/', '', $svg);
        $svg = preg_replace('/stroke="(?!none)[^"]*"/', 'stroke="currentColor"', $svg);
        $svg = preg_replace('/fill="(?!none|url)[^"]*"/', 'fill="currentColor"', $svg);
        $svg = preg_replace('/<svg([^>]*?)\s(width|height)="[^"]*"/', '<svg$1', $svg);
        $svg = preg_replace('/<svg([^>]*?)\s(width|height)="[^"]*"/', '<svg$1', $svg);
        $cache[$name] = $svg;
    }
    $attrs = ' width="' . $size . '" height="' . $size . '" aria-hidden="true" focusable="false"' . ($class ? ' class="' . e($class) . '"' : '');
    return preg_replace('/<svg/', '<svg' . $attrs, $cache[$name], 1);
}

/** "4 mins ago", "3 hrs ago", "Yesterday", "Nov 28" */
function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60)      return 'Just now';
    if ($diff < 3600)    return ($m = intdiv($diff, 60)) . ($m === 1 ? ' min ago' : ' mins ago');
    if ($diff < 86400)   return ($h = intdiv($diff, 3600)) . ($h === 1 ? ' hr ago' : ' hrs ago');
    if ($diff < 172800)  return 'Yesterday';
    return date('M j', strtotime($datetime));
}

function sent_label(string $datetime): string
{
    return date('M j, Y · g:i A', strtotime($datetime));
}

// The four emergency buttons on Home (Filipino label under each)
$sosTypes = [
    'fire'     => ['label' => 'Fire',     'local' => 'Sunog',   'title' => 'Report a fire?',              'placeholder' => 'e.g. Smoke coming from a house near the basketball court'],
    'medical'  => ['label' => 'Medical',  'local' => 'Medikal', 'title' => 'Report a medical emergency?', 'placeholder' => 'e.g. Elderly man collapsed and is not responding'],
    'crime'    => ['label' => 'Crime',    'local' => 'Krimen',  'title' => 'Report a crime?',             'placeholder' => 'e.g. Two men breaking into a parked car'],
    'disaster' => ['label' => 'Disaster', 'local' => 'Sakuna',  'title' => 'Report a disaster?',          'placeholder' => 'e.g. Knee-deep flood along the main road'],
];

/** Juan Dela Cruz's reports, newest first. Times match the responder screens (RS-02). */
function resident_reports_seed(): array
{
    return [
        'BCN-0142' => [
            'id' => 'BCN-0142', 'type' => 'fire', 'purok' => 'Purok 3', 'landmark' => 'near basketball court',
            'sent_at' => '2026-12-11 16:32', 'status' => 'responding',
            'note' => 'Makapal na usok mula sa bahay sa tabi ng court. May mga bata sa loob.', 'photo' => 'BCN-0142.jpg',
            'responder' => ['name' => 'Pedro Reyes', 'role' => 'Barangay responder', 'eta' => 'ETA 5 mins'],
            'timeline' => [
                ['Report sent', '4:32 PM', 'Your location was shared'],
                ['Received by Barangay Wawa', '4:32 PM', 'Hall alarm turned on'],
                ['Responder on the way', '4:34 PM', 'Pedro Reyes is heading to Purok 3'],
            ],
        ],
        'BCN-0117' => [
            'id' => 'BCN-0117', 'type' => 'medical', 'purok' => 'Purok 3', 'landmark' => 'Rizal St.',
            'sent_at' => '2026-11-28 19:42', 'status' => 'resolved',
            'note' => 'Lolo collapsed in front of the store and is breathing slowly.', 'photo' => 'BCN-0117.jpg',
            'responder' => ['name' => 'Rico Valdez', 'role' => 'BHERT', 'eta' => 'Arrived 7:49 PM'],
            'timeline' => [
                ['Report sent', '7:42 PM', 'Your location was shared'],
                ['Received by Barangay Wawa', '7:42 PM', 'Hall alarm turned on'],
                ['Responder on the way', '7:44 PM', 'Rico Valdez is heading to Purok 3'],
                ['Resolved', '8:05 PM', 'Brought to Tanauan City hospital'],
            ],
        ],
        'BCN-0098' => [
            'id' => 'BCN-0098', 'type' => 'disaster', 'purok' => 'Purok 3', 'landmark' => 'main road flooding',
            'sent_at' => '2026-11-14 15:15', 'status' => 'resolved',
            'note' => 'Knee-deep flood on the main road. Cars cannot pass.', 'photo' => null,
            'responder' => ['name' => 'Jenny Cabrera', 'role' => 'BDRRM Team', 'eta' => 'Arrived 3:31 PM'],
            'timeline' => [
                ['Report sent', '3:15 PM', 'Your location was shared'],
                ['Received by Barangay Wawa', '3:16 PM', 'Hall alarm turned on'],
                ['Responder on the way', '3:20 PM', 'Jenny Cabrera is heading to Purok 3'],
                ['Resolved', '5:40 PM', 'Road cleared and residents moved to higher ground'],
            ],
        ],
        'BCN-0071' => [
            'id' => 'BCN-0071', 'type' => 'crime', 'purok' => 'Purok 2', 'landmark' => 'near the chapel',
            'sent_at' => '2026-10-30 21:20', 'status' => 'resolved',
            'note' => 'Two men trying to open a parked tricycle.', 'photo' => null,
            'responder' => ['name' => 'Allan Dizon', 'role' => 'BPAT / Tanod', 'eta' => 'Arrived 9:26 PM'],
            'timeline' => [
                ['Report sent', '9:20 PM', 'Your location was shared'],
                ['Received by Barangay Wawa', '9:20 PM', 'Hall alarm turned on'],
                ['Responder on the way', '9:21 PM', 'Allan Dizon is heading to Purok 2'],
                ['Resolved', '9:40 PM', 'Turned over to PNP Tanauan'],
            ],
        ],
    ];
}

/** Where each purok sits on the small map (map-base pixels), used to drop a report's pin. */
$purokPoints = [
    'Purok 1' => [123, 100], 'Purok 2' => [304, 100], 'Purok 3' => [125, 264],
    'Purok 4' => [304, 240], 'Purok 5' => [627, 240], 'Purok 6' => [304, 356],
];

/** The four steps every report goes through, with what to show before each one happens. */
$reportSteps = [
    ['Report sent',               'Sending your report…'],
    ['Received by Barangay Wawa', 'Waiting for the barangay'],
    ['Responder on the way',      'Waiting for a responder to accept'],
    ['Resolved',                  'Waiting for the responder’s update'],
];

function resident_reports(): array
{
    return $_SESSION['bcn_res_reports'] ??= resident_reports_seed();
}

function resident_reports_save(array $reports): void
{
    $_SESSION['bcn_res_reports'] = $reports;
}

// Alerts from the barangay (RW-06). The first live one shows in the red banner on Home.
$alerts = [
    'fire-purok3' => [
        'id' => 'fire-purok3', 'kind' => 'fire', 'live' => true,
        'title'  => 'Fire near you · Purok 3, near basketball court',
        'body'   => 'Stay away from the area and keep the road clear for responders. Follow instructions from barangay officials.',
        'summary'=> 'A house fire was reported near the basketball court in Purok 3. Responders are on the way.',
        'issued' => '2026-12-11 16:33',
        'status' => 'Responders on the way',
        'steps'  => [
            'Stay away from Purok 3 near the basketball court.',
            'Keep the road clear for fire trucks and responders.',
            'If smoke reaches your house, go to the barangay hall.',
            'Wait for official updates here. Don’t share rumors.',
        ],
        'updates' => [
            ['2026-12-11 16:34', 'Responders dispatched. Pedro Reyes is on the way.'],
            ['2026-12-11 16:33', 'Alert sent to residents within 300 m of the fire.'],
        ],
        'area' => ['label' => 'Purok 3, near the basketball court', 'x' => 125, 'y' => 264, 'pin' => 'fire'],
    ],
    'typhoon-lifted' => [
        'id' => 'typhoon-lifted', 'kind' => 'advisory', 'live' => false,
        'title'  => 'Advisory: Typhoon signal lifted',
        'body'   => 'The wind signal over Tanauan City has been lifted. Families at the evacuation center may go home once officials clear their purok.',
        'summary'=> 'The wind signal over Tanauan City has been lifted.',
        'issued' => '2026-12-10 16:00',
        'status' => null,
        'steps'  => [
            'Check your house for damage before moving back in.',
            'Stay away from fallen wires and report them to the barangay.',
            'Boil drinking water until the water service is back to normal.',
        ],
        'updates' => [
            ['2026-12-10 16:00', 'Signal lifted. Evacuees from Purok 6 may start going home.'],
            ['2026-12-10 09:30', 'Barangay clean-up teams sent to Purok 3 and Purok 6.'],
        ],
        'area' => ['label' => 'All puroks of Barangay Wawa', 'x' => 380, 'y' => 230, 'pin' => null],
    ],
];
$liveAlert = current(array_filter($alerts, fn($a) => $a['live'])) ?: null;

// Emergency hotlines on the alert page. Only entries with a number get a Call button.
// TODO: add the official BFP Tanauan and PNP Tanauan numbers from the barangay.
$hotlines = [
    ['name' => 'National Emergency Hotline', 'note' => 'Police, fire, ambulance', 'number' => '911'],
    ['name' => 'Barangay Wawa Hall',         'note' => 'Kap. Maria Santos',       'number' => '09184562234'],
    ['name' => 'BFP Tanauan (Fire)',         'note' => 'Bureau of Fire Protection', 'number' => null],
    ['name' => 'PNP Tanauan (Police)',       'note' => 'Philippine National Police', 'number' => null],
];

/** Extra profile details for residents (address and emergency contact), kept in the session. */
function resident_profile(int $userId): array
{
    $defaults = ['address' => '', 'emergency_name' => '', 'emergency_contact' => '',
                 'prefs' => ['sms' => true, 'browser' => true, 'advisories' => false]];
    if ($userId === 6) { // Juan Dela Cruz — matches the Figma profile (RW-08)
        $defaults = array_merge($defaults, ['address' => 'Blk 4 Lot 12, Rizal St.', 'emergency_name' => 'Maria Dela Cruz (wife)', 'emergency_contact' => '09187654321']);
    }
    return $_SESSION['bcn_res_profile'][$userId] ??= $defaults;
}

function resident_profile_save(int $userId, array $profile): void
{
    $_SESSION['bcn_res_profile'][$userId] = $profile;
}

/** 09171234567 → 0917 123 4567 */
function format_mobile(string $n): string
{
    $d = preg_replace('/\D/', '', $n);
    return strlen($d) === 11 ? substr($d, 0, 4) . ' ' . substr($d, 4, 3) . ' ' . substr($d, 7) : $n;
}

// Bell dropdown
$notifications = [
    ['unread' => true,  'icon' => 'type-fire',          'tone' => 'fire',     'title' => 'Fire alert near you',                'meta' => 'Purok 3, near basketball court', 'when' => '2026-12-11 16:33', 'href' => 'alert.php?id=fire-purok3'],
    ['unread' => true,  'icon' => 'nav-reports',        'tone' => 'gold',     'title' => 'Report #BCN-0142 is now Responding', 'meta' => 'Pedro Reyes is on the way',      'when' => '2026-12-11 16:34', 'href' => 'report.php?id=BCN-0142'],
    ['unread' => true,  'icon' => 'check',              'tone' => 'resolved', 'title' => 'Barangay Wawa received your report', 'meta' => '#BCN-0142',                      'when' => '2026-12-11 16:32', 'href' => 'report.php?id=BCN-0142'],
    ['unread' => false, 'icon' => 'feature-megaphone',  'tone' => 'medical',  'title' => 'Advisory: Typhoon signal lifted',    'meta' => 'Barangay Wawa',                  'when' => '2026-12-10 16:00', 'href' => 'alert.php?id=typhoon-lifted'],
    ['unread' => false, 'icon' => 'check',              'tone' => 'resolved', 'title' => 'Report #BCN-0117 was resolved',      'meta' => 'Medical',                        'when' => '2026-11-28 20:05', 'href' => 'report.php?id=BCN-0117'],
];

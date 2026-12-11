<?php
/**
 * BEACON — users (sample data kept in the PHP session so the page's actions work).
 * When the database is ready, replace users_all()/users_save() with queries
 * against the users table; the page code stays the same.
 */

require_once __DIR__ . '/data.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$roles = [
    'admin'     => 'Admin',
    'official'  => 'Official',
    'responder' => 'Responder',
    'resident'  => 'Resident',
];

function users_seed(): array
{
    // The 8 rows shown in the Figma design, in the same order
    $rows = [
        ['Liza Bautista',     '09171231180', 'admin',     'System administrator',    'verified', 'Now'],
        ['Kap. Maria Santos', '09184562234', 'official',  'Barangay Captain',        'verified', '5 mins ago'],
        ['Kgd. Antonio Cruz', '09193217741', 'official',  'Kagawad · Peace & Order', 'verified', '1 hr ago'],
        ['Pedro Reyes',       '09275553390', 'responder', 'BPAT / Tanod',            'verified', '2 mins ago'],
        ['Rico Valdez',       '09358886602', 'responder', 'BHERT',                   'verified', 'Today'],
        ['Juan Dela Cruz',    '09177774521', 'resident',  'Purok 3',                 'verified', '1 min ago'],
        ['Teresa Lim',        '09452220912', 'resident',  'Purok 2',                 'pending',  '—'],
        ['Gilbert Navarro',   '09081115576', 'resident',  'Purok 6',                 'pending',  '—'],
    ];

    // The rest of the sample accounts (64 total: 1 admin, 6 officials, 5 responders, 52 residents)
    $officials  = [['Kgd. Rowena Dela Paz', 'Kagawad · Health'], ['Kgd. Ernesto Lopez', 'Kagawad · Infrastructure'], ['Kgd. Melba Torres', 'Kagawad · Education'], ['Sec. Joanna Uy', 'Barangay Secretary']];
    $responders = [['Allan Dizon', 'BPAT / Tanod'], ['Mark Salazar', 'BHERT'], ['Jenny Cabrera', 'BDRRM Team']];
    foreach ($officials as $i => [$n, $pos])  $rows[] = [$n, '0917' . (2000000 + $i * 137911), 'official', $pos, 'verified', ($i + 2) . ' days ago'];
    foreach ($responders as $i => [$n, $pos]) $rows[] = [$n, '0926' . (3000000 + $i * 251773), 'responder', $pos, 'verified', 'Yesterday'];

    $first = ['Ana', 'Ramon', 'Carmela', 'Jose', 'Rosa', 'Elena', 'Lito', 'Nena', 'Mario', 'Grace', 'Ben', 'Joy', 'Arnel', 'Cora', 'Dante', 'Lorna', 'Ramil', 'Mila', 'Noel', 'Tess', 'Rey', 'Liza', 'Edgar', 'Fe', 'Jun'];
    $last  = ['Villanueva', 'Garcia', 'Aquino', 'Mercado', 'Mendoza', 'Ramos', 'Castillo', 'Flores', 'Santos', 'Tolentino', 'Bautista', 'Reyes', 'Cruz', 'Gonzales', 'Pascual'];
    for ($i = 0; $i < 49; $i++) {
        $rows[] = [
            $first[$i % 25] . ' ' . $last[($i * 7) % 15],
            '09' . (10 + ($i * 3) % 89) . sprintf('%07d', 1000000 + $i * 104729 % 8999999),
            'resident',
            'Purok ' . (1 + ($i * 5) % 6),
            $i === 48 ? 'pending' : 'verified',
            $i === 48 ? '—' : (1 + $i % 6) . ' days ago',
        ];
    }

    $users = [];
    foreach ($rows as $i => $r) {
        $users[$i + 1] = ['id' => $i + 1, 'name' => $r[0], 'contact' => $r[1], 'role' => $r[2], 'position' => $r[3], 'account' => $r[4], 'last_active' => $r[5]];
    }
    return $users;
}

function users_all(): array
{
    if (!isset($_SESSION['bcn_users'])) {
        $_SESSION['bcn_users'] = users_seed();
    }
    return $_SESSION['bcn_users'];
}

function users_save(array $users): void
{
    $_SESSION['bcn_users'] = $users;
}

function mask_contact(string $n): string
{
    $d = preg_replace('/\D/', '', $n);
    return strlen($d) >= 8 ? substr($d, 0, 4) . ' ••• ' . substr($d, -4) : $n;
}

function initials(string $name): string
{
    $clean = preg_replace('/^(Kap|Kgd|Sec|Dr|Engr)\.\s*/i', '', $name);
    $parts = preg_split('/\s+/', trim($clean));
    return strtoupper(substr($parts[0] ?? '', 0, 1) . substr(end($parts) ?: '', 0, 1));
}

function csrf_token(): string
{
    return $_SESSION['bcn_csrf'] ??= bin2hex(random_bytes(16));
}

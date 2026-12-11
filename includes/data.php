<?php
/**
 * BEACON — sample data for the admin dashboard.
 * Replace these arrays with database queries once the backend is ready.
 */

date_default_timezone_set('Asia/Manila');

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$barangay = 'Barangay Wawa';

$currentUser = [
    'name'     => 'Kap. Maria Santos',
    'role'     => 'Barangay Captain',
    'initials' => 'MS',
];

// Incident types: label, legend/pin colour key, feed icon background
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

// Map x/y = where the pin's tip points, in map pixels (the map is drawn at 1:1, 0,0 = top-left of the map area)
$incidents = [
    ['id' => 'BCN-0142', 'type' => 'fire',     'purok' => 'Purok 3', 'reporter' => 'Juan Dela Cruz',  'time' => '1 min ago',              'status' => 'received',   'x' => 105, 'y' => 244, 'landmark' => 'near basketball court'],
    ['id' => 'BCN-0141', 'type' => 'medical',  'purok' => 'Purok 5', 'reporter' => 'Ana Villanueva',  'time' => '3 mins ago',             'status' => 'received',   'x' => 620, 'y' => 248],
    ['id' => 'BCN-0140', 'type' => 'crime',    'purok' => 'Purok 1', 'reporter' => 'Jose Mercado',    'time' => '12 mins · Pedro Reyes',  'status' => 'responding', 'x' => 110, 'y' => 108],
    ['id' => 'BCN-0139', 'type' => 'disaster', 'purok' => 'Purok 6', 'reporter' => 'Ramon Garcia',    'time' => 'Today, 2:10 PM',         'status' => 'resolved'],
    ['id' => 'BCN-0138', 'type' => 'medical',  'purok' => 'Purok 2', 'reporter' => 'Carmela Aquino',  'time' => 'Today, 11:42 AM',        'status' => 'resolved'],
];

$stats = [
    ['label' => 'New · Received', 'dot' => 'var(--status-received-dot)', 'value' => 2,  'note' => 'Waiting for a responder'],
    ['label' => 'Responding',     'dot' => 'var(--brand-gold)',          'value' => 1,  'note' => 'Responders on the way'],
    ['label' => 'Resolved today', 'dot' => 'var(--status-resolved-dot)', 'value' => 5,  'note' => 'Avg. response 6 min'],
    ['label' => 'This month',     'dot' => 'var(--brand-red)',           'value' => 38, 'note' => '↓ 12% vs November'],
];

// Latest unacknowledged alert shown in the red banner
$latestAlert = [
    'incidentId' => 'BCN-0142',
    'title'      => 'NEW FIRE ALERT · Purok 3, near basketball court',
    'detail'     => 'Reported by Juan Dela Cruz · 1 min ago · SMS sent to 6 officials and 48 nearby residents',
];

// Hall alarm: keeps ringing while any incident is still "received" (no responder yet).
// Only a responder accepting the incident (status → responding) stops it; admins can't silence it.
$waitingForResponder = array_values(array_filter($incidents, fn($i) => $i['status'] === 'received'));
$hallAlarmRinging = count($waitingForResponder) > 0;

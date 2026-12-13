<?php
class Presenter
{
    public const TYPES = ['fire' => 'Fire', 'medical' => 'Medical', 'crime' => 'Crime', 'disaster' => 'Disaster'];

    public const OUTCOMES = ['on_site' => 'resolved_on_site', 'turned_over' => 'turned_over', 'false_alarm' => 'false_alarm'];

    private const MAP_POINTS = [
        'Purok 1' => [123, 100], 'Purok 2' => [304, 100], 'Purok 3' => [125, 264],
        'Purok 4' => [304, 240], 'Purok 5' => [627, 240], 'Purok 6' => [304, 356],
    ];

    private const SAFETY_STEPS = [
        'fire'     => ['Stay away from the area and keep the road clear for responders.', 'If smoke reaches your home, cover your nose and move to open air.', 'Prepare to leave if the barangay tells you to evacuate.'],
        'medical'  => ['Keep the road clear so the responders can get through.', 'Do not crowd the area unless you can give first aid.'],
        'crime'    => ['Stay indoors and lock your doors.', 'Do not approach the area. Report anything suspicious to the barangay.'],
        'disaster' => ['Stay alert and follow the barangay’s instructions.', 'Prepare your go-bag and be ready to evacuate.', 'Keep away from rivers, slopes and damaged structures.'],
    ];

    private const ALERT_STATUS = ['received' => 'Waiting for a responder', 'responding' => 'Responders on the way', 'resolved' => 'Resolved'];

    public static function user(array $u): array
    {
        $address = trim($u['house_no'] . ' ' . ($u['street'] ?? ''));
        return [
            'id' => (int) $u['user_id'], 'name' => $u['full_name'], 'initials' => initials($u['full_name']),
            'email' => $u['email'], 'contact' => format_mobile($u['mobile_no']), 'role' => $u['role'],
            'position' => $u['position'], 'purok' => $u['purok_name'], 'address' => $address,
            'emergencyName' => $u['emergency_contact_name'] ?? '',
            'emergencyContact' => $u['emergency_contact_no'] ? format_mobile($u['emergency_contact_no']) : '',
            'prefs' => ['sms' => true, 'push' => true, 'advisories' => false],
            'onDuty' => $u['on_duty_since'] !== null, 'dutySince' => Api::iso($u['on_duty_since']),
        ];
    }

    public static function report(array $r): array
    {
        $steps = [
            ['sent',      'Report sent',               $r['created_at']],
            ['received',  'Received by Barangay Wawa', $r['created_at']],
            ['responder', 'Responder on the way',      $r['responded_at']],
            ['arrived',   'Responder arrived',         $r['arrived_at']],
            ['resolved',  'Resolved',                  $r['resolved_at']],
        ];
        return [
            'id' => $r['report_code'], 'type' => $r['incident_type'], 'typeLabel' => self::TYPES[$r['incident_type']] ?? $r['incident_type'],
            'status' => $r['status'], 'purok' => $r['purok_name'], 'landmark' => null,
            'note' => $r['description'],
            'photoUrl' => self::photoUrl($r['photo']),
            'gps' => ['lat' => (float) $r['latitude'], 'lng' => (float) $r['longitude'],
                      'accuracy' => $r['gps_accuracy_m'] !== null ? (int) $r['gps_accuracy_m'] : null],
            'mapPoint' => self::MAP_POINTS[$r['purok_name']] ?? null,
            'repeatOf' => $r['main_report_code'],
            'reporter' => ['id' => (int) $r['user_id'], 'name' => $r['reporter_name'], 'contact' => format_mobile($r['reporter_mobile'])],
            'responder' => $r['responder_id'] ? [
                'id' => (int) $r['responder_id'], 'name' => $r['responder_name'],
                'position' => $r['responder_position'], 'contact' => format_mobile($r['responder_mobile']),
            ] : null,
            'outcome' => $r['outcome'] ? (self::OUTCOMES[$r['outcome']] ?? $r['outcome']) : null,
            'injuries' => $r['anyone_hurt'] === null ? null : (bool) $r['anyone_hurt'],
            'resolutionNote' => $r['resolution_note'],
            'reportedAt' => Api::iso($r['created_at']), 'respondedAt' => Api::iso($r['responded_at']),
            'arrivedAt' => Api::iso($r['arrived_at']), 'resolvedAt' => Api::iso($r['resolved_at']),
            'timeline' => array_map(fn($s) => ['key' => $s[0], 'label' => $s[1], 'at' => Api::iso($s[2])], $steps),
        ];
    }

    public static function alert(array $a): array
    {
        $type  = self::TYPES[$a['incident_type']] ?? 'Emergency';
        $away  = distance_label($a['distance_m']);
        $code  = self::code((int) $a['report_id']);
        $updates = [[$a['created_at'], "$type reported in {$a['purok_name']}."]];
        if ($a['responded_at']) $updates[] = [$a['responded_at'], ($a['responder_name'] ?: 'A responder') . ' is on the way.'];
        if ($a['arrived_at'])   $updates[] = [$a['arrived_at'], 'Responders arrived at the scene.'];
        if ($a['resolved_at'])  $updates[] = [$a['resolved_at'], 'The barangay marked this as resolved.'];
        return [
            'id' => $code, 'kind' => $a['incident_type'], 'live' => $a['status'] !== 'resolved',
            'title' => "$type reported near your home",
            'body' => "{$a['purok_name']} · $away",
            'summary' => "A " . strtolower($type) . " emergency was reported in {$a['purok_name']}, $away from your home. Stay alert and keep the road clear for responders.",
            'status' => self::ALERT_STATUS[$a['status']] ?? null,
            'incidentId' => null,
            'area' => ['label' => "{$a['purok_name']} · $away", 'purok' => $a['purok_name']],
            'lat' => (float) $a['latitude'], 'lng' => (float) $a['longitude'],
            'steps' => self::SAFETY_STEPS[$a['incident_type']] ?? [],
            'updates' => array_reverse(array_map(fn($u) => ['at' => Api::iso($u[0]), 'text' => $u[1]], $updates)),
            'issuedAt' => Api::iso($a['created_at']),
        ];
    }

    public static function notification(array $n, string $role): ?array
    {
        $code   = $n['report_code'];
        $label  = self::TYPES[$n['incident_type']] ?? 'Emergency';
        $report = ['screen' => $role === 'resident' ? 'report' : 'incident', 'id' => $code];
        $item = match ($n['type']) {
            'received'   => ['kind' => 'received', 'icon' => 'check', 'title' => 'Barangay Wawa received your report', 'meta' => '#' . $code, 'target' => $report],
            'responding' => ['kind' => 'responding', 'icon' => 'reports', 'title' => "Report #$code is now Responding", 'meta' => ($n['responder_name'] ?: 'A responder') . ' is on the way', 'target' => $report],
            'resolved'   => ['kind' => 'resolved', 'icon' => 'check', 'title' => "Report #$code was resolved", 'meta' => $label, 'target' => $report],
            'new_report' => ['kind' => 'new-incident', 'icon' => $n['incident_type'], 'title' => 'New ' . strtolower($label) . " alert · {$n['purok_name']}", 'meta' => $n['reporter_name'], 'target' => $report],
            'nearby'     => ['kind' => 'alert', 'icon' => $n['incident_type'], 'title' => "$label reported near your home", 'meta' => $n['purok_name'] . ' · ' . distance_label($n['distance_m']), 'target' => ['screen' => 'alert', 'id' => $code]],
            default      => null,
        };
        return $item ? ['id' => $n['notification_id'] . '-' . $n['type']] + $item + ['at' => Api::iso($n['created_at'])] : null;
    }

    public static function hotline(array $h): array
    {
        return ['name' => $h['name'], 'note' => format_mobile($h['phone_no']), 'number' => $h['phone_no']];
    }

    public static function code(int $id): string
    {
        return 'BCN-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    private static function photoUrl(?string $photo): ?string
    {
        if (!$photo || !is_file(__DIR__ . '/../../uploads/incidents/' . $photo)) return null;
        return Api::baseUrl() . '/uploads/incidents/' . rawurlencode($photo);
    }
}

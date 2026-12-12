<?php
/**
 * BEACON — things only the resident pages use (icons, emergency buttons, safety steps).
 * Reports, alerts and notifications come from the database.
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

// The four emergency buttons on Home (Filipino label under each)
$sosTypes = [
    'fire'     => ['label' => 'Fire',     'local' => 'Sunog',   'title' => 'Report a fire?',              'placeholder' => 'e.g. Smoke coming from a house near the basketball court'],
    'medical'  => ['label' => 'Medical',  'local' => 'Medikal', 'title' => 'Report a medical emergency?', 'placeholder' => 'e.g. Elderly man collapsed and is not responding'],
    'crime'    => ['label' => 'Crime',    'local' => 'Krimen',  'title' => 'Report a crime?',             'placeholder' => 'e.g. Two men breaking into a parked car'],
    'disaster' => ['label' => 'Disaster', 'local' => 'Sakuna',  'title' => 'Report a disaster?',          'placeholder' => 'e.g. Knee-deep flood along the main road'],
];

// What a neighbour should do, shown on the alert page (fixed advice for each type)
$safetySteps = [
    'fire'     => ["Stay away from the area and keep the road clear for fire trucks and responders.",
                   "If smoke reaches your house, cover your nose and go to the barangay hall.",
                   "Do not go back for belongings.",
                   "Wait for updates here. Do not share rumors."],
    'medical'  => ["Keep the road clear for the responder.",
                   "If you are trained in first aid and close by, tell the responder when they arrive.",
                   "Wait for updates here. Do not share rumors."],
    'crime'    => ["Stay inside and lock your doors.",
                   "Do not confront anyone. Let the tanod and police handle it.",
                   "If you saw something, tell the responder when they arrive.",
                   "Wait for updates here. Do not share rumors."],
    'disaster' => ["Move to higher or safer ground if you are in danger.",
                   "Keep away from fallen wires, floodwater and damaged buildings.",
                   "Go to the barangay hall if you need shelter.",
                   "Wait for updates here. Do not share rumors."],
];

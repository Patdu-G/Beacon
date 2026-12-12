<?php
/**
 * Responder actions on an incident. POST {id, action, ...}
 *  action=respond  → status responding, you become the responder (stops the hall alarm)   RS-02 → RS-04
 *  action=arrive   → records when you reached the scene                                    RS-05 "I've arrived"
 *  action=resolve  → {outcome: resolved_on_site|turned_over|false_alarm, injuries: bool, note}   RS-03 → RS-07
 */
require __DIR__ . '/_bootstrap.php';
require_method('POST');
$user = api_user('responder');
$in = input();
$id = (string) ($in['id'] ?? '');
$action = (string) ($in['action'] ?? '');
$incident = find_incident($id);
if (!$incident) fail(404, 'Incident not found.');
$mine = (int) $incident['responder_id'] === (int) $user['id'];

switch ($action) {
    case 'respond':
        // Only one responder can take an incident: the WHERE makes this safe if two tap at once
        $st = db()->prepare("UPDATE incidents SET status = 'responding', responder_id = ?, responded_at = NOW() WHERE id = ? AND status = 'received'");
        $st->execute([$user['id'], $id]);
        if ($st->rowCount() === 0) {
            fail(409, $incident['status'] === 'received' ? 'Couldn’t take this incident. Try again.' : 'Another responder already took this incident.');
        }
        if ($incident['reporter_id']) {
            push_to([$incident['reporter_id']], 'A responder is on the way', $user['name'] . ' is heading to ' . $incident['purok'] . '.', ['incidentId' => $id, 'kind' => 'responding']);
        }
        break;

    case 'arrive':
        if (!$mine || $incident['status'] !== 'responding') fail(409, 'You can only arrive at an incident you’re responding to.');
        db()->prepare('UPDATE incidents SET arrived_at = COALESCE(arrived_at, NOW()) WHERE id = ?')->execute([$id]);
        break;

    case 'resolve':
        if (!$mine || $incident['status'] !== 'responding') fail(409, 'You can only resolve an incident you’re responding to.');
        $outcomes = ['resolved_on_site', 'turned_over', 'false_alarm'];
        $outcome = (string) ($in['outcome'] ?? '');
        $errors = [];
        if (!in_array($outcome, $outcomes, true)) $errors['outcome'] = 'Choose what happened.';
        if (!isset($in['injuries'])) $errors['injuries'] = 'Say if anyone was hurt.';
        $note = mb_substr(trim((string) ($in['note'] ?? '')), 0, 500);
        if ($errors) fail(422, 'Please fill in the outcome.', $errors);
        db()->prepare("UPDATE incidents SET status = 'resolved', outcome = ?, injuries = ?, resolution_note = ?, arrived_at = COALESCE(arrived_at, NOW()), resolved_at = NOW() WHERE id = ?")
            ->execute([$outcome, filter_var($in['injuries'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0, $note, $id]);
        if ($incident['reporter_id']) {
            push_to([$incident['reporter_id']], 'Your report was resolved', '#' . $id . ' · ' . ($note ?: 'Thank you for reporting.'), ['incidentId' => $id, 'kind' => 'resolved']);
        }
        break;

    default:
        fail(422, 'Unknown action.');
}

json_out(['incident' => incident_out(find_incident($id))]);

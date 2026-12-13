<?php
require __DIR__ . '/_bootstrap.php';
Api::allow('POST');
$user = ApiAuth::user('responder');
$in = Api::input();
$me = (int) $user['user_id'];
$id = Api::reportId((string) ($in['id'] ?? ''));
$report = $id ? db_row('get_report', ['p_report_id' => $id]) : null;
if (!$report) Api::fail(404, 'Incident not found.');

switch ((string) ($in['action'] ?? '')) {
    case 'respond':
        if ($report['status'] !== 'received') Api::fail(409, 'Another responder already took this incident.');
        db_call('accept_report', ['p_responder_id' => $me, 'p_report_id' => $id]);
        Push::send([(int) $report['user_id']], 'A responder is on the way', $user['full_name'] . ' is heading to ' . $report['purok_name'] . '.', ['incidentId' => $report['report_code'], 'kind' => 'responding']);
        break;

    case 'arrive':
        if ((int) $report['responder_id'] !== $me || $report['status'] !== 'responding') Api::fail(409, 'You can only arrive at an incident you’re responding to.');
        if ($report['arrived_at'] === null) db_call('mark_arrived', ['p_responder_id' => $me, 'p_report_id' => $id]);
        break;

    case 'resolve':
        if ((int) $report['responder_id'] !== $me || $report['status'] !== 'responding') Api::fail(409, 'You can only resolve an incident you’re responding to.');
        $outcome = array_search((string) ($in['outcome'] ?? ''), Presenter::OUTCOMES, true);
        $errors = [];
        if ($outcome === false) $errors['outcome'] = 'Choose what happened.';
        if (!isset($in['injuries'])) $errors['injuries'] = 'Say if anyone was hurt.';
        if ($errors) Api::fail(422, 'Please fill in the outcome.', $errors);
        $note = mb_substr(trim((string) ($in['note'] ?? '')), 0, 1000);
        if ($note === '') $note = ['on_site' => 'Resolved on site.', 'turned_over' => 'Turned over to BFP / PNP.', 'false_alarm' => 'False alarm.'][$outcome];
        if ($report['arrived_at'] === null) db_call('mark_arrived', ['p_responder_id' => $me, 'p_report_id' => $id]);
        db_call('resolve_report', [
            'p_responder_id' => $me, 'p_report_id' => $id, 'p_outcome' => $outcome,
            'p_anyone_hurt' => filter_var($in['injuries'], FILTER_VALIDATE_BOOLEAN), 'p_resolution_note' => $note,
        ]);
        Push::send([(int) $report['user_id']], 'Your report was resolved', '#' . $report['report_code'] . ' · ' . $note, ['incidentId' => $report['report_code'], 'kind' => 'resolved']);
        break;

    default:
        Api::fail(422, 'Unknown action.');
}

Api::json(['incident' => Presenter::report(db_row('get_report', ['p_report_id' => $id]))]);

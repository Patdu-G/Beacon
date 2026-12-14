BEGIN;

CREATE VIEW user_details AS
SELECT
    u.user_id,
    full_name(u.first_name, u.middle_name, u.last_name) AS full_name,
    u.first_name,
    u.middle_name,
    u.last_name,
    u.gender,
    u.birth_date,
    u.mobile_no,
    u.purok_id,
    p.name AS purok_name,
    u.house_no,
    u.home_latitude,
    u.home_longitude,
    u.email,
    u.role,
    u.position,
    u.account_status,
    u.emergency_contact_name,
    u.emergency_contact_no,
    u.on_duty_since,
    u.last_active_at,
    u.created_at
FROM users u
LEFT JOIN puroks p ON p.purok_id = u.purok_id;

CREATE VIEW report_details AS
SELECT
    r.report_id,
    report_code(r.report_id) AS report_code,
    r.user_id,
    full_name(rep.first_name, rep.middle_name, rep.last_name) AS reporter_name,
    rep.mobile_no AS reporter_mobile,
    r.incident_type,
    r.purok_id,
    p.name AS purok_name,
    r.latitude,
    r.longitude,
    r.gps_accuracy_m,
    r.description,
    r.photo,
    r.status,
    r.created_at,
    r.main_report_id,
    report_code(r.main_report_id) AS main_report_code,
    (SELECT count(*) FROM reports x WHERE x.main_report_id = r.report_id) AS repeat_count,
    r.responder_id,
    full_name(res.first_name, res.middle_name, res.last_name) AS responder_name,
    res.position AS responder_position,
    res.mobile_no AS responder_mobile,
    r.responded_at,
    r.eta_minutes,
    r.arrived_at,
    r.outcome,
    r.anyone_hurt,
    r.resolution_note,
    r.resolution_photo,
    r.resolved_at
FROM reports r
LEFT JOIN puroks p   ON p.purok_id  = r.purok_id
LEFT JOIN users  rep ON rep.user_id = r.user_id
LEFT JOIN users  res ON res.user_id = r.responder_id;

COMMIT;

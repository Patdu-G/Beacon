BEGIN;

CREATE FUNCTION get_notifications(
    p_user_id  integer,
    p_limit    integer DEFAULT 10
)
RETURNS TABLE (
    notification_id  bigint,
    type             text,
    report_id        integer,
    report_code      text,
    incident_type    text,
    purok_name       text,
    status           text,
    reporter_name    text,
    responder_name   text,
    distance_m       integer,
    read_at          timestamptz,
    created_at       timestamptz,
    unread_count     bigint
)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        n.notification_id,
        n.type,
        n.report_id,
        report_code(n.report_id),
        r.incident_type,
        p.name,
        r.status,
        CASE WHEN n.type <> 'nearby'
             THEN full_name(rep.first_name, rep.middle_name, rep.last_name) END,
        full_name(res.first_name, res.middle_name, res.last_name),
        distance_m(me.home_latitude, me.home_longitude, r.latitude, r.longitude),
        n.read_at,
        n.created_at,
        count(*) FILTER (WHERE n.read_at IS NULL) OVER ()
    FROM notifications n
    JOIN users   me  ON me.user_id  = n.user_id
    JOIN reports r   ON r.report_id = n.report_id
    JOIN puroks  p   ON p.purok_id  = r.purok_id
    JOIN users   rep ON rep.user_id = r.user_id
    LEFT JOIN users res ON res.user_id = r.responder_id
    WHERE n.user_id = p_user_id
    ORDER BY n.created_at DESC, n.notification_id DESC
    LIMIT p_limit;
$$;

CREATE FUNCTION get_alerts(p_user_id integer)
RETURNS TABLE (
    report_id       integer,
    incident_type   text,
    purok_name      text,
    latitude        numeric,
    longitude       numeric,
    distance_m      integer,
    status          text,
    responder_name  text,
    created_at      timestamptz,
    responded_at    timestamptz,
    arrived_at      timestamptz,
    resolved_at     timestamptz,
    outcome         text
)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        r.report_id,
        r.incident_type,
        p.name,
        r.latitude,
        r.longitude,
        distance_m(me.home_latitude, me.home_longitude, r.latitude, r.longitude),
        r.status,
        full_name(res.first_name, res.middle_name, res.last_name),
        r.created_at,
        r.responded_at,
        r.arrived_at,
        r.resolved_at,
        r.outcome
    FROM notifications n
    JOIN users   me ON me.user_id  = n.user_id
    JOIN reports r  ON r.report_id = n.report_id
    JOIN puroks  p  ON p.purok_id  = r.purok_id
    LEFT JOIN users res ON res.user_id = r.responder_id
    WHERE n.user_id = p_user_id
      AND n.type = 'nearby'
    ORDER BY r.created_at DESC
    LIMIT 10;
$$;

CREATE FUNCTION get_active_incidents(p_user_id integer)
RETURNS TABLE (
    report_id      integer,
    incident_type  text,
    purok_name     text,
    latitude       numeric,
    longitude      numeric,
    distance_m     integer,
    status         text,
    created_at     timestamptz,
    is_mine        boolean
)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        r.report_id,
        r.incident_type,
        p.name,
        r.latitude,
        r.longitude,
        distance_m(me.home_latitude, me.home_longitude, r.latitude, r.longitude),
        r.status,
        r.created_at,
        r.user_id = me.user_id
    FROM users me
    JOIN reports r ON r.status <> 'resolved' AND r.main_report_id IS NULL
    JOIN puroks  p ON p.purok_id = r.purok_id
    WHERE me.user_id = p_user_id
      AND me.account_status = 'verified'
    ORDER BY r.created_at DESC
    LIMIT 50;
$$;

CREATE FUNCTION get_change_marker(p_user_id integer)
RETURNS text
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT CASE
        WHEN u.role = 'resident' THEN
            (SELECT coalesce(max(n.notification_id), 0) || '/' ||
                    coalesce(max(greatest(r.responded_at, r.arrived_at, r.resolved_at))::text, '')
             FROM notifications n
             JOIN reports r ON r.report_id = n.report_id
             WHERE n.user_id = u.user_id)
        ELSE
            (SELECT count(*) || '/' ||
                    coalesce(max(greatest(created_at, responded_at, arrived_at, resolved_at))::text, '')
             FROM reports
             WHERE status <> 'resolved' OR resolved_at >= current_date)
        END
    FROM users u
    WHERE u.user_id = p_user_id;
$$;

COMMIT;

--- DO NOT TOUCH THIS

BEGIN;

-- Drop the two views first. Every function that returns them
-- is dropped with them and created again below.
DROP VIEW IF EXISTS report_details CASCADE;
DROP VIEW IF EXISTS user_details CASCADE;


-- ============================================================
-- Part 1. Small calculations used everywhere
-- ============================================================

-- 142 -> 'BCN-0142' (the report number people see)
CREATE OR REPLACE FUNCTION report_code(p_report_id integer)
RETURNS text LANGUAGE sql IMMUTABLE
RETURN 'BCN-' || lpad(p_report_id::text, greatest(4, length(p_report_id::text)), '0');

-- 'Juan', 'Santos', 'Dela Cruz' -> 'Juan S. Dela Cruz'
CREATE OR REPLACE FUNCTION full_name(p_first text, p_middle text, p_last text)
RETURNS text LANGUAGE sql IMMUTABLE
RETURN concat_ws(' ', p_first, left(nullif(btrim(p_middle), ''), 1) || '.', p_last);

-- Meters between two map points (haversine formula)
CREATE OR REPLACE FUNCTION distance_m(lat1 numeric, lng1 numeric, lat2 numeric, lng2 numeric)
RETURNS integer LANGUAGE sql IMMUTABLE
RETURN round(2 * 6371000 * asin(sqrt(
           power(sin(radians(lat2 - lat1) / 2), 2)
         + cos(radians(lat1)) * cos(radians(lat2))
         * power(sin(radians(lng2 - lng1) / 2), 2))))::integer;

-- Residents within this many meters of an emergency are alerted
CREATE OR REPLACE FUNCTION nearby_radius_m()
RETURNS integer LANGUAGE sql IMMUTABLE
RETURN 500;

-- The purok whose pin is closest to a point, and how far it is
CREATE OR REPLACE FUNCTION nearest_purok(p_latitude numeric, p_longitude numeric)
RETURNS TABLE (purok_id integer, distance_m integer)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT p.purok_id, distance_m(p.latitude, p.longitude, p_latitude, p_longitude)
    FROM puroks p
    ORDER BY 2
    LIMIT 1;
$$;


-- ============================================================
-- Part 2. Views: join names to ids in one place
-- (used by the functions below; the website cannot read them)
-- ============================================================

CREATE VIEW user_details AS
SELECT u.user_id,
       full_name(u.first_name, u.middle_name, u.last_name) AS full_name,
       u.first_name, u.middle_name, u.last_name,
       u.gender, u.birth_date, u.mobile_no,
       u.purok_id, p.name AS purok_name, u.street, u.house_no,
       u.home_latitude, u.home_longitude,
       u.email, u.role, u.position, u.account_status,
       u.emergency_contact_name, u.emergency_contact_no,
       u.on_duty_since, u.last_active_at, u.created_at
FROM users u
LEFT JOIN puroks p ON p.purok_id = u.purok_id;

CREATE VIEW report_details AS
SELECT r.report_id,
       report_code(r.report_id) AS report_code,
       r.user_id,
       full_name(rep.first_name, rep.middle_name, rep.last_name) AS reporter_name,
       rep.mobile_no AS reporter_mobile,
       r.incident_type, r.purok_id, p.name AS purok_name,
       r.latitude, r.longitude, r.gps_accuracy_m,
       r.description, r.photo, r.status, r.created_at,
       r.main_report_id,
       report_code(r.main_report_id) AS main_report_code,
       (SELECT count(*) FROM reports x WHERE x.main_report_id = r.report_id) AS repeat_count,
       r.responder_id,
       full_name(res.first_name, res.middle_name, res.last_name) AS responder_name,
       res.position AS responder_position,
       res.mobile_no AS responder_mobile,
       r.responded_at, r.eta_minutes, r.arrived_at,
       r.outcome, r.anyone_hurt, r.resolution_note, r.resolution_photo, r.resolved_at
FROM reports r
LEFT JOIN puroks p   ON p.purok_id  = r.purok_id
LEFT JOIN users  rep ON rep.user_id = r.user_id
LEFT JOIN users  res ON res.user_id = r.responder_id;


-- ============================================================
-- Part 3. Lists that rarely change
-- ============================================================

CREATE OR REPLACE FUNCTION get_puroks()
RETURNS TABLE (purok_id integer, name text, latitude numeric, longitude numeric)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT purok_id, name, latitude, longitude FROM puroks ORDER BY name;
$$;

CREATE OR REPLACE FUNCTION get_hotlines()
RETURNS TABLE (hotline_id integer, name text, phone_no text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT hotline_id, name, phone_no FROM hotlines ORDER BY name;
$$;


-- ============================================================
-- Part 4. Users
-- ============================================================

-- Log in: the website checks the password itself (PHP password_verify)
CREATE OR REPLACE FUNCTION get_login(p_email text)
RETURNS TABLE (user_id integer, password_hash text, account_status text, role text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT user_id, password_hash, account_status, role
    FROM users
    WHERE email = lower(btrim(p_email));
$$;

CREATE OR REPLACE FUNCTION get_user(p_user_id integer)
RETURNS SETOF user_details
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT * FROM user_details WHERE user_id = p_user_id;
$$;

-- Users & Roles page. p_tab: all, resident, official, responder, admin or pending
CREATE OR REPLACE FUNCTION search_users(p_tab text DEFAULT 'all',
                                        p_limit integer DEFAULT 20,
                                        p_offset integer DEFAULT 0)
RETURNS SETOF user_details
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT *
    FROM user_details
    WHERE p_tab = 'all'
       OR (p_tab = 'pending' AND account_status = 'pending')
       OR role = p_tab
    ORDER BY account_status = 'pending' DESC, created_at DESC, user_id DESC
    LIMIT p_limit OFFSET p_offset;
$$;

-- Numbers on the Users & Roles tabs
CREATE OR REPLACE FUNCTION count_users()
RETURNS TABLE (all_users bigint, residents bigint, officials bigint,
               responders bigint, admins bigint, pending bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT count(*),
           count(*) FILTER (WHERE role = 'resident'),
           count(*) FILTER (WHERE role = 'official'),
           count(*) FILTER (WHERE role = 'responder'),
           count(*) FILTER (WHERE role = 'admin'),
           count(*) FILTER (WHERE account_status = 'pending')
    FROM users;
$$;


-- ============================================================
-- Part 5. Reports: search and filter
-- ============================================================

-- Helper (not for the website): the ids of reports that match
-- the filters, newest first. Empty filters (NULL) match everything.
--   p_search : report number, reporter, responder or purok
--   p_status : received, responding, resolved, or 'open' (not resolved)
--   p_from, p_to : dates, both included
CREATE OR REPLACE FUNCTION matching_report_ids(
    p_search text, p_type text, p_status text, p_purok_id integer,
    p_from date, p_to date, p_user_id integer,
    p_limit integer, p_offset integer)
RETURNS TABLE (report_id integer)
LANGUAGE sql STABLE SET search_path = public, pg_temp
AS $$
    SELECT r.report_id
    FROM reports r
    LEFT JOIN users  rep ON rep.user_id = r.user_id
    LEFT JOIN users  res ON res.user_id = r.responder_id
    LEFT JOIN puroks p   ON p.purok_id  = r.purok_id
    WHERE (p_type     IS NULL OR r.incident_type = p_type)
      AND (p_status   IS NULL OR r.status = p_status
                              OR (p_status = 'open' AND r.status <> 'resolved'))
      AND (p_purok_id IS NULL OR r.purok_id = p_purok_id)
      AND (p_from     IS NULL OR r.created_at >= p_from)
      AND (p_to       IS NULL OR r.created_at <  p_to + 1)
      AND (p_user_id  IS NULL OR r.user_id = p_user_id)
      AND (p_search   IS NULL
           OR r.report_id::text = ltrim(regexp_replace(upper(btrim(p_search)), '^#?(BCN-?)?', ''), '0')
           OR full_name(rep.first_name, rep.middle_name, rep.last_name) ILIKE '%' || p_search || '%'
           OR full_name(res.first_name, res.middle_name, res.last_name) ILIKE '%' || p_search || '%'
           OR p.name ILIKE '%' || p_search || '%')
    ORDER BY r.created_at DESC, r.report_id DESC
    LIMIT p_limit OFFSET p_offset;
$$;

-- Incident History, My Reports, CSV export
CREATE OR REPLACE FUNCTION search_reports(
    p_search text DEFAULT NULL, p_type text DEFAULT NULL, p_status text DEFAULT NULL,
    p_purok_id integer DEFAULT NULL, p_from date DEFAULT NULL, p_to date DEFAULT NULL,
    p_user_id integer DEFAULT NULL, p_limit integer DEFAULT 20, p_offset integer DEFAULT 0)
RETURNS SETOF report_details
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT d.*
    FROM matching_report_ids(p_search, p_type, p_status, p_purok_id, p_from, p_to,
                             p_user_id, p_limit, p_offset) WITH ORDINALITY AS m (report_id, n)
    JOIN report_details d ON d.report_id = m.report_id
    ORDER BY m.n;
$$;

-- How many reports match (for "Showing 1–9 of 38" and page numbers)
CREATE OR REPLACE FUNCTION count_reports(
    p_search text DEFAULT NULL, p_type text DEFAULT NULL, p_status text DEFAULT NULL,
    p_purok_id integer DEFAULT NULL, p_from date DEFAULT NULL, p_to date DEFAULT NULL,
    p_user_id integer DEFAULT NULL)
RETURNS bigint
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT count(*)
    FROM matching_report_ids(p_search, p_type, p_status, p_purok_id, p_from, p_to,
                             p_user_id, NULL, 0);
$$;

-- One report. Give p_user_id to only find it if that person sent it.
CREATE OR REPLACE FUNCTION get_report(p_report_id integer, p_user_id integer DEFAULT NULL)
RETURNS SETOF report_details
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT *
    FROM report_details
    WHERE report_id = p_report_id
      AND (p_user_id IS NULL OR user_id = p_user_id);
$$;

-- Live Dashboard: every open report, plus the ones resolved today
CREATE OR REPLACE FUNCTION get_live_reports()
RETURNS SETOF report_details
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT *
    FROM report_details
    WHERE status <> 'resolved' OR resolved_at >= current_date
    ORDER BY created_at DESC
    LIMIT 50;
$$;

-- Earlier reports that may be the same emergency: same type,
-- within 300 m, sent up to 2 hours before, and still open.
CREATE OR REPLACE FUNCTION find_similar_reports(p_report_id integer)
RETURNS SETOF report_details
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT d.*
    FROM reports me
    JOIN report_details d
      ON d.report_id <> me.report_id
     AND d.main_report_id IS NULL
     AND d.status <> 'resolved'
     AND d.incident_type = me.incident_type
     AND d.created_at BETWEEN me.created_at - interval '2 hours' AND me.created_at
     AND distance_m(d.latitude, d.longitude, me.latitude, me.longitude) <= 300
    WHERE me.report_id = p_report_id
      AND me.main_report_id IS NULL
      AND me.status = 'received'
    ORDER BY d.created_at
    LIMIT 5;
$$;


-- ============================================================
-- Part 6. Numbers for the dashboard and Analytics
-- Repeat reports are left out, so one fire counts once.
-- ============================================================

CREATE OR REPLACE FUNCTION get_dashboard_counts()
RETURNS TABLE (received bigint, responding bigint, resolved_today bigint,
               this_month bigint, last_month_same_days bigint,
               avg_response_today_min numeric)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT count(*) FILTER (WHERE status = 'received'),
           count(*) FILTER (WHERE status = 'responding'),
           count(*) FILTER (WHERE resolved_at >= current_date),
           count(*) FILTER (WHERE created_at >= date_trunc('month', now())),
           count(*) FILTER (WHERE created_at >= date_trunc('month', now()) - interval '1 month'
                              AND created_at <  now() - interval '1 month'),
           round(avg(extract(epoch FROM responded_at - created_at) / 60)
                 FILTER (WHERE resolved_at >= current_date), 1)
    FROM reports
    WHERE main_report_id IS NULL
      AND (status <> 'resolved'
           OR resolved_at >= current_date
           OR created_at  >= date_trunc('month', now()) - interval '1 month');
$$;

-- Helper (not for the website): main reports inside the Analytics filters
CREATE OR REPLACE FUNCTION analytics_reports(p_from date, p_to date, p_type text, p_purok_id integer)
RETURNS SETOF reports
LANGUAGE sql STABLE SET search_path = public, pg_temp
AS $$
    SELECT *
    FROM reports
    WHERE main_report_id IS NULL
      AND (p_from     IS NULL OR created_at >= p_from)
      AND (p_to       IS NULL OR created_at <  p_to + 1)
      AND (p_type     IS NULL OR incident_type = p_type)
      AND (p_purok_id IS NULL OR purok_id = p_purok_id);
$$;

-- The four tiles at the top of Analytics
CREATE OR REPLACE FUNCTION report_summary(p_from date DEFAULT NULL, p_to date DEFAULT NULL,
                                          p_type text DEFAULT NULL, p_purok_id integer DEFAULT NULL)
RETURNS TABLE (total bigint, open bigint, resolved bigint,
               avg_response_min numeric, avg_resolve_min numeric)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT count(*),
           count(*) FILTER (WHERE status <> 'resolved'),
           count(*) FILTER (WHERE status = 'resolved'),
           round(avg(extract(epoch FROM responded_at - created_at) / 60), 1),
           round(avg(extract(epoch FROM resolved_at  - created_at) / 60), 1)
    FROM analytics_reports(p_from, p_to, p_type, p_purok_id);
$$;

-- Counts for one chart, with zero for empty groups.
-- p_group: day (YYYY-MM-DD), hour (0–23), time_block (0–5 = 4-hour blocks),
--          type (fire, medical, ...) or purok (purok name)
CREATE OR REPLACE FUNCTION report_counts(p_group text,
                                         p_from date DEFAULT NULL, p_to date DEFAULT NULL,
                                         p_type text DEFAULT NULL, p_purok_id integer DEFAULT NULL)
RETURNS TABLE (label text, total bigint)
LANGUAGE plpgsql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
DECLARE
    v_from date;
BEGIN
    IF p_group = 'day' THEN
        v_from := coalesce(p_from,
                           (SELECT min(created_at)::date FROM analytics_reports(NULL, p_to, p_type, p_purok_id)),
                           current_date);
        RETURN QUERY
            SELECT d::date::text, count(r.report_id)
            FROM generate_series(v_from, coalesce(p_to, current_date), interval '1 day') AS d
            LEFT JOIN analytics_reports(p_from, p_to, p_type, p_purok_id) r ON r.created_at::date = d::date
            GROUP BY d ORDER BY d;

    ELSIF p_group = 'hour' THEN
        RETURN QUERY
            SELECT h::text, count(r.report_id)
            FROM generate_series(0, 23) AS h
            LEFT JOIN analytics_reports(p_from, p_to, p_type, p_purok_id) r ON extract(hour FROM r.created_at) = h
            GROUP BY h ORDER BY h;

    ELSIF p_group = 'time_block' THEN
        RETURN QUERY
            SELECT b::text, count(r.report_id)
            FROM generate_series(0, 5) AS b
            LEFT JOIN analytics_reports(p_from, p_to, p_type, p_purok_id) r ON floor(extract(hour FROM r.created_at) / 4) = b
            GROUP BY b ORDER BY b;

    ELSIF p_group = 'type' THEN
        RETURN QUERY
            SELECT t.type, count(r.report_id)
            FROM unnest(ARRAY['fire', 'medical', 'crime', 'disaster']) WITH ORDINALITY AS t (type, n)
            LEFT JOIN analytics_reports(p_from, p_to, p_type, p_purok_id) r ON r.incident_type = t.type
            GROUP BY t.type, t.n ORDER BY t.n;

    ELSIF p_group = 'purok' THEN
        RETURN QUERY
            SELECT p.name::text, count(r.report_id)
            FROM puroks p
            LEFT JOIN analytics_reports(p_from, p_to, p_type, p_purok_id) r ON r.purok_id = p.purok_id
            GROUP BY p.name ORDER BY p.name;

    ELSE
        RAISE EXCEPTION 'Unknown chart group: %', p_group;
    END IF;
END;
$$;

-- Responders table on Analytics
CREATE OR REPLACE FUNCTION responder_summary(p_from date DEFAULT NULL, p_to date DEFAULT NULL,
                                             p_type text DEFAULT NULL, p_purok_id integer DEFAULT NULL)
RETURNS TABLE (responder_name text, handled bigint,
               avg_response_min numeric, avg_resolve_min numeric)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT full_name(u.first_name, u.middle_name, u.last_name),
           count(*),
           round(avg(extract(epoch FROM r.responded_at - r.created_at) / 60), 1),
           round(avg(extract(epoch FROM r.resolved_at  - r.created_at) / 60), 1)
    FROM analytics_reports(p_from, p_to, p_type, p_purok_id) r
    JOIN users u ON u.user_id = r.responder_id
    GROUP BY u.user_id
    ORDER BY count(*) DESC, 1;
$$;


-- ============================================================
-- Part 7. Notifications and alerts
-- ============================================================

-- The bell. A "nearby" alert never shows who reported it.
CREATE OR REPLACE FUNCTION get_notifications(p_user_id integer, p_limit integer DEFAULT 10)
RETURNS TABLE (notification_id bigint, type text, report_id integer, report_code text,
               incident_type text, purok_name text, status text,
               reporter_name text, responder_name text, distance_m integer,
               read_at timestamptz, created_at timestamptz, unread_count bigint)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT n.notification_id, n.type, n.report_id, report_code(n.report_id),
           r.incident_type, p.name, r.status,
           CASE WHEN n.type <> 'nearby'
                THEN full_name(rep.first_name, rep.middle_name, rep.last_name) END,
           full_name(res.first_name, res.middle_name, res.last_name),
           distance_m(me.home_latitude, me.home_longitude, r.latitude, r.longitude),
           n.read_at, n.created_at,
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

-- Emergencies near a resident's home (the red banner and alert page).
-- No reporter name, no description, no photo.
CREATE OR REPLACE FUNCTION get_alerts(p_user_id integer)
RETURNS TABLE (report_id integer, incident_type text, purok_name text,
               latitude numeric, longitude numeric, distance_m integer, status text,
               responder_name text, created_at timestamptz, responded_at timestamptz,
               arrived_at timestamptz, resolved_at timestamptz, outcome text)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT r.report_id, r.incident_type, p.name, r.latitude, r.longitude,
           distance_m(me.home_latitude, me.home_longitude, r.latitude, r.longitude),
           r.status,
           full_name(res.first_name, res.middle_name, res.last_name),
           r.created_at, r.responded_at, r.arrived_at, r.resolved_at, r.outcome
    FROM notifications n
    JOIN users   me ON me.user_id  = n.user_id
    JOIN reports r  ON r.report_id = n.report_id
    JOIN puroks  p  ON p.purok_id  = r.purok_id
    LEFT JOIN users res ON res.user_id = r.responder_id
    WHERE n.user_id = p_user_id AND n.type = 'nearby'
    ORDER BY r.created_at DESC
    LIMIT 10;
$$;

-- Resident home map: every open emergency in the barangay, so residents
-- know what is happening outside. Repeats are left out. No reporter
-- name, description or photo. Empty until the account is verified.
CREATE OR REPLACE FUNCTION get_active_incidents(p_user_id integer)
RETURNS TABLE (report_id integer, incident_type text, purok_name text,
               latitude numeric, longitude numeric, distance_m integer,
               status text, created_at timestamptz, is_mine boolean)
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT r.report_id, r.incident_type, p.name, r.latitude, r.longitude,
           distance_m(me.home_latitude, me.home_longitude, r.latitude, r.longitude),
           r.status, r.created_at, r.user_id = me.user_id
    FROM users me
    JOIN reports r ON r.status <> 'resolved' AND r.main_report_id IS NULL
    JOIN puroks  p ON p.purok_id = r.purok_id
    WHERE me.user_id = p_user_id AND me.account_status = 'verified'
    ORDER BY r.created_at DESC
    LIMIT 50;
$$;

-- A short text that changes when something new happens for this
-- person. Open pages check it every few seconds and reload if it changed.
CREATE OR REPLACE FUNCTION get_change_marker(p_user_id integer)
RETURNS text
LANGUAGE sql STABLE SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    SELECT CASE
        WHEN u.role = 'resident' THEN   -- new notifications, or a status change on an alert near home
            (SELECT coalesce(max(n.notification_id), 0) || '/' ||
                    coalesce(max(greatest(r.responded_at, r.arrived_at, r.resolved_at))::text, '')
             FROM notifications n
             JOIN reports r ON r.report_id = n.report_id
             WHERE n.user_id = u.user_id)
        ELSE
            (SELECT count(*) || '/' || coalesce(max(greatest(created_at, responded_at, arrived_at, resolved_at))::text, '')
             FROM reports
             WHERE status <> 'resolved' OR resolved_at >= current_date)
        END
    FROM users u
    WHERE u.user_id = p_user_id;
$$;

COMMIT;

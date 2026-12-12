-- USE THIS FILE.
-- ############################################################

BEGIN;


-- ############################################################
-- PART 1
-- Tables
-- ############################################################

-- ------------------------------------------------------------
-- 1. puroks
-- ------------------------------------------------------------
CREATE TABLE puroks (
    purok_id   integer GENERATED ALWAYS AS IDENTITY,
    name       varchar(100)  NOT NULL,
    latitude   numeric(10,7) NOT NULL,
    longitude  numeric(10,7) NOT NULL,

    CONSTRAINT pk_puroks           PRIMARY KEY (purok_id),
    CONSTRAINT uq_puroks_name      UNIQUE (name),
    CONSTRAINT ck_puroks_name      CHECK (btrim(name) <> ''),
    CONSTRAINT ck_puroks_latitude  CHECK (latitude  BETWEEN -90  AND 90),
    CONSTRAINT ck_puroks_longitude CHECK (longitude BETWEEN -180 AND 180)
);

-- ------------------------------------------------------------
-- 2. users (residents and staff)
-- ------------------------------------------------------------
CREATE TABLE users (
    user_id                 integer GENERATED ALWAYS AS IDENTITY,
    first_name              varchar(100) NOT NULL,
    middle_name             varchar(100),
    last_name               varchar(100) NOT NULL,
    gender                  varchar(10)  NOT NULL,
    birth_date              date         NOT NULL,
    mobile_no               varchar(13)  NOT NULL,
    purok_id                integer      NOT NULL,
    street                  varchar(150),          -- optional (not asked at sign-up)
    house_no                integer      NOT NULL,
    home_latitude           numeric(10,7),
    home_longitude          numeric(10,7),
    email                   varchar(190) NOT NULL,
    password_hash           varchar(255) NOT NULL,
    role                    varchar(20)  NOT NULL DEFAULT 'resident',
    position                varchar(120),
    account_status          varchar(20)  NOT NULL DEFAULT 'pending',
    emergency_contact_name  varchar(150),
    emergency_contact_no    varchar(13),
    on_duty_since           timestamptz,
    last_active_at          timestamptz,
    created_at              timestamptz  NOT NULL DEFAULT now(),

    CONSTRAINT pk_users PRIMARY KEY (user_id),
    CONSTRAINT uq_users_email UNIQUE (email),
    CONSTRAINT fk_users_purok FOREIGN KEY (purok_id)
        REFERENCES puroks (purok_id) ON DELETE RESTRICT,

    -- Required text cannot be only spaces
    CONSTRAINT ck_users_required_text CHECK (
        btrim(first_name) <> '' AND btrim(last_name) <> ''
        AND btrim(password_hash) <> ''
    ),
    CONSTRAINT ck_users_house_no CHECK (house_no BETWEEN 1 AND 999),
    CONSTRAINT ck_users_gender CHECK (gender IN ('Male', 'Female')),
    CONSTRAINT ck_users_birth_date CHECK (
        birth_date BETWEEN DATE '1900-01-01' AND CURRENT_DATE
    ),
    -- +639 followed by 9 digits, e.g. +639171234567
    CONSTRAINT ck_users_mobile_no CHECK (mobile_no ~ '^\+639[0-9]{9}$'),
    CONSTRAINT ck_users_emergency_no CHECK (
        emergency_contact_no IS NULL
        OR emergency_contact_no ~ '^\+639[0-9]{9}$'
    ),
    -- Lowercase, with one @ and no spaces
    CONSTRAINT ck_users_email CHECK (
        email = lower(email) AND email ~ '^[^@[:space:]]+@[^@[:space:]]+$'
    ),
    CONSTRAINT ck_users_role CHECK (
        role IN ('admin', 'official', 'responder', 'resident')
    ),
    CONSTRAINT ck_users_account_status CHECK (
        account_status IN ('pending', 'verified')
    ),
    -- Only residents wait for verification
    CONSTRAINT ck_users_staff_verified CHECK (
        role = 'resident' OR account_status = 'verified'
    ),
    -- Only staff have a position
    CONSTRAINT ck_users_position CHECK (
        role <> 'resident' OR position IS NULL
    ),
    -- Only responders go on duty
    CONSTRAINT ck_users_on_duty CHECK (
        role = 'responder' OR on_duty_since IS NULL
    ),
    -- The home pin needs both numbers. Residents must have one.
    CONSTRAINT ck_users_home_pin CHECK (
        (home_latitude IS NULL) = (home_longitude IS NULL)
        AND (role <> 'resident' OR home_latitude IS NOT NULL)
    ),
    CONSTRAINT ck_users_home_latitude  CHECK (home_latitude  BETWEEN -90  AND 90),
    CONSTRAINT ck_users_home_longitude CHECK (home_longitude BETWEEN -180 AND 180)
);

-- ------------------------------------------------------------
-- 3. reports (one row holds the whole life of a report)
-- ------------------------------------------------------------
CREATE TABLE reports (
    -- Saved when the resident sends it
    report_id         integer GENERATED ALWAYS AS IDENTITY,
    user_id           integer       NOT NULL,
    incident_type     varchar(20)   NOT NULL,
    purok_id          integer       NOT NULL,
    latitude          numeric(10,7) NOT NULL,
    longitude         numeric(10,7) NOT NULL,
    gps_accuracy_m    integer,       -- 10 = within 10 m. Empty = pin not from GPS
    description       text,
    photo             varchar(255),
    status            varchar(20)   NOT NULL DEFAULT 'received',
    created_at        timestamptz   NOT NULL DEFAULT now(),

    -- Saved when staff confirm this repeats another report.
    -- Empty = this is the main report.
    main_report_id    integer,

    -- Saved when a responder takes it
    responder_id      integer,
    responded_at      timestamptz,
    eta_minutes       smallint,
    arrived_at        timestamptz,

    -- Saved when it is resolved
    outcome           varchar(20),
    anyone_hurt       boolean,
    resolution_note   text,
    resolution_photo  varchar(255),
    resolved_at       timestamptz,

    CONSTRAINT pk_reports PRIMARY KEY (report_id),
    CONSTRAINT fk_reports_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_reports_purok FOREIGN KEY (purok_id)
        REFERENCES puroks (purok_id) ON DELETE RESTRICT,
    CONSTRAINT fk_reports_responder FOREIGN KEY (responder_id)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_reports_main_report FOREIGN KEY (main_report_id)
        REFERENCES reports (report_id) ON DELETE RESTRICT,

    CONSTRAINT ck_reports_incident_type CHECK (
        incident_type IN ('fire', 'medical', 'crime', 'disaster')
    ),
    CONSTRAINT ck_reports_latitude     CHECK (latitude  BETWEEN -90  AND 90),
    CONSTRAINT ck_reports_longitude    CHECK (longitude BETWEEN -180 AND 180),
    CONSTRAINT ck_reports_gps_accuracy CHECK (gps_accuracy_m >= 0),
    CONSTRAINT ck_reports_status CHECK (
        status IN ('received', 'responding', 'resolved')
    ),
    -- A report cannot be a repeat of itself
    CONSTRAINT ck_reports_main_report CHECK (main_report_id <> report_id),
    CONSTRAINT ck_reports_eta CHECK (eta_minutes >= 0),
    CONSTRAINT ck_reports_outcome CHECK (
        outcome IN ('on_site', 'turned_over', 'false_alarm')
    ),

    -- Received: nobody has taken it yet.
    -- Responding and resolved: the responder and time are required.
    CONSTRAINT ck_reports_responder_details CHECK (
        (status = 'received'
            AND responder_id IS NULL AND responded_at IS NULL
            AND eta_minutes IS NULL AND arrived_at IS NULL)
        OR
        (status <> 'received'
            AND responder_id IS NOT NULL AND responded_at IS NOT NULL)
    ),
    -- Resolved: the outcome details are required. Before that, they stay empty.
    CONSTRAINT ck_reports_resolution_details CHECK (
        (status = 'resolved'
            AND outcome IS NOT NULL AND anyone_hurt IS NOT NULL
            AND resolution_note IS NOT NULL AND btrim(resolution_note) <> ''
            AND resolved_at IS NOT NULL)
        OR
        (status <> 'resolved'
            AND outcome IS NULL AND anyone_hurt IS NULL
            AND resolution_note IS NULL AND resolution_photo IS NULL
            AND resolved_at IS NULL)
    ),
    -- The times must be in order. Empty times are skipped.
    CONSTRAINT ck_reports_time_order CHECK (
        responded_at >= created_at
        AND arrived_at >= responded_at
        AND resolved_at >= responded_at
        AND resolved_at >= arrived_at
    )
);

-- ------------------------------------------------------------
-- 4. notifications (one row for each person told about a report)
-- ------------------------------------------------------------
CREATE TABLE notifications (
    notification_id  bigint GENERATED ALWAYS AS IDENTITY,
    user_id          integer     NOT NULL,
    report_id        integer     NOT NULL,
    type             varchar(20) NOT NULL,
    read_at          timestamptz,
    created_at       timestamptz NOT NULL DEFAULT now(),

    CONSTRAINT pk_notifications PRIMARY KEY (notification_id),
    -- Nobody is told the same thing twice
    CONSTRAINT uq_notifications_once UNIQUE (user_id, report_id, type),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_report FOREIGN KEY (report_id)
        REFERENCES reports (report_id) ON DELETE CASCADE,
    CONSTRAINT ck_notifications_type CHECK (
        type IN ('new_report', 'nearby', 'received', 'responding', 'resolved')
    )
);

-- ------------------------------------------------------------
-- 5. push_devices (phones and browsers to notify)
-- ------------------------------------------------------------
CREATE TABLE push_devices (
    device_id   integer GENERATED ALWAYS AS IDENTITY,
    user_id     integer     NOT NULL,
    push_token  text        NOT NULL,
    created_at  timestamptz NOT NULL DEFAULT now(),

    CONSTRAINT pk_push_devices PRIMARY KEY (device_id),
    CONSTRAINT uq_push_devices_token UNIQUE (push_token),
    CONSTRAINT fk_push_devices_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT ck_push_devices_token CHECK (btrim(push_token) <> '')
);

-- ------------------------------------------------------------
-- 6. role_changes (who changed a user's role, and when)
-- ------------------------------------------------------------
CREATE TABLE role_changes (
    role_change_id  integer GENERATED ALWAYS AS IDENTITY,
    user_id         integer     NOT NULL,
    old_role        varchar(20) NOT NULL,
    new_role        varchar(20) NOT NULL,
    changed_by      integer     NOT NULL,
    changed_at      timestamptz NOT NULL DEFAULT now(),

    CONSTRAINT pk_role_changes PRIMARY KEY (role_change_id),
    CONSTRAINT fk_role_changes_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_role_changes_changed_by FOREIGN KEY (changed_by)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    CONSTRAINT ck_role_changes_old_role CHECK (
        old_role IN ('admin', 'official', 'responder', 'resident')
    ),
    CONSTRAINT ck_role_changes_new_role CHECK (
        new_role IN ('admin', 'official', 'responder', 'resident')
    ),
    CONSTRAINT ck_role_changes_different CHECK (old_role <> new_role)
);

-- ------------------------------------------------------------
-- 7. hotlines (emergency numbers)
-- ------------------------------------------------------------
CREATE TABLE hotlines (
    hotline_id  integer GENERATED ALWAYS AS IDENTITY,
    name        varchar(150) NOT NULL,
    phone_no    varchar(20)  NOT NULL,

    CONSTRAINT pk_hotlines PRIMARY KEY (hotline_id),
    CONSTRAINT ck_hotlines_name     CHECK (btrim(name) <> ''),
    CONSTRAINT ck_hotlines_phone_no CHECK (btrim(phone_no) <> '')
);

-- ------------------------------------------------------------
-- Starting data: the 7 puroks of Barangay Wawa
-- The pins are PLACEHOLDERS inside Barangay Wawa, not the real
-- locations. Update these rows later. Do not delete them.
-- ------------------------------------------------------------
INSERT INTO puroks (name, latitude, longitude) VALUES
    ('Purok 1', 14.0648, 121.0750),
    ('Purok 2', 14.0680, 121.0820),
    ('Purok 3', 14.0615, 121.0757),
    ('Purok 4', 14.0635, 121.0795),
    ('Purok 5', 14.0635, 121.0840),
    ('Purok 6', 14.0590, 121.0818),
    ('Purok 7', 14.0660, 121.0775);



-- ############################################################
-- PART 2
-- Functions. The website never reads the tables directly; it calls these.
-- SECURITY DEFINER = the function runs with its owner's rights, so the
-- website's account only needs permission to run it, not table access.
-- ############################################################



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



-- ############################################################
-- PART 3
-- Stored procedures. Every change the website makes goes through one.
-- Each checks who is asking, checks the details, turns database errors
-- into plain messages, and saves everything or nothing.
-- In update procedures, NULL means "keep what is saved" and '' means "clear it".
-- ############################################################

-- ============================================================
-- Part 1. Helpers (not for the website)
-- ============================================================

-- Stops with a message unless the person is verified and has one of the roles
CREATE OR REPLACE FUNCTION require_role(p_user_id integer, VARIADIC p_roles text[])
RETURNS void
LANGUAGE plpgsql STABLE SET search_path = public, pg_temp
AS $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM users
                   WHERE user_id = p_user_id
                     AND account_status = 'verified'
                     AND role = ANY (p_roles)) THEN
        RAISE EXCEPTION 'You are not allowed to do this.';
    END IF;
END;
$$;

-- Turns a broken rule from 1_schema.sql into a message people understand
CREATE OR REPLACE FUNCTION constraint_message(p_constraint text)
RETURNS text LANGUAGE sql IMMUTABLE
RETURN CASE p_constraint
    WHEN 'uq_users_email'           THEN 'An account with this email already exists.'
    WHEN 'ck_users_email'           THEN 'Enter a valid email address.'
    WHEN 'ck_users_gender'          THEN 'Choose Male or Female.'
    WHEN 'ck_users_birth_date'      THEN 'Enter a valid birthdate.'
    WHEN 'ck_users_mobile_no'       THEN 'Enter a valid mobile number, like 0917 123 4567.'
    WHEN 'ck_users_emergency_no'    THEN 'Enter a valid emergency contact number, like 0917 123 4567.'
    WHEN 'ck_users_required_text'   THEN 'Fill in every required field.'
    WHEN 'ck_users_home_pin'        THEN 'Place your home on the map.'
    WHEN 'fk_users_purok'           THEN 'Choose a purok.'
    WHEN 'ck_users_role'            THEN 'Choose a valid role.'
    WHEN 'fk_reports_purok'         THEN 'Choose a purok.'
    WHEN 'ck_reports_incident_type' THEN 'Choose fire, medical, crime or disaster.'
    WHEN 'ck_reports_outcome'       THEN 'Choose an outcome.'
    WHEN 'ck_reports_eta'           THEN 'The arrival estimate cannot be negative.'
    WHEN 'ck_reports_resolution_details' THEN 'Fill in the outcome, whether anyone was hurt, and what happened.'
    WHEN 'fk_reports_user'          THEN 'This account has reports, so it cannot be removed.'
    ELSE 'Some details are not valid. Please check them and try again.'
END;

-- Checks shared by sign up, add user and edit profile
CREATE OR REPLACE FUNCTION check_person(p_first_name text, p_last_name text, p_birth_date date,
                                        p_home_latitude numeric, p_home_longitude numeric)
RETURNS void
LANGUAGE plpgsql STABLE SET search_path = public, pg_temp
AS $$
BEGIN
    IF btrim(coalesce(p_first_name, '')) = '' OR btrim(coalesce(p_last_name, '')) = '' THEN
        RAISE EXCEPTION 'Enter your first and last name.';
    END IF;
    IF p_birth_date > current_date THEN
        RAISE EXCEPTION 'The birthdate cannot be in the future.';
    END IF;
    IF p_birth_date > current_date - interval '12 years' THEN
        RAISE EXCEPTION 'You must be at least 12 years old to register.';
    END IF;
    IF p_home_latitude IS NOT NULL
       AND (SELECT distance_m FROM nearest_purok(p_home_latitude, p_home_longitude)) > 1500 THEN
        RAISE EXCEPTION 'The home pin is outside Barangay Wawa. Move it to your house.';
    END IF;
END;
$$;


-- ============================================================
-- Part 2. Accounts
-- ============================================================

-- CREATE a user.
--   p_actor_id NULL  = a resident signing up (waits for verification)
--   p_actor_id given = an admin adding someone (verified right away)
CREATE OR REPLACE PROCEDURE create_user(
    p_actor_id integer,
    p_first_name text, p_middle_name text, p_last_name text,
    p_gender text, p_birth_date date, p_mobile_no text,
    p_purok_id integer, p_street text, p_house_no integer,
    p_home_latitude numeric, p_home_longitude numeric,
    p_email text, p_password_hash text,
    p_role text DEFAULT 'resident', p_position text DEFAULT NULL,
    INOUT p_user_id integer DEFAULT NULL)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
DECLARE
    v_constraint text;
BEGIN
    IF p_actor_id IS NULL THEN
        IF p_role <> 'resident' THEN
            RAISE EXCEPTION 'Only residents can sign up. Staff accounts are added by the admin.';
        END IF;
    ELSE
        PERFORM require_role(p_actor_id, 'admin');
    END IF;
    -- At most 2 admins at a time. The lock makes two promotions at the same
    -- moment wait for each other, so both cannot slip past the count.
    IF p_role = 'admin' THEN
        PERFORM pg_advisory_xact_lock(hashtext('beacon_admin_limit'));
        IF (SELECT count(*) FROM users WHERE role = 'admin') >= 2 THEN
            RAISE EXCEPTION 'There can be at most 2 admins. Remove access from an admin first.';
        END IF;
    END IF;
    PERFORM check_person(p_first_name, p_last_name, p_birth_date, p_home_latitude, p_home_longitude);
    IF p_house_no IS NULL OR p_house_no NOT BETWEEN 1 AND 999 THEN
        RAISE EXCEPTION 'Enter the house number using numbers only, up to 3 digits.';
    END IF;

    INSERT INTO users (first_name, middle_name, last_name, gender, birth_date, mobile_no,
                       purok_id, street, house_no, home_latitude, home_longitude,
                       email, password_hash, role, position, account_status)
    VALUES (p_first_name, p_middle_name, p_last_name, p_gender, p_birth_date, p_mobile_no,
            p_purok_id, p_street, p_house_no, p_home_latitude, p_home_longitude,
            p_email, p_password_hash, p_role,
            CASE WHEN p_role <> 'resident' THEN nullif(btrim(p_position), '') END,
            CASE WHEN p_actor_id IS NULL THEN 'pending' ELSE 'verified' END)
    RETURNING user_id INTO p_user_id;
EXCEPTION
    WHEN unique_violation OR check_violation OR foreign_key_violation OR not_null_violation THEN
        GET STACKED DIAGNOSTICS v_constraint = CONSTRAINT_NAME;
        RAISE EXCEPTION '%', constraint_message(v_constraint);
END;
$$;

-- UPDATE a user's details. A person can edit themself; an admin can edit anyone.
-- The position is only saved when an admin edits a staff member.
CREATE OR REPLACE PROCEDURE update_user(
    p_actor_id integer, p_user_id integer,
    p_first_name text, p_middle_name text, p_last_name text,
    p_gender text, p_birth_date date, p_mobile_no text,
    p_purok_id integer, p_street text, p_house_no integer,
    p_home_latitude numeric DEFAULT NULL, p_home_longitude numeric DEFAULT NULL,
    p_position text DEFAULT NULL,
    p_emergency_contact_name text DEFAULT NULL, p_emergency_contact_no text DEFAULT NULL)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
DECLARE
    v_constraint text;
    v_is_admin boolean;
BEGIN
    v_is_admin := EXISTS (SELECT 1 FROM users WHERE user_id = p_actor_id
                          AND role = 'admin' AND account_status = 'verified');
    IF p_actor_id IS DISTINCT FROM p_user_id AND NOT v_is_admin THEN
        RAISE EXCEPTION 'You are not allowed to do this.';
    END IF;
    PERFORM check_person(p_first_name, p_last_name, p_birth_date, p_home_latitude, p_home_longitude);
    IF p_house_no IS NULL OR p_house_no NOT BETWEEN 1 AND 999 THEN
        RAISE EXCEPTION 'Enter the house number using numbers only, up to 3 digits.';
    END IF;

    UPDATE users SET
        first_name     = p_first_name,
        middle_name    = coalesce(p_middle_name, middle_name),
        last_name      = p_last_name,
        gender         = p_gender,
        birth_date     = p_birth_date,
        mobile_no      = p_mobile_no,
        purok_id       = p_purok_id,
        street         = p_street,
        house_no       = p_house_no,
        home_latitude  = coalesce(p_home_latitude,  home_latitude),
        home_longitude = coalesce(p_home_longitude, home_longitude),
        position       = CASE WHEN v_is_admin AND role <> 'resident' AND p_position IS NOT NULL
                              THEN nullif(btrim(p_position), '') ELSE position END,
        emergency_contact_name = coalesce(p_emergency_contact_name, emergency_contact_name),
        emergency_contact_no   = coalesce(p_emergency_contact_no,   emergency_contact_no)
    WHERE user_id = p_user_id;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'This account no longer exists.';
    END IF;
EXCEPTION
    WHEN check_violation OR foreign_key_violation OR not_null_violation THEN
        GET STACKED DIAGNOSTICS v_constraint = CONSTRAINT_NAME;
        RAISE EXCEPTION '%', constraint_message(v_constraint);
END;
$$;

-- UPDATE: an admin verifies a resident who signed up
CREATE OR REPLACE PROCEDURE verify_user(p_admin_id integer, p_user_id integer)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
BEGIN
    PERFORM require_role(p_admin_id, 'admin');
    UPDATE users SET account_status = 'verified'
    WHERE user_id = p_user_id AND account_status = 'pending';
    IF NOT FOUND THEN
        RAISE EXCEPTION 'This account is not waiting for verification.';
    END IF;
END;
$$;

-- DELETE: an admin rejects a resident who signed up.
-- Only accounts still waiting for verification can be removed.
CREATE OR REPLACE PROCEDURE reject_user(p_admin_id integer, p_user_id integer)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
DECLARE
    v_constraint text;
BEGIN
    PERFORM require_role(p_admin_id, 'admin');
    DELETE FROM users WHERE user_id = p_user_id AND account_status = 'pending';
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Only accounts waiting for verification can be rejected.';
    END IF;
EXCEPTION
    WHEN foreign_key_violation THEN
        GET STACKED DIAGNOSTICS v_constraint = CONSTRAINT_NAME;
        RAISE EXCEPTION '%', constraint_message(v_constraint);
END;
$$;

-- UPDATE: an admin changes someone's role. The change is logged by a trigger.
CREATE OR REPLACE PROCEDURE set_user_role(p_admin_id integer, p_user_id integer,
                                          p_role text, p_position text DEFAULT NULL)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
DECLARE
    v_user users;
    v_constraint text;
BEGIN
    PERFORM require_role(p_admin_id, 'admin');
    IF p_admin_id = p_user_id THEN
        RAISE EXCEPTION 'You cannot change your own role.';
    END IF;

    SELECT * INTO v_user FROM users WHERE user_id = p_user_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'This account no longer exists.';
    END IF;
    IF v_user.role = p_role THEN
        RETURN;
    END IF;

    -- At most 2 admins at a time. The lock makes two promotions at the same
    -- moment wait for each other, so both cannot slip past the count.
    IF p_role = 'admin' THEN
        PERFORM pg_advisory_xact_lock(hashtext('beacon_admin_limit'));
        IF (SELECT count(*) FROM users WHERE role = 'admin') >= 2 THEN
            RAISE EXCEPTION 'There can be at most 2 admins. Remove access from an admin first.';
        END IF;
    END IF;
    IF p_role = 'resident' AND v_user.home_latitude IS NULL THEN
        RAISE EXCEPTION '% has no home pin, so they cannot be a resident. Edit their details first.',
            full_name(v_user.first_name, v_user.middle_name, v_user.last_name);
    END IF;

    -- Tell the audit trigger who made the change (only for this transaction)
    PERFORM set_config('beacon.actor_id', p_admin_id::text, true);

    UPDATE users SET
        role           = p_role,
        account_status = 'verified',
        position       = CASE WHEN p_role = 'resident' THEN NULL
                              ELSE coalesce(nullif(btrim(p_position), ''), position) END,
        on_duty_since  = CASE WHEN p_role = 'responder' THEN on_duty_since END
    WHERE user_id = p_user_id;
EXCEPTION
    WHEN check_violation THEN
        GET STACKED DIAGNOSTICS v_constraint = CONSTRAINT_NAME;
        RAISE EXCEPTION '%', constraint_message(v_constraint);
END;
$$;

-- UPDATE: save a new password (the website checks the old one first)
CREATE OR REPLACE PROCEDURE change_password(p_user_id integer, p_password_hash text)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
BEGIN
    IF btrim(coalesce(p_password_hash, '')) = '' THEN
        RAISE EXCEPTION 'Enter a new password.';
    END IF;
    UPDATE users SET password_hash = p_password_hash WHERE user_id = p_user_id;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'This account no longer exists.';
    END IF;
END;
$$;

-- UPDATE: remember when someone last used BEACON (at most once a minute)
CREATE OR REPLACE PROCEDURE record_activity(p_user_id integer)
LANGUAGE sql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    UPDATE users SET last_active_at = now()
    WHERE user_id = p_user_id
      AND (last_active_at IS NULL OR last_active_at < now() - interval '1 minute');
$$;

-- UPDATE: a responder goes on or off duty (only on-duty responders get new alerts)
CREATE OR REPLACE PROCEDURE set_duty(p_responder_id integer, p_on_duty boolean)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
BEGIN
    PERFORM require_role(p_responder_id, 'responder');
    UPDATE users
    SET on_duty_since = CASE WHEN p_on_duty THEN coalesce(on_duty_since, now()) END
    WHERE user_id = p_responder_id;
END;
$$;


-- ============================================================
-- Part 3. Reports
-- ============================================================

-- CREATE a report. Notifications are sent by a trigger.
--   p_purok_id NULL = use the purok whose pin is closest
--   p_gps_accuracy_m NULL = the pin did not come from GPS
CREATE OR REPLACE PROCEDURE create_report(
    p_user_id integer, p_incident_type text,
    p_latitude numeric, p_longitude numeric, p_gps_accuracy_m integer,
    p_purok_id integer, p_description text, p_photo text,
    INOUT p_report_id integer DEFAULT NULL)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
DECLARE
    v_constraint text;
    v_recent reports;
BEGIN
    -- Anyone with an account may report, even before the barangay verifies it:
    -- an emergency must never wait for paperwork.
    IF NOT EXISTS (SELECT 1 FROM users WHERE user_id = p_user_id) THEN
        RAISE EXCEPTION 'This account no longer exists.';
    END IF;
    IF p_latitude IS NULL OR p_longitude IS NULL THEN
        RAISE EXCEPTION 'We could not get the location. Place the pin on the map and try again.';
    END IF;
    IF (SELECT distance_m FROM nearest_purok(p_latitude, p_longitude)) > 1500 THEN
        RAISE EXCEPTION 'This location is outside Barangay Wawa. Move the pin to where the emergency is.';
    END IF;
    IF length(p_description) > 500 THEN
        RAISE EXCEPTION 'Keep the note under 500 characters.';
    END IF;

    -- Stop the same report from being sent twice by mistake
    SELECT * INTO v_recent FROM reports
    WHERE user_id = p_user_id AND incident_type = p_incident_type
      AND status <> 'resolved' AND created_at > now() - interval '2 minutes'
    LIMIT 1;
    IF FOUND THEN
        RAISE EXCEPTION 'You already sent this report (%). The barangay has it.', report_code(v_recent.report_id);
    END IF;

    INSERT INTO reports (user_id, incident_type, latitude, longitude, gps_accuracy_m,
                         purok_id, description, photo)
    VALUES (p_user_id, p_incident_type, p_latitude, p_longitude, p_gps_accuracy_m,
            p_purok_id, nullif(btrim(p_description), ''), p_photo)
    RETURNING report_id INTO p_report_id;
EXCEPTION
    WHEN check_violation OR foreign_key_violation OR not_null_violation THEN
        GET STACKED DIAGNOSTICS v_constraint = CONSTRAINT_NAME;
        RAISE EXCEPTION '%', constraint_message(v_constraint);
END;
$$;

-- UPDATE: a responder accepts a report. The first one to accept gets it.
CREATE OR REPLACE PROCEDURE accept_report(p_responder_id integer, p_report_id integer,
                                          p_eta_minutes integer DEFAULT NULL)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
DECLARE
    v_report reports;
BEGIN
    PERFORM require_role(p_responder_id, 'responder');
    IF p_eta_minutes < 0 THEN
        RAISE EXCEPTION 'The arrival estimate cannot be negative.';
    END IF;

    -- Lock the report so two responders cannot accept it at the same moment
    SELECT * INTO v_report FROM reports WHERE report_id = p_report_id FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'This report no longer exists.';
    ELSIF v_report.main_report_id IS NOT NULL THEN
        RAISE EXCEPTION 'This is a repeat of %. Respond to that one.', report_code(v_report.main_report_id);
    ELSIF v_report.status <> 'received' THEN
        RAISE EXCEPTION 'Another responder already accepted this report.';
    END IF;

    UPDATE reports
    SET status = 'responding', responder_id = p_responder_id,
        responded_at = now(), eta_minutes = p_eta_minutes
    WHERE report_id = p_report_id;
END;
$$;

-- UPDATE: the responder reached the place
CREATE OR REPLACE PROCEDURE mark_arrived(p_responder_id integer, p_report_id integer)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
BEGIN
    UPDATE reports SET arrived_at = now()
    WHERE report_id = p_report_id AND responder_id = p_responder_id
      AND status = 'responding' AND arrived_at IS NULL;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Only the responder on the way can mark this report as arrived.';
    END IF;
END;
$$;

-- UPDATE: the responder closes the report with what happened
CREATE OR REPLACE PROCEDURE resolve_report(
    p_responder_id integer, p_report_id integer,
    p_outcome text, p_anyone_hurt boolean, p_resolution_note text,
    p_resolution_photo text DEFAULT NULL)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
DECLARE
    v_constraint text;
BEGIN
    UPDATE reports
    SET status = 'resolved', outcome = p_outcome, anyone_hurt = p_anyone_hurt,
        resolution_note = btrim(p_resolution_note), resolution_photo = p_resolution_photo,
        resolved_at = now()
    WHERE report_id = p_report_id AND responder_id = p_responder_id AND status = 'responding';
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Only the responder handling this report can resolve it.';
    END IF;
EXCEPTION
    WHEN check_violation THEN
        GET STACKED DIAGNOSTICS v_constraint = CONSTRAINT_NAME;
        RAISE EXCEPTION '%', constraint_message(v_constraint);
END;
$$;

-- UPDATE: staff confirm that a report is the same emergency as an earlier one.
-- A trigger then copies the main report's status, and keeps them in step.
CREATE OR REPLACE PROCEDURE link_repeat_report(p_staff_id integer, p_report_id integer,
                                               p_main_report_id integer)
LANGUAGE plpgsql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
DECLARE
    v_report reports;
    v_main   reports;
BEGIN
    PERFORM require_role(p_staff_id, 'admin', 'official', 'responder');

    SELECT * INTO v_report FROM reports WHERE report_id = p_report_id FOR UPDATE;
    SELECT * INTO v_main   FROM reports WHERE report_id = p_main_report_id;
    IF v_report.report_id IS NULL OR v_main.report_id IS NULL THEN
        RAISE EXCEPTION 'One of these reports no longer exists.';
    ELSIF p_report_id = p_main_report_id THEN
        RAISE EXCEPTION 'A report cannot be a repeat of itself.';
    ELSIF v_report.status <> 'received' THEN
        RAISE EXCEPTION 'A responder already took this report, so it cannot be linked.';
    ELSIF v_main.status = 'resolved' THEN
        RAISE EXCEPTION '% is already resolved. Treat this as a new emergency.', report_code(p_main_report_id);
    END IF;

    -- Repeats of this report move to the main one too
    UPDATE reports SET main_report_id = p_main_report_id WHERE main_report_id = p_report_id;
    UPDATE reports SET main_report_id = p_main_report_id WHERE report_id = p_report_id;
END;
$$;

-- UPDATE: mark every notification of a person as read
CREATE OR REPLACE PROCEDURE mark_notifications_read(p_user_id integer)
LANGUAGE sql SECURITY DEFINER SET search_path = public, pg_temp
AS $$
    UPDATE notifications SET read_at = now()
    WHERE user_id = p_user_id AND read_at IS NULL;
$$;



-- ############################################################
-- PART 4
-- Triggers
--   trg_users_clean             users   before insert/update   tidies names and email
--   trg_users_role_audit        users   after role changes     logs it in role_changes
--   trg_reports_fill_purok      reports before insert          picks the nearest purok
--   trg_reports_copy_main       reports before linking         copies the main report's status
--   trg_reports_notify_new      reports after insert           tells staff and neighbours
--   trg_reports_status_changed  reports after status changes   tells the reporter, updates repeats
-- ############################################################

-- ------------------------------------------------------------
-- 1. Tidy names and email before saving (data validation)
--    Names, street and position become UPPERCASE; email becomes lowercase.
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION users_clean()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
BEGIN
    -- Names, street and position are saved in UPPERCASE, however they were typed
    NEW.first_name  := upper(btrim(regexp_replace(NEW.first_name, '\s+', ' ', 'g')));
    NEW.middle_name := upper(nullif(btrim(regexp_replace(NEW.middle_name, '\s+', ' ', 'g')), ''));
    NEW.last_name   := upper(btrim(regexp_replace(NEW.last_name, '\s+', ' ', 'g')));
    NEW.street      := upper(nullif(btrim(regexp_replace(NEW.street, '\s+', ' ', 'g')), ''));
    NEW.email       := lower(btrim(NEW.email));
    NEW.position    := upper(nullif(btrim(NEW.position), ''));
    NEW.emergency_contact_name := upper(nullif(btrim(NEW.emergency_contact_name), ''));
    NEW.emergency_contact_no   := nullif(btrim(NEW.emergency_contact_no), '');
    RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER trg_users_clean
    BEFORE INSERT OR UPDATE ON users
    FOR EACH ROW EXECUTE FUNCTION users_clean();

-- ------------------------------------------------------------
-- 2. Log every role change (audit logging)
-- The procedure set_user_role says who made the change. If a role
-- is changed straight in pgAdmin, the person is logged as changing
-- their own role.
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION users_role_audit()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
BEGIN
    INSERT INTO role_changes (user_id, old_role, new_role, changed_by)
    VALUES (NEW.user_id, OLD.role, NEW.role,
            coalesce(nullif(current_setting('beacon.actor_id', true), '')::integer, NEW.user_id));
    RETURN NULL;
END;
$$;

CREATE OR REPLACE TRIGGER trg_users_role_audit
    AFTER UPDATE OF role ON users
    FOR EACH ROW WHEN (OLD.role IS DISTINCT FROM NEW.role)
    EXECUTE FUNCTION users_role_audit();

-- ------------------------------------------------------------
-- 3. Pick the purok from the location (automatic calculation)
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION reports_fill_purok()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
BEGIN
    IF NEW.purok_id IS NULL THEN
        NEW.purok_id := (SELECT purok_id FROM nearest_purok(NEW.latitude, NEW.longitude));
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER trg_reports_fill_purok
    BEFORE INSERT ON reports
    FOR EACH ROW EXECUTE FUNCTION reports_fill_purok();

-- ------------------------------------------------------------
-- 4. A repeat report copies its main report's progress
-- Runs when main_report_id is set. A repeat always points to the
-- first report, never to another repeat. Times are kept in order:
-- a repeat sent after the responder left is "responded" when sent.
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION reports_copy_main()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
DECLARE
    m reports;
BEGIN
    SELECT * INTO m FROM reports WHERE report_id = NEW.main_report_id;
    IF m.main_report_id IS NOT NULL THEN
        NEW.main_report_id := m.main_report_id;
        SELECT * INTO m FROM reports WHERE report_id = NEW.main_report_id;
    END IF;
    IF m.report_id = NEW.report_id THEN
        RAISE EXCEPTION 'A report cannot be a repeat of itself.';
    END IF;

    NEW.status           := m.status;
    NEW.responder_id     := m.responder_id;
    NEW.eta_minutes      := m.eta_minutes;
    NEW.responded_at     := CASE WHEN m.responded_at IS NOT NULL
                                 THEN greatest(m.responded_at, NEW.created_at) END;
    NEW.arrived_at       := CASE WHEN m.arrived_at IS NOT NULL
                                 THEN greatest(m.arrived_at, NEW.responded_at) END;
    NEW.resolved_at      := CASE WHEN m.resolved_at IS NOT NULL
                                 THEN greatest(m.resolved_at, NEW.responded_at, NEW.arrived_at) END;
    NEW.outcome          := m.outcome;
    NEW.anyone_hurt      := m.anyone_hurt;
    NEW.resolution_note  := m.resolution_note;
    NEW.resolution_photo := m.resolution_photo;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER trg_reports_copy_main
    BEFORE UPDATE OF main_report_id ON reports
    FOR EACH ROW WHEN (NEW.main_report_id IS NOT NULL)
    EXECUTE FUNCTION reports_copy_main();

-- ------------------------------------------------------------
-- 5. A new report notifies people (transaction monitoring)
--   - the reporter:  "received"
--   - staff:         admins, officials and on-duty responders
--   - neighbours:    verified residents whose home is within 500 m,
--                    unless they already reported or were told about
--                    the same kind of emergency nearby (several people
--                    often report one fire)
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION reports_notify_new()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
BEGIN
    INSERT INTO notifications (user_id, report_id, type)
    VALUES (NEW.user_id, NEW.report_id, 'received');

    INSERT INTO notifications (user_id, report_id, type)
    SELECT u.user_id, NEW.report_id, 'new_report'
    FROM users u
    WHERE u.account_status = 'verified'
      AND u.user_id <> NEW.user_id
      AND (u.role IN ('admin', 'official')
           OR (u.role = 'responder' AND u.on_duty_since IS NOT NULL));

    INSERT INTO notifications (user_id, report_id, type)
    SELECT u.user_id, NEW.report_id, 'nearby'
    FROM users u
    WHERE u.role = 'resident'
      AND u.account_status = 'verified'
      AND u.user_id <> NEW.user_id
      AND distance_m(u.home_latitude, u.home_longitude, NEW.latitude, NEW.longitude) <= nearby_radius_m()
      AND NOT EXISTS (
          SELECT 1
          FROM notifications n
          JOIN reports r ON r.report_id = n.report_id
          WHERE n.user_id = u.user_id
            AND n.type IN ('nearby', 'received')
            AND r.incident_type = NEW.incident_type
            AND r.status <> 'resolved'
            AND r.created_at > NEW.created_at - interval '2 hours'
            AND distance_m(r.latitude, r.longitude, NEW.latitude, NEW.longitude) <= 300);

    RETURN NULL;
END;
$$;

CREATE OR REPLACE TRIGGER trg_reports_notify_new
    AFTER INSERT ON reports
    FOR EACH ROW EXECUTE FUNCTION reports_notify_new();

-- ------------------------------------------------------------
-- 6. A report's progress changed
--   - the reporter is told "responding" or "resolved"
--   - admins and officials are told when a main report is resolved
--   - repeat reports are updated to match the main report
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION reports_status_changed()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
BEGIN
    IF NEW.status IS DISTINCT FROM OLD.status AND NEW.status IN ('responding', 'resolved') THEN
        INSERT INTO notifications (user_id, report_id, type)
        VALUES (NEW.user_id, NEW.report_id, NEW.status)
        ON CONFLICT DO NOTHING;

        IF NEW.status = 'resolved' AND NEW.main_report_id IS NULL THEN
            INSERT INTO notifications (user_id, report_id, type)
            SELECT u.user_id, NEW.report_id, 'resolved'
            FROM users u
            WHERE u.role IN ('admin', 'official') AND u.account_status = 'verified'
            ON CONFLICT DO NOTHING;
        END IF;
    END IF;

    -- Setting main_report_id again makes trigger 4 copy the new progress
    IF NEW.main_report_id IS NULL THEN
        UPDATE reports SET main_report_id = main_report_id
        WHERE main_report_id = NEW.report_id;
    END IF;

    RETURN NULL;
END;
$$;

CREATE OR REPLACE TRIGGER trg_reports_status_changed
    AFTER UPDATE ON reports
    FOR EACH ROW
    WHEN ((OLD.status, OLD.responder_id, OLD.arrived_at, OLD.resolved_at)
          IS DISTINCT FROM
          (NEW.status, NEW.responder_id, NEW.arrived_at, NEW.resolved_at))
    EXECUTE FUNCTION reports_status_changed();



-- ############################################################
-- PART 5
-- Database accounts
--   postgres         can log in   everything (only you, in pgAdmin)
--   beacon_app       can log in   runs the website's functions and procedures; no table access
--   beacon_readonly  no log in    runs the report functions only
-- ############################################################

-- Show times in Philippine time for every connection
DO $$ BEGIN
    EXECUTE format('ALTER DATABASE %I SET timezone TO %L', current_database(), 'Asia/Manila');
END $$;

-- ------------------------------------------------------------
-- 1. Create the accounts
-- Roles belong to the whole server, not one database, so they are
-- only created if another database has not made them already.
-- ------------------------------------------------------------
DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'beacon_app') THEN
        CREATE ROLE beacon_app LOGIN;
    END IF;
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'beacon_readonly') THEN
        CREATE ROLE beacon_readonly NOLOGIN;
    END IF;
END;
$$;

-- ------------------------------------------------------------
-- 2. Take away everything first (least privilege)
-- PostgreSQL lets everyone ("PUBLIC") run new functions by
-- default, so that is removed too.
-- ------------------------------------------------------------
DO $$ BEGIN   -- works whatever the database is called
    EXECUTE format('REVOKE CONNECT ON DATABASE %I FROM PUBLIC', current_database());
END $$;
REVOKE ALL ON ALL TABLES    IN SCHEMA public FROM PUBLIC, beacon_app, beacon_readonly;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC, beacon_app, beacon_readonly;
REVOKE ALL ON ALL ROUTINES  IN SCHEMA public FROM PUBLIC, beacon_app, beacon_readonly;
ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE EXECUTE ON ROUTINES FROM PUBLIC;

-- ------------------------------------------------------------
-- 3. Give back only what each account needs
-- ------------------------------------------------------------
DO $$ BEGIN
    EXECUTE format('GRANT CONNECT ON DATABASE %I TO beacon_app', current_database());
END $$;
GRANT USAGE ON SCHEMA public TO beacon_app, beacon_readonly;

-- Reading reports (both accounts)
GRANT EXECUTE ON FUNCTION
    get_puroks, search_reports, count_reports, get_report,
    report_summary, report_counts, responder_summary
TO beacon_app, beacon_readonly;

-- Everything else the website reads
GRANT EXECUTE ON FUNCTION
    get_hotlines, get_login, get_user, search_users, count_users,
    get_live_reports, find_similar_reports, get_dashboard_counts,
    get_notifications, get_alerts, get_active_incidents, get_change_marker
TO beacon_app;

-- Every change the website makes
GRANT EXECUTE ON PROCEDURE
    create_user, update_user, verify_user, reject_user, set_user_role,
    change_password, record_activity, set_duty,
    create_report, accept_report, mark_arrived, resolve_report,
    link_repeat_report, mark_notifications_read
TO beacon_app;


COMMIT;

-- ------------------------------------------------------------
-- Checks: should show 7 tables, 7 puroks, 6 triggers, and what beacon_app can run
-- ------------------------------------------------------------
SELECT (SELECT count(*) FROM information_schema.tables
        WHERE table_schema = 'public' AND table_type = 'BASE TABLE') AS tables,
       (SELECT count(*) FROM puroks) AS puroks,
       (SELECT count(*) FROM pg_trigger t JOIN pg_class c ON c.oid = t.tgrelid
        WHERE c.relnamespace = 'public'::regnamespace AND NOT t.tgisinternal) AS triggers,
       (SELECT count(*) FROM pg_proc p
        WHERE p.pronamespace = 'public'::regnamespace
          AND has_function_privilege('beacon_app', p.oid, 'EXECUTE')) AS beacon_app_can_run;


-- ############################################################
-- After setup (run these yourself, one time, as postgres)
-- ############################################################
--
-- 1. Give the website's account a password. Use the same one as
--    'db_pass' in includes/config.php:
--
--      ALTER ROLE beacon_app PASSWORD 'your-password-here';
--
-- 2. A fresh database has no admin yet. Sign up on the website as
--    yourself, then make that account the admin:
--
--      UPDATE users
--      SET role = 'admin', account_status = 'verified', position = 'Administrator'
--      WHERE email = 'you@example.com';
--
--    From then on, add staff and verify residents from the website.

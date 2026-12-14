BEGIN;

CREATE FUNCTION matching_report_ids(
    p_search    text,
    p_type      text,
    p_status    text,
    p_purok_id  integer,
    p_from      date,
    p_to        date,
    p_user_id   integer,
    p_limit     integer,
    p_offset    integer
)
RETURNS TABLE (
    report_id  integer
)
LANGUAGE sql
STABLE
SET search_path = public, pg_temp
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
           OR p.name ILIKE '%' || p_search || '%'
           OR r.incident_type ILIKE '%' || btrim(p_search) || '%'
           OR r.status ILIKE '%' || btrim(p_search) || '%')
    ORDER BY r.created_at DESC, r.report_id DESC
    LIMIT p_limit OFFSET p_offset;
$$;

CREATE FUNCTION search_reports(
    p_search    text    DEFAULT NULL,
    p_type      text    DEFAULT NULL,
    p_status    text    DEFAULT NULL,
    p_purok_id  integer DEFAULT NULL,
    p_from      date    DEFAULT NULL,
    p_to        date    DEFAULT NULL,
    p_user_id   integer DEFAULT NULL,
    p_limit     integer DEFAULT 20,
    p_offset    integer DEFAULT 0
)
RETURNS SETOF report_details
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT d.*
    FROM matching_report_ids(
             p_search, p_type, p_status, p_purok_id, p_from, p_to,
             p_user_id, p_limit, p_offset
         ) WITH ORDINALITY AS m (report_id, n)
    JOIN report_details d ON d.report_id = m.report_id
    ORDER BY m.n;
$$;

CREATE FUNCTION count_reports(
    p_search    text    DEFAULT NULL,
    p_type      text    DEFAULT NULL,
    p_status    text    DEFAULT NULL,
    p_purok_id  integer DEFAULT NULL,
    p_from      date    DEFAULT NULL,
    p_to        date    DEFAULT NULL,
    p_user_id   integer DEFAULT NULL
)
RETURNS bigint
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT count(*)
    FROM matching_report_ids(
             p_search, p_type, p_status, p_purok_id, p_from, p_to,
             p_user_id, NULL, 0
         );
$$;

CREATE FUNCTION get_report(
    p_report_id  integer,
    p_user_id    integer DEFAULT NULL
)
RETURNS SETOF report_details
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT *
    FROM report_details
    WHERE report_id = p_report_id
      AND (p_user_id IS NULL OR user_id = p_user_id);
$$;

CREATE FUNCTION get_live_reports()
RETURNS SETOF report_details
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT *
    FROM report_details
    WHERE status <> 'resolved' OR resolved_at >= current_date
    ORDER BY created_at DESC
    LIMIT 50;
$$;

CREATE FUNCTION find_similar_reports(p_report_id integer)
RETURNS SETOF report_details
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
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

COMMIT;

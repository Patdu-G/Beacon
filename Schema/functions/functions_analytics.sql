BEGIN;

CREATE FUNCTION get_dashboard_counts()
RETURNS TABLE (
    received                bigint,
    responding              bigint,
    resolved_today          bigint,
    this_month              bigint,
    last_month_same_days    bigint,
    avg_response_today_min  numeric
)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        count(*) FILTER (WHERE status = 'received'),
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

CREATE FUNCTION analytics_reports(
    p_from      date,
    p_to        date,
    p_type      text,
    p_purok_id  integer
)
RETURNS SETOF reports
LANGUAGE sql
STABLE
SET search_path = public, pg_temp
AS $$
    SELECT *
    FROM reports
    WHERE main_report_id IS NULL
      AND (p_from     IS NULL OR created_at >= p_from)
      AND (p_to       IS NULL OR created_at <  p_to + 1)
      AND (p_type     IS NULL OR incident_type = p_type)
      AND (p_purok_id IS NULL OR purok_id = p_purok_id);
$$;

CREATE FUNCTION report_summary(
    p_from      date    DEFAULT NULL,
    p_to        date    DEFAULT NULL,
    p_type      text    DEFAULT NULL,
    p_purok_id  integer DEFAULT NULL
)
RETURNS TABLE (
    total             bigint,
    open              bigint,
    resolved          bigint,
    avg_response_min  numeric,
    avg_resolve_min   numeric
)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        count(*),
        count(*) FILTER (WHERE status <> 'resolved'),
        count(*) FILTER (WHERE status = 'resolved'),
        round(avg(extract(epoch FROM responded_at - created_at) / 60), 1),
        round(avg(extract(epoch FROM resolved_at  - created_at) / 60), 1)
    FROM analytics_reports(p_from, p_to, p_type, p_purok_id);
$$;

CREATE FUNCTION report_counts(
    p_group     text,
    p_from      date    DEFAULT NULL,
    p_to        date    DEFAULT NULL,
    p_type      text    DEFAULT NULL,
    p_purok_id  integer DEFAULT NULL
)
RETURNS TABLE (
    label  text,
    total  bigint
)
LANGUAGE plpgsql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_from date;
BEGIN
    IF p_group = 'day' THEN
        v_from := coalesce(
            p_from,
            (SELECT min(created_at)::date FROM analytics_reports(NULL, p_to, p_type, p_purok_id)),
            current_date
        );
        RETURN QUERY
            SELECT d::date::text, count(r.report_id)
            FROM generate_series(v_from, coalesce(p_to, current_date), interval '1 day') AS d
            LEFT JOIN analytics_reports(p_from, p_to, p_type, p_purok_id) r
                   ON r.created_at::date = d::date
            GROUP BY d
            ORDER BY d;

    ELSIF p_group = 'hour' THEN
        RETURN QUERY
            SELECT h::text, count(r.report_id)
            FROM generate_series(0, 23) AS h
            LEFT JOIN analytics_reports(p_from, p_to, p_type, p_purok_id) r
                   ON extract(hour FROM r.created_at) = h
            GROUP BY h
            ORDER BY h;

    ELSIF p_group = 'time_block' THEN
        RETURN QUERY
            SELECT b::text, count(r.report_id)
            FROM generate_series(0, 5) AS b
            LEFT JOIN analytics_reports(p_from, p_to, p_type, p_purok_id) r
                   ON floor(extract(hour FROM r.created_at) / 4) = b
            GROUP BY b
            ORDER BY b;

    ELSIF p_group = 'type' THEN
        RETURN QUERY
            SELECT t.type, count(r.report_id)
            FROM unnest(ARRAY['fire', 'medical', 'crime', 'disaster']) WITH ORDINALITY AS t (type, n)
            LEFT JOIN analytics_reports(p_from, p_to, p_type, p_purok_id) r
                   ON r.incident_type = t.type
            GROUP BY t.type, t.n
            ORDER BY t.n;

    ELSIF p_group = 'purok' THEN
        RETURN QUERY
            SELECT p.name::text, count(r.report_id)
            FROM puroks p
            LEFT JOIN analytics_reports(p_from, p_to, p_type, p_purok_id) r
                   ON r.purok_id = p.purok_id
            GROUP BY p.name
            ORDER BY p.name;

    ELSE
        RAISE EXCEPTION 'Unknown chart group: %', p_group;
    END IF;
END;
$$;

CREATE FUNCTION responder_summary(
    p_from      date    DEFAULT NULL,
    p_to        date    DEFAULT NULL,
    p_type      text    DEFAULT NULL,
    p_purok_id  integer DEFAULT NULL
)
RETURNS TABLE (
    responder_name    text,
    handled           bigint,
    avg_response_min  numeric,
    avg_resolve_min   numeric
)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        full_name(u.first_name, u.middle_name, u.last_name),
        count(*),
        round(avg(extract(epoch FROM r.responded_at - r.created_at) / 60), 1),
        round(avg(extract(epoch FROM r.resolved_at  - r.created_at) / 60), 1)
    FROM analytics_reports(p_from, p_to, p_type, p_purok_id) r
    JOIN users u ON u.user_id = r.responder_id
    GROUP BY u.user_id
    ORDER BY count(*) DESC, 1;
$$;

COMMIT;

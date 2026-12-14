BEGIN;

CREATE FUNCTION get_puroks()
RETURNS TABLE (
    purok_id   integer,
    name       text,
    latitude   numeric,
    longitude  numeric
)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT purok_id, name, latitude, longitude
    FROM puroks
    ORDER BY name;
$$;

CREATE FUNCTION get_hotlines()
RETURNS TABLE (
    hotline_id  integer,
    name        text,
    phone_no    text
)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT hotline_id, name, phone_no
    FROM hotlines
    ORDER BY name;
$$;

CREATE FUNCTION get_login(p_email text)
RETURNS TABLE (
    user_id         integer,
    password_hash   text,
    account_status  text,
    role            text
)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT user_id, password_hash, account_status, role
    FROM users
    WHERE email = lower(btrim(p_email));
$$;

CREATE FUNCTION get_user(p_user_id integer)
RETURNS SETOF user_details
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT *
    FROM user_details
    WHERE user_id = p_user_id;
$$;

CREATE FUNCTION search_users(
    p_tab     text    DEFAULT 'all',
    p_limit   integer DEFAULT 20,
    p_offset  integer DEFAULT 0
)
RETURNS SETOF user_details
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT *
    FROM user_details
    WHERE p_tab = 'all'
       OR (p_tab = 'pending' AND account_status = 'pending')
       OR role = p_tab
    ORDER BY account_status = 'pending' DESC, created_at DESC, user_id DESC
    LIMIT p_limit OFFSET p_offset;
$$;

CREATE FUNCTION count_users()
RETURNS TABLE (
    all_users   bigint,
    residents   bigint,
    officials   bigint,
    responders  bigint,
    admins      bigint,
    pending     bigint
)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        count(*),
        count(*) FILTER (WHERE role = 'resident'),
        count(*) FILTER (WHERE role = 'official'),
        count(*) FILTER (WHERE role = 'responder'),
        count(*) FILTER (WHERE role = 'admin'),
        count(*) FILTER (WHERE account_status = 'pending')
    FROM users;
$$;

COMMIT;

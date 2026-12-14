BEGIN;

CREATE FUNCTION report_code(p_report_id integer)
RETURNS text
LANGUAGE sql
IMMUTABLE
RETURN 'BCN-' || lpad(p_report_id::text, greatest(4, length(p_report_id::text)), '0');

CREATE FUNCTION full_name(p_first text, p_middle text, p_last text)
RETURNS text
LANGUAGE sql
IMMUTABLE
RETURN concat_ws(' ', p_first, left(nullif(btrim(p_middle), ''), 1) || '.', p_last);

CREATE FUNCTION distance_m(lat1 numeric, lng1 numeric, lat2 numeric, lng2 numeric)
RETURNS integer
LANGUAGE sql
IMMUTABLE
RETURN round(2 * 6371000 * asin(sqrt(
           power(sin(radians(lat2 - lat1) / 2), 2)
         + cos(radians(lat1)) * cos(radians(lat2))
         * power(sin(radians(lng2 - lng1) / 2), 2)
       )))::integer;

CREATE FUNCTION nearby_radius_m()
RETURNS integer
LANGUAGE sql
IMMUTABLE
RETURN 500;

CREATE FUNCTION nearest_purok(p_latitude numeric, p_longitude numeric)
RETURNS TABLE (
    purok_id    integer,
    distance_m  integer
)
LANGUAGE sql
STABLE
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    SELECT
        p.purok_id,
        distance_m(p.latitude, p.longitude, p_latitude, p_longitude)
    FROM puroks p
    ORDER BY 2
    LIMIT 1;
$$;

COMMIT;

BEGIN;

CREATE FUNCTION require_role(p_user_id integer, VARIADIC p_roles text[])
RETURNS void
LANGUAGE plpgsql
STABLE
SET search_path = public, pg_temp
AS $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM users
        WHERE user_id = p_user_id
          AND account_status = 'verified'
          AND role = ANY (p_roles)
    ) THEN
        RAISE EXCEPTION 'You are not allowed to do this.';
    END IF;
END;
$$;

CREATE FUNCTION constraint_message(p_constraint text)
RETURNS text
LANGUAGE sql
IMMUTABLE
RETURN CASE p_constraint
    WHEN 'uq_users_email'                THEN 'An account with this email already exists.'
    WHEN 'ck_users_email'                THEN 'Enter a valid email address.'
    WHEN 'ck_users_gender'               THEN 'Choose Male or Female.'
    WHEN 'ck_users_birth_date'           THEN 'Enter a valid birthdate.'
    WHEN 'ck_users_mobile_no'            THEN 'Enter a valid mobile number, like 0917 123 4567.'
    WHEN 'ck_users_emergency_no'         THEN 'Enter a valid emergency contact number, like 0917 123 4567.'
    WHEN 'ck_users_required_text'        THEN 'Fill in every required field.'
    WHEN 'ck_users_home_pin'             THEN 'Place your home on the map.'
    WHEN 'fk_users_purok'                THEN 'Choose a purok.'
    WHEN 'ck_users_role'                 THEN 'Choose a valid role.'
    WHEN 'fk_reports_purok'              THEN 'Choose a purok.'
    WHEN 'ck_reports_incident_type'      THEN 'Choose fire, medical, crime or disaster.'
    WHEN 'ck_reports_outcome'            THEN 'Choose an outcome.'
    WHEN 'ck_reports_eta'                THEN 'The arrival estimate cannot be negative.'
    WHEN 'ck_reports_resolution_details' THEN 'Fill in the outcome, whether anyone was hurt, and what happened.'
    WHEN 'fk_reports_user'               THEN 'This account has reports, so it cannot be removed.'
    ELSE 'Some details are not valid. Please check them and try again.'
END;

CREATE FUNCTION check_person(
    p_first_name      text,
    p_last_name       text,
    p_birth_date      date,
    p_home_latitude   numeric,
    p_home_longitude  numeric
)
RETURNS void
LANGUAGE plpgsql
STABLE
SET search_path = public, pg_temp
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

COMMIT;

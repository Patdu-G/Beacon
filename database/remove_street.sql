-- BEACON update: remove the street column (BEACON no longer uses it).
-- Run once, as postgres (the database owner), on a database loaded from
-- beacon_upd.sql before this change. A fresh beacon_upd.sql already has it.
-- Any street values already saved are deleted.

BEGIN;

-- The user_details view shows street, so drop it with the two functions that
-- return its rows (get_user, search_users), then build them again below.
DROP VIEW IF EXISTS user_details CASCADE;

-- Procedures are identified by their parameter types, so the old versions
-- (with p_street) must be dropped before the new ones are created.
DROP PROCEDURE IF EXISTS create_user(integer, text, text, text, text, date, text, integer, text, integer,
                                     numeric, numeric, text, text, text, text, integer);
DROP PROCEDURE IF EXISTS update_user(integer, integer, text, text, text, text, date, text, integer, text, integer,
                                     numeric, numeric, text, text, text);

ALTER TABLE users DROP CONSTRAINT IF EXISTS ck_users_required_text;
ALTER TABLE users ADD CONSTRAINT ck_users_required_text CHECK (
    btrim(first_name) <> '' AND btrim(last_name) <> ''
    AND btrim(password_hash) <> ''
);
ALTER TABLE users DROP COLUMN IF EXISTS street;

CREATE OR REPLACE FUNCTION users_clean()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
BEGIN
    -- Names and position are saved in UPPERCASE, however they were typed
    NEW.first_name  := upper(btrim(regexp_replace(NEW.first_name, '\s+', ' ', 'g')));
    NEW.middle_name := upper(nullif(btrim(regexp_replace(NEW.middle_name, '\s+', ' ', 'g')), ''));
    NEW.last_name   := upper(btrim(regexp_replace(NEW.last_name, '\s+', ' ', 'g')));
    NEW.email       := lower(btrim(NEW.email));
    NEW.position    := upper(nullif(btrim(NEW.position), ''));
    NEW.emergency_contact_name := upper(nullif(btrim(NEW.emergency_contact_name), ''));
    NEW.emergency_contact_no   := nullif(btrim(NEW.emergency_contact_no), '');
    RETURN NEW;
END;
$$;


CREATE VIEW user_details AS
SELECT u.user_id,
       full_name(u.first_name, u.middle_name, u.last_name) AS full_name,
       u.first_name, u.middle_name, u.last_name,
       u.gender, u.birth_date, u.mobile_no,
       u.purok_id, p.name AS purok_name, u.house_no,
       u.home_latitude, u.home_longitude,
       u.email, u.role, u.position, u.account_status,
       u.emergency_contact_name, u.emergency_contact_no,
       u.on_duty_since, u.last_active_at, u.created_at
FROM users u
LEFT JOIN puroks p ON p.purok_id = u.purok_id;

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

CREATE OR REPLACE PROCEDURE create_user(
    p_actor_id integer,
    p_first_name text, p_middle_name text, p_last_name text,
    p_gender text, p_birth_date date, p_mobile_no text,
    p_purok_id integer, p_house_no integer,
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
                       purok_id, house_no, home_latitude, home_longitude,
                       email, password_hash, role, position, account_status)
    VALUES (p_first_name, p_middle_name, p_last_name, p_gender, p_birth_date, p_mobile_no,
            p_purok_id, p_house_no, p_home_latitude, p_home_longitude,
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
    p_purok_id integer, p_house_no integer,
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

-- New routines can be run by anyone until access is taken away
REVOKE ALL ON FUNCTION get_user, search_users FROM PUBLIC;
REVOKE ALL ON PROCEDURE create_user, update_user FROM PUBLIC;
GRANT EXECUTE ON FUNCTION get_user, search_users TO beacon_app;
GRANT EXECUTE ON PROCEDURE create_user, update_user TO beacon_app;

COMMIT;

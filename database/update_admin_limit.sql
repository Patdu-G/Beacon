-- BEACON update: at most 2 admins at a time.
-- Run once on a database loaded from beacon_upd.sql before this change.
-- A database loaded fresh from beacon_upd.sql already has it.

BEGIN;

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

COMMIT;

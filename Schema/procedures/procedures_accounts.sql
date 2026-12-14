BEGIN;

CREATE PROCEDURE create_user(
    p_actor_id        integer,
    p_first_name      text,
    p_middle_name     text,
    p_last_name       text,
    p_gender          text,
    p_birth_date      date,
    p_mobile_no       text,
    p_purok_id        integer,
    p_house_no        integer,
    p_home_latitude   numeric,
    p_home_longitude  numeric,
    p_email           text,
    p_password_hash   text,
    p_role            text    DEFAULT 'resident',
    p_position        text    DEFAULT NULL,
    INOUT p_user_id   integer DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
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

    INSERT INTO users (
        first_name, middle_name, last_name, gender, birth_date, mobile_no,
        purok_id, house_no, home_latitude, home_longitude,
        email, password_hash, role, position, account_status
    )
    VALUES (
        p_first_name, p_middle_name, p_last_name, p_gender, p_birth_date, p_mobile_no,
        p_purok_id, p_house_no, p_home_latitude, p_home_longitude,
        p_email, p_password_hash, p_role,
        CASE WHEN p_role <> 'resident' THEN nullif(btrim(p_position), '') END,
        CASE WHEN p_actor_id IS NULL THEN 'pending' ELSE 'verified' END
    )
    RETURNING user_id INTO p_user_id;
EXCEPTION
    WHEN unique_violation OR check_violation OR foreign_key_violation OR not_null_violation THEN
        GET STACKED DIAGNOSTICS v_constraint = CONSTRAINT_NAME;
        RAISE EXCEPTION '%', constraint_message(v_constraint);
END;
$$;

CREATE PROCEDURE update_user(
    p_actor_id                integer,
    p_user_id                 integer,
    p_first_name              text,
    p_middle_name             text,
    p_last_name               text,
    p_gender                  text,
    p_birth_date              date,
    p_mobile_no               text,
    p_purok_id                integer,
    p_house_no                integer,
    p_home_latitude           numeric DEFAULT NULL,
    p_home_longitude          numeric DEFAULT NULL,
    p_position                text    DEFAULT NULL,
    p_emergency_contact_name  text    DEFAULT NULL,
    p_emergency_contact_no    text    DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_constraint text;
    v_is_admin boolean;
BEGIN
    v_is_admin := EXISTS (
        SELECT 1
        FROM users
        WHERE user_id = p_actor_id
          AND role = 'admin'
          AND account_status = 'verified'
    );

    IF p_actor_id IS DISTINCT FROM p_user_id AND NOT v_is_admin THEN
        RAISE EXCEPTION 'You are not allowed to do this.';
    END IF;

    PERFORM check_person(p_first_name, p_last_name, p_birth_date, p_home_latitude, p_home_longitude);

    IF p_house_no IS NULL OR p_house_no NOT BETWEEN 1 AND 999 THEN
        RAISE EXCEPTION 'Enter the house number using numbers only, up to 3 digits.';
    END IF;

    UPDATE users SET
        first_name             = p_first_name,
        middle_name            = coalesce(p_middle_name, middle_name),
        last_name              = p_last_name,
        gender                 = p_gender,
        birth_date             = p_birth_date,
        mobile_no              = p_mobile_no,
        purok_id               = p_purok_id,
        house_no               = p_house_no,
        home_latitude          = coalesce(p_home_latitude,  home_latitude),
        home_longitude         = coalesce(p_home_longitude, home_longitude),
        position               = CASE WHEN v_is_admin AND role <> 'resident' AND p_position IS NOT NULL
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

CREATE PROCEDURE verify_user(p_admin_id integer, p_user_id integer)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
BEGIN
    PERFORM require_role(p_admin_id, 'admin');

    UPDATE users SET account_status = 'verified'
    WHERE user_id = p_user_id
      AND account_status = 'pending';

    IF NOT FOUND THEN
        RAISE EXCEPTION 'This account is not waiting for verification.';
    END IF;
END;
$$;

CREATE PROCEDURE reject_user(p_admin_id integer, p_user_id integer)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_constraint text;
BEGIN
    PERFORM require_role(p_admin_id, 'admin');

    DELETE FROM users
    WHERE user_id = p_user_id
      AND account_status = 'pending';

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Only accounts waiting for verification can be rejected.';
    END IF;
EXCEPTION
    WHEN foreign_key_violation THEN
        GET STACKED DIAGNOSTICS v_constraint = CONSTRAINT_NAME;
        RAISE EXCEPTION '%', constraint_message(v_constraint);
END;
$$;

CREATE PROCEDURE set_user_role(
    p_admin_id  integer,
    p_user_id   integer,
    p_role      text,
    p_position  text DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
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

CREATE PROCEDURE change_password(p_user_id integer, p_password_hash text)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
BEGIN
    IF btrim(coalesce(p_password_hash, '')) = '' THEN
        RAISE EXCEPTION 'Enter a new password.';
    END IF;

    UPDATE users SET password_hash = p_password_hash
    WHERE user_id = p_user_id;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'This account no longer exists.';
    END IF;
END;
$$;

CREATE PROCEDURE record_activity(p_user_id integer)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    UPDATE users SET last_active_at = now()
    WHERE user_id = p_user_id
      AND (last_active_at IS NULL OR last_active_at < now() - interval '1 minute');
$$;

CREATE PROCEDURE set_duty(p_responder_id integer, p_on_duty boolean)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
BEGIN
    PERFORM require_role(p_responder_id, 'responder');

    UPDATE users
    SET on_duty_since = CASE WHEN p_on_duty THEN coalesce(on_duty_since, now()) END
    WHERE user_id = p_responder_id;
END;
$$;

COMMIT;

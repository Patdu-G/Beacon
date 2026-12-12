--- DO NOT TOUCH THIS

BEGIN;

-- Remove the old versions that took the house number as text
-- (a procedure is identified by its parameter types).
DROP PROCEDURE IF EXISTS create_user(integer, text, text, text, text, date, text, integer, text, text,
                                     numeric, numeric, text, text, text, text, integer);
DROP PROCEDURE IF EXISTS update_user(integer, integer, text, text, text, text, date, text, integer, text, text,
                                     numeric, numeric, text, text, text);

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
    WHEN 'ck_users_house_no'        THEN 'Enter the house number using numbers only, up to 3 digits.'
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

COMMIT;

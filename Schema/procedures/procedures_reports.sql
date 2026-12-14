BEGIN;

CREATE PROCEDURE create_report(
    p_user_id          integer,
    p_incident_type    text,
    p_latitude         numeric,
    p_longitude        numeric,
    p_gps_accuracy_m   integer,
    p_purok_id         integer,
    p_description      text,
    p_photo            text,
    INOUT p_report_id  integer DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_constraint text;
    v_recent reports;
BEGIN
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

    SELECT * INTO v_recent
    FROM reports
    WHERE user_id = p_user_id
      AND incident_type = p_incident_type
      AND status <> 'resolved'
      AND created_at > now() - interval '2 minutes'
    LIMIT 1;

    IF FOUND THEN
        RAISE EXCEPTION 'You already sent this report (%). The barangay has it.', report_code(v_recent.report_id);
    END IF;

    INSERT INTO reports (
        user_id, incident_type, latitude, longitude, gps_accuracy_m,
        purok_id, description, photo
    )
    VALUES (
        p_user_id, p_incident_type, p_latitude, p_longitude, p_gps_accuracy_m,
        p_purok_id, nullif(btrim(p_description), ''), p_photo
    )
    RETURNING report_id INTO p_report_id;
EXCEPTION
    WHEN check_violation OR foreign_key_violation OR not_null_violation THEN
        GET STACKED DIAGNOSTICS v_constraint = CONSTRAINT_NAME;
        RAISE EXCEPTION '%', constraint_message(v_constraint);
END;
$$;

CREATE PROCEDURE accept_report(
    p_responder_id  integer,
    p_report_id     integer,
    p_eta_minutes   integer DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_report reports;
BEGIN
    PERFORM require_role(p_responder_id, 'responder');

    IF p_eta_minutes < 0 THEN
        RAISE EXCEPTION 'The arrival estimate cannot be negative.';
    END IF;

    SELECT * INTO v_report FROM reports WHERE report_id = p_report_id FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'This report no longer exists.';
    ELSIF v_report.main_report_id IS NOT NULL THEN
        RAISE EXCEPTION 'This is a repeat of %. Respond to that one.', report_code(v_report.main_report_id);
    ELSIF v_report.status <> 'received' THEN
        RAISE EXCEPTION 'Another responder already accepted this report.';
    END IF;

    UPDATE reports SET
        status       = 'responding',
        responder_id = p_responder_id,
        responded_at = now(),
        eta_minutes  = p_eta_minutes
    WHERE report_id = p_report_id;
END;
$$;

CREATE PROCEDURE mark_arrived(p_responder_id integer, p_report_id integer)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
BEGIN
    UPDATE reports SET arrived_at = now()
    WHERE report_id = p_report_id
      AND responder_id = p_responder_id
      AND status = 'responding'
      AND arrived_at IS NULL;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Only the responder on the way can mark this report as arrived.';
    END IF;
END;
$$;

CREATE PROCEDURE resolve_report(
    p_responder_id      integer,
    p_report_id         integer,
    p_outcome           text,
    p_anyone_hurt       boolean,
    p_resolution_note   text,
    p_resolution_photo  text DEFAULT NULL
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
DECLARE
    v_constraint text;
BEGIN
    UPDATE reports SET
        status           = 'resolved',
        outcome          = p_outcome,
        anyone_hurt      = p_anyone_hurt,
        resolution_note  = btrim(p_resolution_note),
        resolution_photo = p_resolution_photo,
        resolved_at      = now()
    WHERE report_id = p_report_id
      AND responder_id = p_responder_id
      AND status = 'responding';

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Only the responder handling this report can resolve it.';
    END IF;
EXCEPTION
    WHEN check_violation THEN
        GET STACKED DIAGNOSTICS v_constraint = CONSTRAINT_NAME;
        RAISE EXCEPTION '%', constraint_message(v_constraint);
END;
$$;

CREATE PROCEDURE link_repeat_report(
    p_staff_id        integer,
    p_report_id       integer,
    p_main_report_id  integer
)
LANGUAGE plpgsql
SECURITY DEFINER
SET search_path = public, pg_temp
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

    UPDATE reports SET main_report_id = p_main_report_id WHERE main_report_id = p_report_id;
    UPDATE reports SET main_report_id = p_main_report_id WHERE report_id = p_report_id;
END;
$$;

CREATE PROCEDURE mark_notifications_read(p_user_id integer)
LANGUAGE sql
SECURITY DEFINER
SET search_path = public, pg_temp
AS $$
    UPDATE notifications SET read_at = now()
    WHERE user_id = p_user_id
      AND read_at IS NULL;
$$;

COMMIT;

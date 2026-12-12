--- DO NOT TOUCH THIS

BEGIN;

-- ------------------------------------------------------------
-- 1. Tidy names and email before saving (data validation)
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION users_clean()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
BEGIN
    -- Names, street and position are saved in UPPERCASE, however they were typed
    NEW.first_name  := upper(btrim(regexp_replace(NEW.first_name, '\s+', ' ', 'g')));
    NEW.middle_name := upper(nullif(btrim(regexp_replace(NEW.middle_name, '\s+', ' ', 'g')), ''));
    NEW.last_name   := upper(btrim(regexp_replace(NEW.last_name, '\s+', ' ', 'g')));
    NEW.street      := upper(nullif(btrim(regexp_replace(NEW.street, '\s+', ' ', 'g')), ''));
    NEW.email       := lower(btrim(NEW.email));
    NEW.position    := upper(nullif(btrim(NEW.position), ''));
    NEW.emergency_contact_name := upper(nullif(btrim(NEW.emergency_contact_name), ''));
    NEW.emergency_contact_no   := nullif(btrim(NEW.emergency_contact_no), '');
    RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER trg_users_clean
    BEFORE INSERT OR UPDATE ON users
    FOR EACH ROW EXECUTE FUNCTION users_clean();

-- ------------------------------------------------------------
-- 2. Log every role change (audit logging)
-- The procedure set_user_role says who made the change. If a role
-- is changed straight in pgAdmin, the person is logged as changing
-- their own role.
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION users_role_audit()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
BEGIN
    INSERT INTO role_changes (user_id, old_role, new_role, changed_by)
    VALUES (NEW.user_id, OLD.role, NEW.role,
            coalesce(nullif(current_setting('beacon.actor_id', true), '')::integer, NEW.user_id));
    RETURN NULL;
END;
$$;

CREATE OR REPLACE TRIGGER trg_users_role_audit
    AFTER UPDATE OF role ON users
    FOR EACH ROW WHEN (OLD.role IS DISTINCT FROM NEW.role)
    EXECUTE FUNCTION users_role_audit();

-- ------------------------------------------------------------
-- 3. Pick the purok from the location (automatic calculation)
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION reports_fill_purok()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
BEGIN
    IF NEW.purok_id IS NULL THEN
        NEW.purok_id := (SELECT purok_id FROM nearest_purok(NEW.latitude, NEW.longitude));
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER trg_reports_fill_purok
    BEFORE INSERT ON reports
    FOR EACH ROW EXECUTE FUNCTION reports_fill_purok();

-- ------------------------------------------------------------
-- 4. A repeat report copies its main report's progress
-- Runs when main_report_id is set. A repeat always points to the
-- first report, never to another repeat. Times are kept in order:
-- a repeat sent after the responder left is "responded" when sent.
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION reports_copy_main()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
DECLARE
    m reports;
BEGIN
    SELECT * INTO m FROM reports WHERE report_id = NEW.main_report_id;
    IF m.main_report_id IS NOT NULL THEN
        NEW.main_report_id := m.main_report_id;
        SELECT * INTO m FROM reports WHERE report_id = NEW.main_report_id;
    END IF;
    IF m.report_id = NEW.report_id THEN
        RAISE EXCEPTION 'A report cannot be a repeat of itself.';
    END IF;

    NEW.status           := m.status;
    NEW.responder_id     := m.responder_id;
    NEW.eta_minutes      := m.eta_minutes;
    NEW.responded_at     := CASE WHEN m.responded_at IS NOT NULL
                                 THEN greatest(m.responded_at, NEW.created_at) END;
    NEW.arrived_at       := CASE WHEN m.arrived_at IS NOT NULL
                                 THEN greatest(m.arrived_at, NEW.responded_at) END;
    NEW.resolved_at      := CASE WHEN m.resolved_at IS NOT NULL
                                 THEN greatest(m.resolved_at, NEW.responded_at, NEW.arrived_at) END;
    NEW.outcome          := m.outcome;
    NEW.anyone_hurt      := m.anyone_hurt;
    NEW.resolution_note  := m.resolution_note;
    NEW.resolution_photo := m.resolution_photo;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE TRIGGER trg_reports_copy_main
    BEFORE UPDATE OF main_report_id ON reports
    FOR EACH ROW WHEN (NEW.main_report_id IS NOT NULL)
    EXECUTE FUNCTION reports_copy_main();

-- ------------------------------------------------------------
-- 5. A new report notifies people (transaction monitoring)
--   - the reporter:  "received"
--   - staff:         admins, officials and on-duty responders
--   - neighbours:    verified residents whose home is within 500 m,
--                    unless they already reported or were told about
--                    the same kind of emergency nearby (several people
--                    often report one fire)
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION reports_notify_new()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
BEGIN
    INSERT INTO notifications (user_id, report_id, type)
    VALUES (NEW.user_id, NEW.report_id, 'received');

    INSERT INTO notifications (user_id, report_id, type)
    SELECT u.user_id, NEW.report_id, 'new_report'
    FROM users u
    WHERE u.account_status = 'verified'
      AND u.user_id <> NEW.user_id
      AND (u.role IN ('admin', 'official')
           OR (u.role = 'responder' AND u.on_duty_since IS NOT NULL));

    INSERT INTO notifications (user_id, report_id, type)
    SELECT u.user_id, NEW.report_id, 'nearby'
    FROM users u
    WHERE u.role = 'resident'
      AND u.account_status = 'verified'
      AND u.user_id <> NEW.user_id
      AND distance_m(u.home_latitude, u.home_longitude, NEW.latitude, NEW.longitude) <= nearby_radius_m()
      AND NOT EXISTS (
          SELECT 1
          FROM notifications n
          JOIN reports r ON r.report_id = n.report_id
          WHERE n.user_id = u.user_id
            AND n.type IN ('nearby', 'received')
            AND r.incident_type = NEW.incident_type
            AND r.status <> 'resolved'
            AND r.created_at > NEW.created_at - interval '2 hours'
            AND distance_m(r.latitude, r.longitude, NEW.latitude, NEW.longitude) <= 300);

    RETURN NULL;
END;
$$;

CREATE OR REPLACE TRIGGER trg_reports_notify_new
    AFTER INSERT ON reports
    FOR EACH ROW EXECUTE FUNCTION reports_notify_new();

-- ------------------------------------------------------------
-- 6. A report's progress changed
--   - the reporter is told "responding" or "resolved"
--   - admins and officials are told when a main report is resolved
--   - repeat reports are updated to match the main report
-- ------------------------------------------------------------
CREATE OR REPLACE FUNCTION reports_status_changed()
RETURNS trigger
LANGUAGE plpgsql SET search_path = public, pg_temp
AS $$
BEGIN
    IF NEW.status IS DISTINCT FROM OLD.status AND NEW.status IN ('responding', 'resolved') THEN
        INSERT INTO notifications (user_id, report_id, type)
        VALUES (NEW.user_id, NEW.report_id, NEW.status)
        ON CONFLICT DO NOTHING;

        IF NEW.status = 'resolved' AND NEW.main_report_id IS NULL THEN
            INSERT INTO notifications (user_id, report_id, type)
            SELECT u.user_id, NEW.report_id, 'resolved'
            FROM users u
            WHERE u.role IN ('admin', 'official') AND u.account_status = 'verified'
            ON CONFLICT DO NOTHING;
        END IF;
    END IF;

    -- Setting main_report_id again makes trigger 4 copy the new progress
    IF NEW.main_report_id IS NULL THEN
        UPDATE reports SET main_report_id = main_report_id
        WHERE main_report_id = NEW.report_id;
    END IF;

    RETURN NULL;
END;
$$;

CREATE OR REPLACE TRIGGER trg_reports_status_changed
    AFTER UPDATE ON reports
    FOR EACH ROW
    WHEN ((OLD.status, OLD.responder_id, OLD.arrived_at, OLD.resolved_at)
          IS DISTINCT FROM
          (NEW.status, NEW.responder_id, NEW.arrived_at, NEW.resolved_at))
    EXECUTE FUNCTION reports_status_changed();

COMMIT;

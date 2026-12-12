--- DO NOT TOUCH THIS

BEGIN;

-- Show times in Philippine time for every connection
ALTER DATABASE beacon SET timezone TO 'Asia/Manila';

-- ------------------------------------------------------------
-- 1. Create the accounts (skipped if they already exist)
-- ------------------------------------------------------------
DO $$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'beacon_app') THEN
        CREATE ROLE beacon_app LOGIN;
    END IF;
    IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'beacon_readonly') THEN
        CREATE ROLE beacon_readonly NOLOGIN;
    END IF;
END;
$$;

-- ------------------------------------------------------------
-- 2. Take away everything first (least privilege)
-- PostgreSQL lets everyone ("PUBLIC") run new functions by
-- default, so that is removed too.
-- ------------------------------------------------------------
REVOKE CONNECT ON DATABASE beacon FROM PUBLIC;
REVOKE ALL ON ALL TABLES    IN SCHEMA public FROM PUBLIC, beacon_app, beacon_readonly;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC, beacon_app, beacon_readonly;
REVOKE ALL ON ALL ROUTINES  IN SCHEMA public FROM PUBLIC, beacon_app, beacon_readonly;
ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE EXECUTE ON ROUTINES FROM PUBLIC;

-- ------------------------------------------------------------
-- 3. Give back only what each account needs
-- ------------------------------------------------------------
GRANT CONNECT ON DATABASE beacon TO beacon_app;
GRANT USAGE ON SCHEMA public TO beacon_app, beacon_readonly;

-- Reading reports (both accounts)
GRANT EXECUTE ON FUNCTION
    get_puroks, search_reports, count_reports, get_report,
    report_summary, report_counts, responder_summary
TO beacon_app, beacon_readonly;

-- Everything else the website reads
GRANT EXECUTE ON FUNCTION
    get_hotlines, get_login, get_user, search_users, count_users,
    get_live_reports, find_similar_reports, get_dashboard_counts,
    get_notifications, get_alerts, get_active_incidents, get_change_marker
TO beacon_app;

-- Every change the website makes
GRANT EXECUTE ON PROCEDURE
    create_user, update_user, verify_user, reject_user, set_user_role,
    change_password, record_activity, set_duty,
    create_report, accept_report, mark_arrived, resolve_report,
    link_repeat_report, mark_notifications_read
TO beacon_app;

COMMIT;

-- ------------------------------------------------------------
-- Check: what beacon_app can run (should list 32 rows)
-- ------------------------------------------------------------
SELECT p.proname AS can_run,
       CASE p.prokind WHEN 'p' THEN 'procedure' ELSE 'function' END AS kind
FROM pg_proc p
WHERE p.pronamespace = 'public'::regnamespace
  AND has_function_privilege('beacon_app', p.oid, 'EXECUTE')
ORDER BY kind, can_run;

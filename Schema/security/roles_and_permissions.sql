BEGIN;

DO $$
BEGIN
    EXECUTE format('ALTER DATABASE %I SET timezone TO %L', current_database(), 'Asia/Manila');
END
$$;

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

DO $$
BEGIN
    EXECUTE format('REVOKE CONNECT ON DATABASE %I FROM PUBLIC', current_database());
END
$$;

REVOKE ALL ON ALL TABLES    IN SCHEMA public FROM PUBLIC, beacon_app, beacon_readonly;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC, beacon_app, beacon_readonly;
REVOKE ALL ON ALL ROUTINES  IN SCHEMA public FROM PUBLIC, beacon_app, beacon_readonly;

ALTER DEFAULT PRIVILEGES IN SCHEMA public REVOKE EXECUTE ON ROUTINES FROM PUBLIC;

DO $$
BEGIN
    EXECUTE format('GRANT CONNECT ON DATABASE %I TO beacon_app', current_database());
END
$$;

GRANT USAGE ON SCHEMA public TO beacon_app, beacon_readonly;

GRANT EXECUTE ON FUNCTION
    get_puroks,
    search_reports,
    count_reports,
    get_report,
    report_summary,
    report_counts,
    responder_summary
TO beacon_app, beacon_readonly;

GRANT EXECUTE ON FUNCTION
    get_hotlines,
    get_login,
    get_user,
    search_users,
    count_users,
    get_live_reports,
    find_similar_reports,
    get_dashboard_counts,
    get_notifications,
    get_alerts,
    get_active_incidents,
    get_change_marker
TO beacon_app;

GRANT EXECUTE ON PROCEDURE
    create_user,
    update_user,
    verify_user,
    reject_user,
    set_user_role,
    change_password,
    record_activity,
    set_duty,
    create_report,
    accept_report,
    mark_arrived,
    resolve_report,
    link_repeat_report,
    mark_notifications_read
TO beacon_app;

COMMIT;

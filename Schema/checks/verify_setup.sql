SELECT
    (
        SELECT count(*)
        FROM information_schema.tables
        WHERE table_schema = 'public'
          AND table_type = 'BASE TABLE'
    ) AS tables,
    (
        SELECT count(*)
        FROM puroks
    ) AS puroks,
    (
        SELECT count(*)
        FROM pg_trigger t
        JOIN pg_class c ON c.oid = t.tgrelid
        WHERE c.relnamespace = 'public'::regnamespace
          AND NOT t.tgisinternal
    ) AS triggers,
    (
        SELECT count(*)
        FROM pg_proc p
        WHERE p.pronamespace = 'public'::regnamespace
          AND has_function_privilege('beacon_app', p.oid, 'EXECUTE')
    ) AS beacon_app_can_run;

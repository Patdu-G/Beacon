--- DO NOT TOUCH THIS


BEGIN;

-- ------------------------------------------------------------
-- 1. puroks
-- ------------------------------------------------------------
CREATE TABLE puroks (
    purok_id   integer GENERATED ALWAYS AS IDENTITY,
    name       varchar(100)  NOT NULL,
    latitude   numeric(10,7) NOT NULL,
    longitude  numeric(10,7) NOT NULL,

    CONSTRAINT pk_puroks           PRIMARY KEY (purok_id),
    CONSTRAINT uq_puroks_name      UNIQUE (name),
    CONSTRAINT ck_puroks_name      CHECK (btrim(name) <> ''),
    CONSTRAINT ck_puroks_latitude  CHECK (latitude  BETWEEN -90  AND 90),
    CONSTRAINT ck_puroks_longitude CHECK (longitude BETWEEN -180 AND 180)
);

-- ------------------------------------------------------------
-- 2. users (residents and staff)
-- ------------------------------------------------------------
CREATE TABLE users (
    user_id                 integer GENERATED ALWAYS AS IDENTITY,
    first_name              varchar(100) NOT NULL,
    middle_name             varchar(100),
    last_name               varchar(100) NOT NULL,
    gender                  varchar(10)  NOT NULL,
    birth_date              date         NOT NULL,
    mobile_no               varchar(13)  NOT NULL,
    purok_id                integer      NOT NULL,
    street                  varchar(150),          -- optional (not asked at sign-up)
    house_no                varchar(50)  NOT NULL,
    home_latitude           numeric(10,7),
    home_longitude          numeric(10,7),
    email                   varchar(190) NOT NULL,
    password_hash           varchar(255) NOT NULL,
    role                    varchar(20)  NOT NULL DEFAULT 'resident',
    position                varchar(120),
    account_status          varchar(20)  NOT NULL DEFAULT 'pending',
    emergency_contact_name  varchar(150),
    emergency_contact_no    varchar(13),
    on_duty_since           timestamptz,
    last_active_at          timestamptz,
    created_at              timestamptz  NOT NULL DEFAULT now(),

    CONSTRAINT pk_users PRIMARY KEY (user_id),
    CONSTRAINT uq_users_email UNIQUE (email),
    CONSTRAINT fk_users_purok FOREIGN KEY (purok_id)
        REFERENCES puroks (purok_id) ON DELETE RESTRICT,

    -- Required text cannot be only spaces
    CONSTRAINT ck_users_required_text CHECK (
        btrim(first_name) <> '' AND btrim(last_name) <> ''
        AND btrim(house_no) <> ''
        AND btrim(password_hash) <> ''
    ),
    CONSTRAINT ck_users_gender CHECK (gender IN ('Male', 'Female')),
    CONSTRAINT ck_users_birth_date CHECK (
        birth_date BETWEEN DATE '1900-01-01' AND CURRENT_DATE
    ),
    -- +639 followed by 9 digits, e.g. +639171234567
    CONSTRAINT ck_users_mobile_no CHECK (mobile_no ~ '^\+639[0-9]{9}$'),
    CONSTRAINT ck_users_emergency_no CHECK (
        emergency_contact_no IS NULL
        OR emergency_contact_no ~ '^\+639[0-9]{9}$'
    ),
    -- Lowercase, with one @ and no spaces
    CONSTRAINT ck_users_email CHECK (
        email = lower(email) AND email ~ '^[^@[:space:]]+@[^@[:space:]]+$'
    ),
    CONSTRAINT ck_users_role CHECK (
        role IN ('admin', 'official', 'responder', 'resident')
    ),
    CONSTRAINT ck_users_account_status CHECK (
        account_status IN ('pending', 'verified')
    ),
    -- Only residents wait for verification
    CONSTRAINT ck_users_staff_verified CHECK (
        role = 'resident' OR account_status = 'verified'
    ),
    -- Only staff have a position
    CONSTRAINT ck_users_position CHECK (
        role <> 'resident' OR position IS NULL
    ),
    -- Only responders go on duty
    CONSTRAINT ck_users_on_duty CHECK (
        role = 'responder' OR on_duty_since IS NULL
    ),
    -- The home pin needs both numbers. Residents must have one.
    CONSTRAINT ck_users_home_pin CHECK (
        (home_latitude IS NULL) = (home_longitude IS NULL)
        AND (role <> 'resident' OR home_latitude IS NOT NULL)
    ),
    CONSTRAINT ck_users_home_latitude  CHECK (home_latitude  BETWEEN -90  AND 90),
    CONSTRAINT ck_users_home_longitude CHECK (home_longitude BETWEEN -180 AND 180)
);

-- ------------------------------------------------------------
-- 3. reports (one row holds the whole life of a report)
-- ------------------------------------------------------------
CREATE TABLE reports (
    -- Saved when the resident sends it
    report_id         integer GENERATED ALWAYS AS IDENTITY,
    user_id           integer       NOT NULL,
    incident_type     varchar(20)   NOT NULL,
    purok_id          integer       NOT NULL,
    latitude          numeric(10,7) NOT NULL,
    longitude         numeric(10,7) NOT NULL,
    gps_accuracy_m    integer,       -- 10 = within 10 m. Empty = pin not from GPS
    description       text,
    photo             varchar(255),
    status            varchar(20)   NOT NULL DEFAULT 'received',
    created_at        timestamptz   NOT NULL DEFAULT now(),

    -- Saved when staff confirm this repeats another report.
    -- Empty = this is the main report.
    main_report_id    integer,

    -- Saved when a responder takes it
    responder_id      integer,
    responded_at      timestamptz,
    eta_minutes       smallint,
    arrived_at        timestamptz,

    -- Saved when it is resolved
    outcome           varchar(20),
    anyone_hurt       boolean,
    resolution_note   text,
    resolution_photo  varchar(255),
    resolved_at       timestamptz,

    CONSTRAINT pk_reports PRIMARY KEY (report_id),
    CONSTRAINT fk_reports_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_reports_purok FOREIGN KEY (purok_id)
        REFERENCES puroks (purok_id) ON DELETE RESTRICT,
    CONSTRAINT fk_reports_responder FOREIGN KEY (responder_id)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_reports_main_report FOREIGN KEY (main_report_id)
        REFERENCES reports (report_id) ON DELETE RESTRICT,

    CONSTRAINT ck_reports_incident_type CHECK (
        incident_type IN ('fire', 'medical', 'crime', 'disaster')
    ),
    CONSTRAINT ck_reports_latitude     CHECK (latitude  BETWEEN -90  AND 90),
    CONSTRAINT ck_reports_longitude    CHECK (longitude BETWEEN -180 AND 180),
    CONSTRAINT ck_reports_gps_accuracy CHECK (gps_accuracy_m >= 0),
    CONSTRAINT ck_reports_status CHECK (
        status IN ('received', 'responding', 'resolved')
    ),
    -- A report cannot be a repeat of itself
    CONSTRAINT ck_reports_main_report CHECK (main_report_id <> report_id),
    CONSTRAINT ck_reports_eta CHECK (eta_minutes >= 0),
    CONSTRAINT ck_reports_outcome CHECK (
        outcome IN ('on_site', 'turned_over', 'false_alarm')
    ),

    -- Received: nobody has taken it yet.
    -- Responding and resolved: the responder and time are required.
    CONSTRAINT ck_reports_responder_details CHECK (
        (status = 'received'
            AND responder_id IS NULL AND responded_at IS NULL
            AND eta_minutes IS NULL AND arrived_at IS NULL)
        OR
        (status <> 'received'
            AND responder_id IS NOT NULL AND responded_at IS NOT NULL)
    ),
    -- Resolved: the outcome details are required. Before that, they stay empty.
    CONSTRAINT ck_reports_resolution_details CHECK (
        (status = 'resolved'
            AND outcome IS NOT NULL AND anyone_hurt IS NOT NULL
            AND resolution_note IS NOT NULL AND btrim(resolution_note) <> ''
            AND resolved_at IS NOT NULL)
        OR
        (status <> 'resolved'
            AND outcome IS NULL AND anyone_hurt IS NULL
            AND resolution_note IS NULL AND resolution_photo IS NULL
            AND resolved_at IS NULL)
    ),
    -- The times must be in order. Empty times are skipped.
    CONSTRAINT ck_reports_time_order CHECK (
        responded_at >= created_at
        AND arrived_at >= responded_at
        AND resolved_at >= responded_at
        AND resolved_at >= arrived_at
    )
);

-- ------------------------------------------------------------
-- 4. notifications (one row for each person told about a report)
-- ------------------------------------------------------------
CREATE TABLE notifications (
    notification_id  bigint GENERATED ALWAYS AS IDENTITY,
    user_id          integer     NOT NULL,
    report_id        integer     NOT NULL,
    type             varchar(20) NOT NULL,
    read_at          timestamptz,
    created_at       timestamptz NOT NULL DEFAULT now(),

    CONSTRAINT pk_notifications PRIMARY KEY (notification_id),
    -- Nobody is told the same thing twice
    CONSTRAINT uq_notifications_once UNIQUE (user_id, report_id, type),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_report FOREIGN KEY (report_id)
        REFERENCES reports (report_id) ON DELETE CASCADE,
    CONSTRAINT ck_notifications_type CHECK (
        type IN ('new_report', 'nearby', 'received', 'responding', 'resolved')
    )
);

-- ------------------------------------------------------------
-- 5. push_devices (phones and browsers to notify)
-- ------------------------------------------------------------
CREATE TABLE push_devices (
    device_id   integer GENERATED ALWAYS AS IDENTITY,
    user_id     integer     NOT NULL,
    push_token  text        NOT NULL,
    created_at  timestamptz NOT NULL DEFAULT now(),

    CONSTRAINT pk_push_devices PRIMARY KEY (device_id),
    CONSTRAINT uq_push_devices_token UNIQUE (push_token),
    CONSTRAINT fk_push_devices_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE,
    CONSTRAINT ck_push_devices_token CHECK (btrim(push_token) <> '')
);

-- ------------------------------------------------------------
-- 6. role_changes (who changed a user's role, and when)
-- ------------------------------------------------------------
CREATE TABLE role_changes (
    role_change_id  integer GENERATED ALWAYS AS IDENTITY,
    user_id         integer     NOT NULL,
    old_role        varchar(20) NOT NULL,
    new_role        varchar(20) NOT NULL,
    changed_by      integer     NOT NULL,
    changed_at      timestamptz NOT NULL DEFAULT now(),

    CONSTRAINT pk_role_changes PRIMARY KEY (role_change_id),
    CONSTRAINT fk_role_changes_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_role_changes_changed_by FOREIGN KEY (changed_by)
        REFERENCES users (user_id) ON DELETE RESTRICT,
    CONSTRAINT ck_role_changes_old_role CHECK (
        old_role IN ('admin', 'official', 'responder', 'resident')
    ),
    CONSTRAINT ck_role_changes_new_role CHECK (
        new_role IN ('admin', 'official', 'responder', 'resident')
    ),
    CONSTRAINT ck_role_changes_different CHECK (old_role <> new_role)
);

-- ------------------------------------------------------------
-- 7. hotlines (emergency numbers)
-- ------------------------------------------------------------
CREATE TABLE hotlines (
    hotline_id  integer GENERATED ALWAYS AS IDENTITY,
    name        varchar(150) NOT NULL,
    phone_no    varchar(20)  NOT NULL,

    CONSTRAINT pk_hotlines PRIMARY KEY (hotline_id),
    CONSTRAINT ck_hotlines_name     CHECK (btrim(name) <> ''),
    CONSTRAINT ck_hotlines_phone_no CHECK (btrim(phone_no) <> '')
);

-- ------------------------------------------------------------
-- Starting data: temporary puroks
-- The pins are PLACEHOLDERS inside Barangay Wawa, not the real
-- locations. Update these rows later. Do not delete them.
-- ------------------------------------------------------------
INSERT INTO puroks (name, latitude, longitude) VALUES
    ('Purok 1', 14.0648, 121.0750),
    ('Purok 2', 14.0680, 121.0820),
    ('Purok 3', 14.0615, 121.0757),
    ('Purok 4', 14.0635, 121.0795),
    ('Purok 5', 14.0635, 121.0840),
    ('Purok 6', 14.0590, 121.0818),
    ('Purok 7', 14.0660, 121.0775);

COMMIT;

-- ------------------------------------------------------------
-- Check: this should list 7 tables
-- ------------------------------------------------------------
SELECT table_name
FROM information_schema.tables
WHERE table_schema = 'public' AND table_type = 'BASE TABLE'
ORDER BY table_name;

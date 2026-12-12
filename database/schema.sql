-- BEACON database (MySQL / MariaDB in XAMPP).
-- setup.php runs this file, then fills the tables with the sample data.

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS push_tokens, api_tokens, alerts, incidents, users;
SET FOREIGN_KEY_CHECKS = 1;

-- Everyone who can sign in: admins, officials, responders and residents
CREATE TABLE users (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name              VARCHAR(100) NOT NULL,
  email             VARCHAR(190) NULL UNIQUE,
  password_hash     VARCHAR(255) NULL,
  contact           VARCHAR(20)  NOT NULL,
  role              ENUM('admin','official','responder','resident') NOT NULL,
  position          VARCHAR(100) NOT NULL DEFAULT '',      -- staff title (e.g. "BPAT / Tanod")
  purok             VARCHAR(20)  NULL,                     -- residents only
  gender            VARCHAR(20)  NULL,
  address           VARCHAR(120) NOT NULL DEFAULT '',
  emergency_name    VARCHAR(80)  NOT NULL DEFAULT '',
  emergency_contact VARCHAR(20)  NOT NULL DEFAULT '',
  prefs             TEXT NULL,                             -- JSON: {"sms":true,"push":true,"advisories":false}
  on_duty           TINYINT(1)   NOT NULL DEFAULT 0,       -- responders
  duty_since        DATETIME     NULL,
  account           ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  last_active_at    DATETIME     NULL,
  created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Emergency reports. The timeline comes from the four timestamps.
CREATE TABLE incidents (
  id               VARCHAR(12)  PRIMARY KEY,                -- BCN-0142
  type             ENUM('fire','medical','crime','disaster') NOT NULL,
  status           ENUM('received','responding','resolved') NOT NULL DEFAULT 'received',
  purok            VARCHAR(20)  NOT NULL,
  landmark         VARCHAR(120) NULL,
  reporter_id      INT UNSIGNED NULL,
  reporter_name    VARCHAR(100) NOT NULL,
  reporter_contact VARCHAR(20)  NULL,
  responder_id     INT UNSIGNED NULL,
  note             VARCHAR(500) NOT NULL DEFAULT '',
  photo            VARCHAR(100) NULL,                       -- file name in uploads/incidents/
  lat              DECIMAL(9,6) NULL,
  lng              DECIMAL(9,6) NULL,
  accuracy_m       INT          NULL,
  outcome          ENUM('resolved_on_site','turned_over','false_alarm') NULL,
  injuries         TINYINT(1)   NULL,
  resolution_note  VARCHAR(500) NULL,
  reported_at      DATETIME     NOT NULL,
  responded_at     DATETIME     NULL,                       -- responder accepted (hall alarm stops)
  arrived_at       DATETIME     NULL,
  resolved_at      DATETIME     NULL,
  CONSTRAINT fk_inc_reporter  FOREIGN KEY (reporter_id)  REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_inc_responder FOREIGN KEY (responder_id) REFERENCES users (id) ON DELETE SET NULL,
  INDEX idx_status (status),
  INDEX idx_reporter (reporter_id),
  INDEX idx_reported (reported_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Alerts and advisories the barangay sends to residents
CREATE TABLE alerts (
  id          VARCHAR(40)  PRIMARY KEY,                     -- fire-purok3
  kind        ENUM('fire','medical','crime','disaster','advisory') NOT NULL,
  title       VARCHAR(160) NOT NULL,
  body        VARCHAR(500) NOT NULL,
  summary     VARCHAR(300) NOT NULL,
  status_text VARCHAR(80)  NULL,                            -- "Responders on the way"
  is_live     TINYINT(1)   NOT NULL DEFAULT 0,
  incident_id VARCHAR(12)  NULL,
  area_label  VARCHAR(120) NOT NULL,
  area_purok  VARCHAR(20)  NULL,
  steps       TEXT NOT NULL,                                -- JSON array of strings
  updates     TEXT NOT NULL,                                -- JSON array of [datetime, text]
  issued_at   DATETIME     NOT NULL,
  CONSTRAINT fk_alert_incident FOREIGN KEY (incident_id) REFERENCES incidents (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Mobile app sign-ins. Only a SHA-256 of the token is stored.
CREATE TABLE api_tokens (
  token_hash   CHAR(64)     PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_used_at DATETIME     NULL,
  expires_at   DATETIME     NOT NULL,
  CONSTRAINT fk_token_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Expo push tokens, so the server can notify phones (new incidents, status changes, alerts)
CREATE TABLE push_tokens (
  token      VARCHAR(255) PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  platform   VARCHAR(10)  NOT NULL DEFAULT '',
  updated_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_push_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

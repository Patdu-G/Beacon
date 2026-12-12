-- BEACON update: street is optional (sign-up no longer asks for it).
-- Run once on a database that was loaded from beacon_upd.sql before this change.
-- A database loaded fresh from beacon_upd.sql already has it.

BEGIN;

ALTER TABLE users ALTER COLUMN street DROP NOT NULL;

ALTER TABLE users DROP CONSTRAINT ck_users_required_text;
ALTER TABLE users ADD CONSTRAINT ck_users_required_text CHECK (
    btrim(first_name) <> '' AND btrim(last_name) <> ''
    AND btrim(password_hash) <> ''
);

-- Blank street is saved as empty (NULL)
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

COMMIT;

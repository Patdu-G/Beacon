BEGIN;

INSERT INTO puroks (name, latitude, longitude)
VALUES
    ('Purok 1', 14.0648, 121.0750),
    ('Purok 2', 14.0680, 121.0820),
    ('Purok 3', 14.0615, 121.0757),
    ('Purok 4', 14.0635, 121.0795),
    ('Purok 5', 14.0635, 121.0840),
    ('Purok 6', 14.0590, 121.0818),
    ('Purok 7', 14.0660, 121.0775);

COMMIT;

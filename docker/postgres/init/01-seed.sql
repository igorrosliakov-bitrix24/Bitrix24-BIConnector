CREATE TABLE IF NOT EXISTS offices (
    "ID" SERIAL PRIMARY KEY,
    "CITY" VARCHAR(100) NOT NULL,
    "COUNTRY" VARCHAR(100) NOT NULL,
    "ADDRESS" VARCHAR(255) NOT NULL,
    "OPENED_AT" TIMESTAMP NOT NULL
);

INSERT INTO offices ("CITY", "COUNTRY", "ADDRESS", "OPENED_AT")
VALUES
    ('Tokyo', 'Japan', '1-1 Marunouchi, Chiyoda City, Tokyo', '2026-03-10 09:00:00'),
    ('London', 'United Kingdom', '221B Baker Street, London', '2026-03-11 10:30:00'),
    ('Istanbul', 'Turkey', 'Istiklal Avenue 45, Beyoglu, Istanbul', '2026-03-12 12:15:00');

CREATE TABLE IF NOT EXISTS friendly_columns (
    "Created By" VARCHAR(100) NOT NULL,
    "Office Name" VARCHAR(120) NOT NULL,
    "City / Region" VARCHAR(120) NOT NULL,
    "Opened At" TIMESTAMP NOT NULL
);

INSERT INTO friendly_columns ("Created By", "Office Name", "City / Region", "Opened At")
VALUES
    ('Alice Johnson', 'Marunouchi Hub', 'Tokyo / Japan', '2026-03-20 09:15:00'),
    ('Bob Smith', 'Baker Street Desk', 'London / United Kingdom', '2026-03-21 11:00:00'),
    ('Carol Davis', 'Istiklal Studio', 'Istanbul / Turkey', '2026-03-22 14:45:00');

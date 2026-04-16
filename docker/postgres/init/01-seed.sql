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

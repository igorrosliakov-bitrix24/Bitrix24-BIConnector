CREATE TABLE IF NOT EXISTS users (
    ID INT NOT NULL AUTO_INCREMENT,
    NAME VARCHAR(100) NOT NULL,
    EMAIL VARCHAR(150) NOT NULL,
    CREATED_AT DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (ID)
);

INSERT INTO users (NAME, EMAIL, CREATED_AT)
VALUES
    ('Alice Johnson', 'alice@example.com', '2026-04-01 10:00:00'),
    ('Bob Smith', 'bob@example.com', '2026-04-02 11:30:00'),
    ('Carol Davis', 'carol@example.com', '2026-04-03 14:15:00');

CREATE TABLE IF NOT EXISTS friendly_columns (
    `Created By` VARCHAR(100) NOT NULL,
    `Office Name` VARCHAR(120) NOT NULL,
    `City / Region` VARCHAR(120) NOT NULL,
    `Opened At` DATETIME NOT NULL
);

INSERT INTO friendly_columns (`Created By`, `Office Name`, `City / Region`, `Opened At`)
VALUES
    ('Alice Johnson', 'Marunouchi Hub', 'Tokyo / Japan', '2026-04-10 09:15:00'),
    ('Bob Smith', 'Baker Street Desk', 'London / United Kingdom', '2026-04-11 11:00:00'),
    ('Carol Davis', 'Istiklal Studio', 'Istanbul / Turkey', '2026-04-12 14:45:00');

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

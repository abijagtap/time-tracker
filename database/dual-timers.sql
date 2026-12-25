ALTER TABLE time_breaks
    ADD COLUMN is_pause TINYINT(1) NOT NULL DEFAULT 0;

INSERT INTO migrations (migration, batch)
SELECT '2026_12_24_000001_distinguish_pauses', COALESCE(MAX(batch), 0) + 1
FROM migrations;

-- For the existing time_breaks table, before the dual-timer update.
ALTER TABLE time_breaks
    ADD COLUMN is_pause TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN is_switch TINYINT(1) NOT NULL DEFAULT 0;

SET @tracker_batch = (SELECT COALESCE(MAX(batch), 0) + 1 FROM migrations);
INSERT INTO migrations (migration, batch) VALUES
    ('2026_12_24_000001_distinguish_pauses', @tracker_batch),
    ('2026_12_24_000002_track_timer_switches', @tracker_batch);

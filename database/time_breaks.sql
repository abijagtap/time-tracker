CREATE TABLE IF NOT EXISTS time_breaks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    time_entry_id BIGINT UNSIGNED NOT NULL,
    started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ended_at TIMESTAMP NULL DEFAULT NULL,
    duration_seconds INT UNSIGNED NOT NULL DEFAULT 0,
    category VARCHAR(30) NULL,
    notes VARCHAR(255) NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT time_breaks_time_entry_id_foreign
        FOREIGN KEY (time_entry_id) REFERENCES time_entries(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO migrations (migration, batch)
SELECT '2026_12_23_000001_create_time_breaks', COALESCE(MAX(batch), 0) + 1
FROM migrations
HAVING COUNT(CASE WHEN migration = '2026_12_23_000001_create_time_breaks' THEN 1 END) = 0;

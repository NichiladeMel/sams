SET @sams_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'institution_admission_round'
          AND COLUMN_NAME = 'pipeline_stage'
    ),
    'SELECT ''pipeline_stage already exists'' AS migration_status',
    'ALTER TABLE `institution_admission_round`
        ADD COLUMN `pipeline_stage` VARCHAR(32) DEFAULT NULL'
);
PREPARE sams_statement FROM @sams_sql;
EXECUTE sams_statement;
DEALLOCATE PREPARE sams_statement;

SET @sams_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'list'
          AND COLUMN_NAME = 'is_draft'
    ),
    'SELECT ''is_draft already exists'' AS migration_status',
    'ALTER TABLE `list`
        ADD COLUMN `is_draft` TINYINT(1) NOT NULL DEFAULT 0'
);
PREPARE sams_statement FROM @sams_sql;
EXECUTE sams_statement;
DEALLOCATE PREPARE sams_statement;

CREATE TABLE IF NOT EXISTS list_draft_ranking (
    list_id INT NOT NULL,
    application_id INT NOT NULL,
    category_id INT NOT NULL,
    list_rank INT NOT NULL,
    category_score DECIMAL(6,2) NOT NULL,
    PRIMARY KEY (list_id, category_id, application_id),
    KEY application_id (application_id, category_id),
    CONSTRAINT list_draft_ranking_ibfk_1
        FOREIGN KEY (list_id) REFERENCES `list` (list_id),
    CONSTRAINT list_draft_ranking_ibfk_2
        FOREIGN KEY (application_id, category_id)
        REFERENCES application_category (application_id, category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Select the existing SAMS database and run this whole file (MySQL or MariaDB).
-- Back up first and pause writes. ALTER TABLE commits immediately.
-- The old DOB range columns are removed. Update any applicant queries using them first.
-- It is safe to restart after an interrupted run. Fresh installs use schema.sql + seed.sql.
DROP PROCEDURE IF EXISTS migrate_platform_admin_round;
DELIMITER //
CREATE PROCEDURE migrate_platform_admin_round()
BEGIN
    DECLARE round_columns TEXT;
    DECLARE template_2027 INT;
    DECLARE allocated DECIMAL(10,2);
    DECLARE missing_total DECIMAL(10,2);
    DECLARE legacy_quotas BOOLEAN DEFAULT FALSE;
    DECLARE legacy_cycle BOOLEAN DEFAULT FALSE;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    -- Add only missing columns. Some databases have just part of the new schedule.
    SELECT GROUP_CONCAT(column_name) INTO round_columns
    FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'admission_round';

    IF NOT FIND_IN_SET('admission_year', round_columns) THEN
        ALTER TABLE admission_round ADD admission_year SMALLINT UNSIGNED AFTER admission_round_id;
    END IF;
    IF NOT FIND_IN_SET('max_school_preferences', round_columns) THEN
        ALTER TABLE admission_round ADD max_school_preferences INT;
    END IF;
    IF NOT FIND_IN_SET('dob_cutoff', round_columns) THEN
        ALTER TABLE admission_round ADD dob_cutoff DATE AFTER max_school_preferences;
    END IF;
    IF NOT FIND_IN_SET('eligibility_cutoff_date', round_columns) THEN
        ALTER TABLE admission_round ADD eligibility_cutoff_date DATE AFTER dob_cutoff;
    END IF;
    IF NOT FIND_IN_SET('applications_open_date', round_columns) THEN
        ALTER TABLE admission_round ADD applications_open_date DATE;
    END IF;
    IF NOT FIND_IN_SET('applications_close_date', round_columns) THEN
        ALTER TABLE admission_round ADD applications_close_date DATE;
    END IF;
    IF NOT FIND_IN_SET('interview_cutoff_date', round_columns) THEN
        ALTER TABLE admission_round ADD interview_cutoff_date DATE AFTER applications_close_date;
    END IF;
    IF NOT FIND_IN_SET('provisional_list_date', round_columns) THEN
        ALTER TABLE admission_round ADD provisional_list_date DATE AFTER interview_cutoff_date;
    END IF;
    IF NOT FIND_IN_SET('appeals_close_date', round_columns) THEN
        ALTER TABLE admission_round ADD appeals_close_date DATE AFTER provisional_list_date;
    END IF;
    IF NOT FIND_IN_SET('appeal_review_open_date', round_columns) THEN
        ALTER TABLE admission_round ADD appeal_review_open_date DATE AFTER appeals_close_date;
    END IF;
    IF NOT FIND_IN_SET('appeal_review_close_date', round_columns) THEN
        ALTER TABLE admission_round ADD appeal_review_close_date DATE AFTER appeal_review_open_date;
    END IF;
    IF NOT FIND_IN_SET('final_list_date', round_columns) THEN
        ALTER TABLE admission_round ADD final_list_date DATE AFTER appeal_review_close_date;
    END IF;

    -- Fill missing years from the original template titles. Never guess an unknown year.
    UPDATE admission_round r JOIN application_template t ON t.id = r.application_template_id
    SET r.admission_year = RIGHT(t.title, 4)
    WHERE (r.admission_year IS NULL OR r.admission_year = 0) AND t.title REGEXP '[0-9]{4}$';
    IF NOT EXISTS (SELECT 1 FROM admission_round WHERE admission_year IS NULL)
       AND EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE()
                   AND table_name = 'admission_round' AND column_name = 'admission_year' AND is_nullable = 'YES') THEN
        ALTER TABLE admission_round MODIFY admission_year SMALLINT UNSIGNED NOT NULL;
    END IF;

    -- Remove the previous default without changing any saved school limits.
    IF EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE()
               AND table_name = 'admission_round' AND column_name = 'max_school_preferences'
               AND column_default = '4') THEN
        ALTER TABLE admission_round ALTER COLUMN max_school_preferences DROP DEFAULT;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE()
                   AND table_name = 'category' AND column_name = 'percentage') THEN
        ALTER TABLE category ADD percentage DECIMAL(5,2);
    END IF;
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.table_constraints tc
        JOIN information_schema.check_constraints cc ON cc.constraint_schema = tc.constraint_schema
            AND cc.constraint_name = tc.constraint_name
        WHERE tc.table_schema = DATABASE() AND tc.table_name = 'category'
          AND tc.constraint_type = 'CHECK' AND LOWER(cc.check_clause) LIKE '%percentage%'
    ) AND NOT EXISTS (SELECT 1 FROM category WHERE percentage NOT BETWEEN 0 AND 100) THEN
        ALTER TABLE category ADD CONSTRAINT chk_pa_percentage CHECK (percentage BETWEEN 0 AND 100);
    END IF;

    -- Incomplete legacy tables are kept for manual review instead of being dropped.
    SELECT COUNT(*) = 9 INTO legacy_cycle FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'admission_cycle'
      AND column_name IN ('admission_cycle','eligibility_cutoff_date','applications_close_date',
        'interview_cutoff_date','provisional_list_date','appeals_close_date',
        'appeal_review_open_date','appeal_review_close_date','final_list_date');
    SELECT COUNT(*) = 7 INTO legacy_quotas FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'global_rules'
      AND column_name IN ('id','quota_proximity','quota_past_pupils','quota_siblings',
        'quota_staff','quota_transferred','quota_abroad_returnee');

    DROP TEMPORARY TABLE IF EXISTS pa_quotas;
    CREATE TEMPORARY TABLE pa_quotas AS
        SELECT id AS position_id, name, percentage FROM category WHERE 1 = 0;

    START TRANSACTION;
    -- Clear only the obsolete seeded window before importing any customised cycle dates.
    UPDATE admission_round
    SET applications_open_date = IF(applications_open_date = '2026-09-01', NULL, applications_open_date),
        applications_close_date = NULLIF(applications_close_date, '2026-10-31')
    WHERE admission_year = 2027 AND is_deleted = 0 AND admission_round_id = 2
      AND (applications_open_date = '2026-09-01' OR eligibility_cutoff_date IS NULL OR interview_cutoff_date IS NULL);

    IF legacy_cycle THEN
        UPDATE admission_round r JOIN admission_cycle ac ON ac.admission_cycle = r.admission_year
        SET r.eligibility_cutoff_date = COALESCE(r.eligibility_cutoff_date, ac.eligibility_cutoff_date),
            r.applications_close_date = COALESCE(r.applications_close_date, ac.applications_close_date),
            r.interview_cutoff_date = COALESCE(r.interview_cutoff_date, ac.interview_cutoff_date),
            r.provisional_list_date = COALESCE(r.provisional_list_date, ac.provisional_list_date),
            r.appeals_close_date = COALESCE(r.appeals_close_date, ac.appeals_close_date),
            r.appeal_review_open_date = COALESCE(r.appeal_review_open_date, ac.appeal_review_open_date),
            r.appeal_review_close_date = COALESCE(r.appeal_review_close_date, ac.appeal_review_close_date),
            r.final_list_date = COALESCE(r.final_list_date, ac.final_list_date)
        WHERE r.is_deleted = 0;
        IF EXISTS (SELECT 1 FROM information_schema.columns WHERE table_schema = DATABASE()
                   AND table_name = 'admission_cycle' AND column_name = 'ended_at') THEN
            UPDATE admission_round r JOIN admission_cycle ac ON ac.admission_cycle = r.admission_year
            SET r.is_admission_round_complete = 1 WHERE ac.ended_at IS NOT NULL AND r.is_deleted = 0;
        END IF;
    END IF;

    -- Fill missing 2027 dates without overwriting administrator changes.
    UPDATE admission_round
    SET dob_cutoff = COALESCE(dob_cutoff, '2027-01-31'),
        eligibility_cutoff_date = COALESCE(eligibility_cutoff_date, '2026-06-30'),
        applications_close_date = COALESCE(applications_close_date, '2026-07-30'),
        interview_cutoff_date = COALESCE(interview_cutoff_date, '2026-09-30'),
        provisional_list_date = COALESCE(provisional_list_date, '2026-10-15'),
        appeals_close_date = COALESCE(appeals_close_date, '2026-10-31'),
        appeal_review_open_date = COALESCE(appeal_review_open_date, '2026-11-16'),
        appeal_review_close_date = COALESCE(appeal_review_close_date, '2026-12-13'),
        final_list_date = COALESCE(final_list_date, '2026-12-20')
    WHERE admission_year = 2027 AND is_deleted = 0;

    SELECT IF(COUNT(DISTINCT application_template_id) = 1, MIN(application_template_id), NULL)
    INTO template_2027 FROM admission_round WHERE admission_year = 2027 AND is_deleted = 0;

    INSERT INTO pa_quotas VALUES
        (1, 'School proximity', 50), (2, 'Past pupils', 25), (3, 'Siblings', 15),
        (4, 'Education staff', 5), (5, 'Transferred officers', 4),
        (6, 'Returning from abroad', 1), (7, 'Other', 0);
    IF legacy_quotas THEN
        UPDATE pa_quotas q JOIN global_rules g ON g.id = 1
        SET q.percentage = CASE q.position_id
            WHEN 1 THEN g.quota_proximity WHEN 2 THEN g.quota_past_pupils
            WHEN 3 THEN g.quota_siblings WHEN 4 THEN g.quota_staff
            WHEN 5 THEN g.quota_transferred WHEN 6 THEN g.quota_abroad_returnee ELSE 0 END;
    END IF;

    IF template_2027 IS NOT NULL THEN
        -- Leave existing allocations alone. Keep legacy quotas for review if they conflict.
        IF EXISTS (
            SELECT 1 FROM category c JOIN form f ON f.form_id = c.form_id
            JOIN pa_quotas q ON q.name = c.name
            WHERE f.application_template_id = template_2027 AND c.is_deleted = 0 AND f.is_deleted = 0
              AND c.percentage <> q.percentage
        ) THEN
            SET legacy_quotas = FALSE;
        END IF;
        DELETE q FROM pa_quotas q JOIN category c ON c.name = q.name
        JOIN form f ON f.form_id = c.form_id
        WHERE f.application_template_id = template_2027 AND c.is_deleted = 0 AND f.is_deleted = 0
          AND c.percentage IS NOT NULL;
        SELECT COALESCE(SUM(c.percentage), 0) INTO allocated FROM category c
        JOIN form f ON f.form_id = c.form_id
        WHERE f.application_template_id = template_2027 AND c.is_deleted = 0 AND f.is_deleted = 0;
        SELECT COALESCE(SUM(percentage), 0) INTO missing_total FROM pa_quotas;
        IF allocated + missing_total > 100 THEN
            SET legacy_quotas = FALSE;
            UPDATE pa_quotas SET percentage = 0;
        END IF;

        -- An interrupted upgrade might have created a category without its percentage.
        UPDATE category c JOIN form f ON f.form_id = c.form_id JOIN pa_quotas q ON q.name = c.name
        SET c.percentage = q.percentage
        WHERE f.application_template_id = template_2027 AND c.is_deleted = 0 AND f.is_deleted = 0
          AND c.percentage IS NULL;
        DELETE q FROM pa_quotas q JOIN category c ON c.name = q.name
        JOIN form f ON f.form_id = c.form_id
        WHERE f.application_template_id = template_2027 AND c.is_deleted = 0 AND f.is_deleted = 0;

        INSERT INTO form (name, application_template_id, created_at, updated_at)
        SELECT q.name, template_2027, NOW(), NOW() FROM pa_quotas q
        WHERE NOT EXISTS (SELECT 1 FROM form f WHERE f.application_template_id = template_2027
                          AND f.name = q.name AND f.is_deleted = 0 AND f.is_common = 0)
        ORDER BY q.position_id;
        INSERT INTO category (name, percentage, form_id, created_at, updated_at)
        SELECT q.name, q.percentage, MIN(f.form_id), NOW(), NOW()
        FROM pa_quotas q JOIN form f ON f.name = q.name
        WHERE f.application_template_id = template_2027 AND f.is_deleted = 0 AND f.is_common = 0
        GROUP BY q.position_id, q.name, q.percentage ORDER BY q.position_id;
    END IF;
    COMMIT;
    DROP TEMPORARY TABLE pa_quotas;

    IF FIND_IN_SET('cutoff_dob_lower', round_columns) THEN
        ALTER TABLE admission_round DROP COLUMN cutoff_dob_lower;
    END IF;
    IF FIND_IN_SET('cutoff_dob_upper', round_columns) THEN
        ALTER TABLE admission_round DROP COLUMN cutoff_dob_upper;
    END IF;
    IF legacy_cycle THEN
        IF NOT EXISTS (
            SELECT 1 FROM admission_cycle ac WHERE NOT EXISTS (
                SELECT 1 FROM admission_round r WHERE r.admission_year = ac.admission_cycle AND r.is_deleted = 0
                AND (ac.eligibility_cutoff_date IS NULL OR ac.eligibility_cutoff_date = r.eligibility_cutoff_date)
                AND (ac.applications_close_date IS NULL OR ac.applications_close_date = r.applications_close_date)
                AND (ac.interview_cutoff_date IS NULL OR ac.interview_cutoff_date = r.interview_cutoff_date)
                AND (ac.provisional_list_date IS NULL OR ac.provisional_list_date = r.provisional_list_date)
                AND (ac.appeals_close_date IS NULL OR ac.appeals_close_date = r.appeals_close_date)
                AND (ac.appeal_review_open_date IS NULL OR ac.appeal_review_open_date = r.appeal_review_open_date)
                AND (ac.appeal_review_close_date IS NULL OR ac.appeal_review_close_date = r.appeal_review_close_date)
                AND (ac.final_list_date IS NULL OR ac.final_list_date = r.final_list_date))
        ) THEN
            DROP TABLE admission_cycle;
        END IF;
    END IF;
    IF legacy_quotas AND template_2027 IS NOT NULL THEN
        DROP TABLE global_rules;
    END IF;
END//
DELIMITER ;
CALL migrate_platform_admin_round();
DROP PROCEDURE IF EXISTS migrate_platform_admin_round;

CREATE DATABASE IF NOT EXISTS sams;
USE sams;

CREATE TABLE IF NOT EXISTS applicant (
	id INT AUTO_INCREMENT PRIMARY KEY,
    nic VARCHAR(15) not null,	-- strictly assumes that all applicants are sri lankan citizens
    full_name VARCHAR(150) NOT NULL, -- do we need to break this down?
    phone VARCHAR(10),
    address VARCHAR(255), -- do we break this down as line 1 line 2
    email VARCHAR(150) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    password_hash VARCHAR(255) NOT null,
    email_verified_at DATETIME NULL,
    phone_verified_at DATETIME NULL,
    verification_status ENUM('pending', 'verified') NOT NULL DEFAULT 'pending',
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    UNIQUE INDEX uk_applicant_active_nic ((IF(is_deleted = 0, nic, NULL))),
    UNIQUE INDEX uk_applicant_active_email ((IF(is_deleted = 0, email, NULL)))
);

CREATE TABLE applicant_contact_verification (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    applicant_id INT NOT NULL,
    contact_type ENUM('email', 'phone') NOT NULL,
    pending_value VARCHAR(150) NULL, -- set only when verifying a new value not yet written to applicant
    code_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    verified_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    FOREIGN KEY (applicant_id) REFERENCES applicant(id),
    INDEX idx_contact_verification_lookup
        (applicant_id, contact_type, verified_at, expires_at)
);

-- Forgot-password OTPs. user_type+user_id is polymorphic (applicant or official_user),
-- so no FK; the app resolves the row to use before issuing/checking a code.
CREATE TABLE password_reset_request (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_type ENUM('applicant', 'official') NOT NULL,
    user_id INT NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    INDEX idx_password_reset_lookup (user_type, user_id, used_at, expires_at)
);

-- Generic request-rate tracking (one row per hit); bucket is caller-defined,
-- e.g. 'register:ip:203.0.113.5'. See RateLimiter::tooMany().
CREATE TABLE rate_limit_hit (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    bucket VARCHAR(150) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id),
    INDEX idx_rate_limit_bucket_time (bucket, created_at)
);

CREATE TABLE IF NOT EXISTS religion (
    code   CHAR(1) PRIMARY KEY,   -- B, C, M, H, O
    label  VARCHAR(20) NOT NULL
);

INSERT INTO religion (code, label) VALUES
('B', 'Buddhist'),
('C', 'Christian'),
('M', 'Muslim'),
('H', 'Hindu'),
('O', 'Other');

CREATE TABLE IF NOT EXISTS child (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(25) NOT NULL,
    last_name VARCHAR(30) NOT NULL,
    gender CHAR(1), -- M-male F-female
    religion CHAR(1),
    birth_certificate_no VARCHAR(6) NOT NULL UNIQUE, -- check real number of digits
    dob DATE NOT null,
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    FOREIGN KEY (religion) REFERENCES religion(code)
);

CREATE TABLE IF NOT EXISTS applicant_child (
    child_id INT NOT NULL,
    applicant_id INT NOT NULL,
    relationship CHAR(1), -- M-mother F-father G-guardian
    is_primary_guardian   BOOLEAN NOT NULL DEFAULT FALSE,
    house_lat DECIMAL(10,7) DEFAULT NULL, -- confirmed via a map pin by a board writer
    house_lng DECIMAL(10,7) DEFAULT NULL,
    PRIMARY KEY (child_id, applicant_id),
    FOREIGN KEY (child_id) REFERENCES child(id),
    FOREIGN KEY (applicant_id) REFERENCES applicant(id)
);

CREATE TABLE IF NOT EXISTS institution (
    institution_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150),
    address VARCHAR(255), -- line breakdown required?
    phone VARCHAR(10),
    applications_editable_period INT,
    total_seats INT,
    armed_forces_seats INT,
    lat DECIMAL(10,7) DEFAULT NULL, -- school's own location, for the distance map
    lng DECIMAL(10,7) DEFAULT NULL,
    gender_type VARCHAR(10) DEFAULT NULL,        -- 'boys' | 'girls' | 'mixed'
    has_primary_section BOOLEAN NOT NULL DEFAULT TRUE,
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME
);

CREATE TABLE IF NOT EXISTS institution_medium (
    institution_id INT NOT NULL,
    medium CHAR(1) NOT NULL, -- 'S'-sinhala 'T'-tamil 'E'-english
    PRIMARY KEY (institution_id, medium),
    FOREIGN KEY (institution_id) REFERENCES institution(institution_id)
);

CREATE TABLE IF NOT EXISTS mis_consumer (
    mis_id INT AUTO_INCREMENT PRIMARY KEY,
    institution_id INT NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    key_prefix VARCHAR(12) NOT NULL,
    key_hash VARCHAR(64) NOT NULL,
    last_used_at DATETIME,
    FOREIGN KEY (institution_id) REFERENCES institution(institution_id),
    is_deleted BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME
);

CREATE TABLE IF NOT EXISTS webhook_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    institution_id INT NOT NULL UNIQUE,
    webhook_url VARCHAR(255) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    is_deleted BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    FOREIGN KEY (institution_id) REFERENCES institution(institution_id)
);

CREATE TABLE IF NOT EXISTS webhook_delivery_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    webhook_config_id INT NOT NULL,
    attempted_at DATETIME NOT NULL,
    success BOOLEAN NOT NULL,
    response_code INT,
    response_message TEXT,
    FOREIGN KEY (webhook_config_id) REFERENCES webhook_config(id)
);

CREATE TABLE IF NOT EXISTS role_type (
    role_id  INT PRIMARY KEY,
    label    VARCHAR(20) NOT NULL
);

INSERT INTO role_type (role_id, label) VALUES
(1, 'admin'),
(2, 'board_member');

CREATE TABLE IF NOT EXISTS official_user (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nic VARCHAR(15) UNIQUE NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(10),
    role_id INT NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    password_hash VARCHAR(255) NOT NULL,
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    FOREIGN KEY (role_id) REFERENCES role_type(role_id),
    UNIQUE (id, role_id)
);

CREATE TABLE IF NOT EXISTS platform_admin (
    id INT PRIMARY KEY,
    role_id INT NOT NULL CHECK (role_id = 1),
    FOREIGN KEY (id, role_id) REFERENCES official_user(id, role_id)
);

CREATE TABLE IF NOT EXISTS institution_admin (
    id INT PRIMARY KEY,
    role_id INT NOT NULL CHECK (role_id = 1),
    institution_id  INT NOT NULL,
    FOREIGN KEY (id, role_id) REFERENCES official_user(id, role_id),
    FOREIGN KEY (institution_id) REFERENCES institution(institution_id)
);

CREATE TABLE IF NOT EXISTS board_member (
    id INT PRIMARY KEY,
    role_id INT NOT NULL CHECK (role_id = 2),
    institution_id INT NOT NULL,
    FOREIGN KEY (id, role_id) REFERENCES official_user(id, role_id),
    FOREIGN KEY (institution_id) REFERENCES institution(institution_id)
);

CREATE TABLE IF NOT EXISTS application_template (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(50) NOT null,
    description TEXT,
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME
);

CREATE TABLE IF NOT EXISTS admission_round (
	admission_round_id INT AUTO_increment PRIMARY KEY,
    -- admission_round_code CHAR(7),   -- year_num, 2026_01
    max_school_preferences INT,
    cutoff_dob_upper DATE,
    cutoff_dob_lower DATE,
    applications_open_date DATE,
    applications_close_date DATE,
    is_admission_round_complete BOOLEAN NOT NULL DEFAULT FALSE,
    application_template_id INT,
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    FOREIGN KEY (application_template_id) REFERENCES application_template(id)
);

CREATE TABLE IF NOT EXISTS application (
    application_id INT AUTO_INCREMENT PRIMARY KEY,
    child_id INT NOT NULL,
    admission_round_id INT NOT NULL,
    enrolled_institution_id INT DEFAULT NULL,
    is_marked_fraud BOOLEAN NOT NULL DEFAULT FALSE,
    marked_fraud_by INT DEFAULT NULL,
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    submitted_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    FOREIGN KEY (child_id) REFERENCES child(id),
    FOREIGN KEY (admission_round_id) REFERENCES admission_round(admission_round_id),
    FOREIGN KEY (enrolled_institution_id) REFERENCES institution(institution_id),
    FOREIGN KEY (marked_fraud_by) REFERENCES board_member(id)
);

CREATE TABLE IF NOT EXISTS institution_admission_round (
    institution_admission_round_id INT AUTO_INCREMENT PRIMARY KEY,
    institution_id INT NOT NULL,
    admission_round_id INT NOT NULL,
    status VARCHAR(30),
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    FOREIGN KEY (institution_id) REFERENCES institution(institution_id),
    FOREIGN KEY (admission_round_id) REFERENCES admission_round(admission_round_id)
);

CREATE TABLE IF NOT EXISTS institution_religious_quota (
    institution_admission_round_id INT NOT NULL,
    religion CHAR(1) NOT NULL, -- B-buddhist C-christian M-muslim H-hindu O-other
    percentage DECIMAL(5,2),
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    PRIMARY KEY (institution_admission_round_id, religion),
    FOREIGN KEY (religion) REFERENCES religion(code),
    FOREIGN KEY (institution_admission_round_id) REFERENCES institution_admission_round(institution_admission_round_id)
);

CREATE TABLE IF NOT EXISTS review_board (
    board_id INT AUTO_INCREMENT PRIMARY KEY,
    institution_admission_round_id INT NOT NULL,
    board_number INT,
    name VARCHAR(30),
    president_id INT,
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    FOREIGN KEY (institution_admission_round_id) REFERENCES institution_admission_round(institution_admission_round_id),
    FOREIGN KEY (president_id) REFERENCES board_member(id)
);

CREATE TABLE IF NOT EXISTS review_board_members (
    board_id INT NOT NULL,
    board_member_id INT NOT NULL,
    joined_at DATETIME,
    removed_at DATETIME NULL,
    PRIMARY KEY (board_id, board_member_id),
    FOREIGN KEY (board_id) REFERENCES review_board(board_id),
    FOREIGN KEY (board_member_id) REFERENCES board_member(id)
);

CREATE TABLE IF NOT EXISTS evaluation_level (
    evaluation_level_id INT AUTO_INCREMENT PRIMARY KEY,
    admission_round_id INT NOT NULL,
    level_order INT NOT NULL,
    name VARCHAR(50),
    interview_allocation_mode CHAR(1), -- M-manual A-automated
    description TEXT,
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    UNIQUE KEY uq_evaluation_level_order (admission_round_id, level_order),
    FOREIGN KEY (admission_round_id) REFERENCES admission_round(admission_round_id)
);

-- Session lifecycle is derived from the timestamps, never stored as a status flag:
--   scheduled = opened_at IS NULL
--   live      = opened_at IS NOT NULL AND ended_at IS NULL
--   completed = ended_at IS NOT NULL
-- Ending a session is NOT sign-off. signed_off_at is set later by the president's bulk sign-off.
CREATE TABLE IF NOT EXISTS session (
    session_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    scheduled_for DATETIME NOT NULL,
    scheduled_by INT NOT NULL,
    opened_at DATETIME NULL,      -- set when the president starts the session
    ended_at DATETIME NULL,       -- set when the president ends the session
    signed_off_at DATETIME NULL,
    opened_by INT NULL,
    signed_off_by INT NULL,
    board_id INT NOT NULL,
    evaluation_level_id INT NOT NULL,
    is_deleted BOOLEAN NOT NULL DEFAULT FALSE,
    deleted_at DATETIME NULL,
    deleted_by INT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (scheduled_by) REFERENCES board_member(id),
    FOREIGN KEY (opened_by) REFERENCES board_member(id),
    FOREIGN KEY (signed_off_by) REFERENCES board_member(id),
    FOREIGN KEY (board_id) REFERENCES review_board(board_id),
    FOREIGN KEY (evaluation_level_id) REFERENCES evaluation_level(evaluation_level_id),

    INDEX idx_session_board_deleted
        (board_id, is_deleted)
);

CREATE TABLE IF NOT EXISTS session_writers (
    session_id INT NOT NULL,
    board_member_id INT NOT NULL,
    PRIMARY KEY (session_id, board_member_id),
    FOREIGN KEY (session_id) REFERENCES session(session_id),
    FOREIGN KEY (board_member_id) REFERENCES board_member(id)
);

CREATE TABLE IF NOT EXISTS review_board_assignment (
    board_id INT NOT NULL,
    evaluation_level_id INT NOT NULL,
    completed_by INT NULL,
    completed_at DATETIME NULL,
    PRIMARY KEY (board_id, evaluation_level_id),
    FOREIGN KEY (board_id) REFERENCES review_board(board_id),
    FOREIGN KEY (evaluation_level_id) REFERENCES evaluation_level(evaluation_level_id),
    FOREIGN KEY (completed_by) REFERENCES board_member(id)
);

CREATE TABLE IF NOT EXISTS application_board_allocation (
	id INT auto_increment primary key,
    evaluation_level_id INT NOT NULL,
    application_id INT NOT NULL,
    created_by INT NULL,
    board_id INT NOT NULL,
    allocated_at DATETIME,
    FOREIGN KEY (board_id, evaluation_level_id) 
    	REFERENCES review_board_assignment(board_id, evaluation_level_id),
    FOREIGN KEY (application_id) REFERENCES application(application_id),
    FOREIGN KEY (created_by) REFERENCES board_member(id)
);

CREATE TABLE IF NOT EXISTS comments (
	id INT AUTO_INCREMENT PRIMARY key,
    board_id INT NOT NULL,
    application_id INT NOT NULL,
    created_by INT NULL,
    comment TEXT,
    visibility VARCHAR(7), -- visible / hidden
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    FOREIGN KEY (board_id) REFERENCES review_board(board_id),
    FOREIGN KEY (application_id) REFERENCES application(application_id),
    FOREIGN KEY (created_by) REFERENCES board_member(id)
);

CREATE TABLE IF NOT EXISTS form (
    form_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    is_required BOOLEAN NOT NULL DEFAULT FALSE,
    application_template_id INT NOT NULL,
    is_common BOOLEAN NOT NULL DEFAULT FALSE,
    is_deleted BOOLEAN not null default false, -- cannot be deleted/updated once the application template is published
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    FOREIGN KEY (application_template_id) REFERENCES application_template(id)
);

CREATE TABLE IF NOT EXISTS category (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    percentage DECIMAL(5,2),   -- seat-quota weight for this category
    max_total_score DECIMAL(6,2) NOT NULL DEFAULT 100,
    form_id INT NOT NULL,
    is_deleted BOOLEAN not null default false, -- cannot be deleted once the application template is published
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    FOREIGN KEY (form_id) REFERENCES form(form_id)
);

CREATE TABLE IF NOT EXISTS field (
    field_id INT AUTO_INCREMENT PRIMARY KEY,
    field_type VARCHAR(20) NOT NULL,       -- 'data' or 'document'
    label VARCHAR(150) NOT NULL,
    description TEXT,
    value_prompt VARCHAR(255) NULL,        -- shown to boards only; empty = ordinary field, text = boards see a value input with this prompt
    field_order INT,
    max_score DECIMAL(5,2),
    scoring_criteria TEXT,     -- description shown to the platform admin
    scoring_type VARCHAR(30),  -- 'fixed_on_verification' | 'bucketed' | 'lookup_table' | 'manual_entry' | 'proximity_deduction'
    scoring_config JSON,       -- strategy parameters
    is_deleted BOOLEAN not null default false, -- cannot be deleted once the application template is published
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    UNIQUE (field_id, field_type)
);

CREATE TABLE IF NOT EXISTS data_field (
    field_id INT PRIMARY KEY,
    field_type VARCHAR(20) NOT NULL CHECK (field_type = 'data'),
    data_type VARCHAR(20) NOT NULL,
    data_constraints TEXT,
    FOREIGN KEY (field_id, field_type) REFERENCES field(field_id, field_type)
);

CREATE TABLE IF NOT EXISTS document_field (
    field_id INT PRIMARY KEY,
    field_type VARCHAR(20) NOT NULL CHECK (field_type = 'document'),
    document_type TEXT,
    FOREIGN KEY (field_id, field_type) REFERENCES field(field_id, field_type)
);

CREATE TABLE IF NOT EXISTS options (
    option_id INT AUTO_INCREMENT PRIMARY KEY,
    field_id INT NOT NULL,
    field_type VARCHAR(20) NOT NULL CHECK (field_type = 'data'),
    display_order INT,
    text VARCHAR(255),
    FOREIGN KEY (field_id, field_type) REFERENCES field(field_id, field_type)
);

CREATE TABLE IF NOT EXISTS form_field (
    form_id INT NOT NULL,
    field_id INT NOT NULL,
    PRIMARY KEY (form_id, field_id),
    FOREIGN KEY (form_id) REFERENCES form(form_id),
    FOREIGN KEY (field_id) REFERENCES field(field_id)
);

-- Per-institution, per-round, per-field distance entry mode for the distance
-- visualizer. Keyed to institution_admission_round (not admission_round or
-- application_template) because this is each institution admin's own call,
-- and a template can in principle be reused across rounds.
--   'assist'        -- map is an optional aid; the writer still types the
--                       final value in (or can ignore the map entirely).
--   'authoritative' -- the value field is read-only; it can only be set by
--                       confirming a pin on the map.
CREATE TABLE IF NOT EXISTS round_field_settings (
    institution_admission_round_id INT NOT NULL,
    field_id INT NOT NULL,
    distance_mode VARCHAR(20) NOT NULL DEFAULT 'assist',
    updated_at DATETIME,
    PRIMARY KEY (institution_admission_round_id, field_id),
    FOREIGN KEY (institution_admission_round_id)
        REFERENCES institution_admission_round(institution_admission_round_id),
    FOREIGN KEY (field_id) REFERENCES field(field_id)
);

CREATE TABLE IF NOT EXISTS application_competing_school (
    application_id INT NOT NULL,
    field_id INT NOT NULL,
    institution_id INT NOT NULL,
    distance_km DECIMAL(6,2) NOT NULL,
    is_excluded BOOLEAN NOT NULL DEFAULT FALSE,
    excluded_reason VARCHAR(255) NULL,
    excluded_by INT NULL,
    updated_at DATETIME,
    PRIMARY KEY (application_id, field_id, institution_id),
    FOREIGN KEY (application_id) REFERENCES application(application_id),
    FOREIGN KEY (field_id) REFERENCES field(field_id),
    FOREIGN KEY (institution_id) REFERENCES institution(institution_id),
    FOREIGN KEY (excluded_by) REFERENCES board_member(id)
);

CREATE TABLE IF NOT EXISTS application_category (		-- previously called 'selects'
    application_id INT NOT NULL,
    category_id INT NOT NULL,
    score DECIMAL(6,2),
    PRIMARY KEY (application_id, category_id),
    FOREIGN KEY (application_id) REFERENCES application(application_id),
    FOREIGN KEY (category_id) REFERENCES category(id)
);

CREATE TABLE IF NOT EXISTS response (
    application_id INT NOT NULL,
    field_id INT NOT NULL,
    final_verification VARCHAR(30),
    PRIMARY KEY (application_id, field_id),
    FOREIGN KEY (application_id) REFERENCES application(application_id),
    FOREIGN KEY (field_id) REFERENCES field(field_id)
);
CREATE TABLE IF NOT EXISTS data_response (
    application_id INT NOT NULL,
    field_id INT NOT NULL,
    value VARCHAR(500),
    PRIMARY KEY (application_id, field_id),
    FOREIGN KEY (application_id, field_id) REFERENCES response(application_id, field_id)
);

CREATE TABLE IF NOT EXISTS document_response (
    application_id INT NOT NULL,
    field_id INT NOT NULL,
    file_path VARCHAR(255),
    mime_type VARCHAR(100),
    uploaded_at DATETIME,
    PRIMARY KEY (application_id, field_id),
    FOREIGN KEY (application_id, field_id) REFERENCES response(application_id, field_id)
);

CREATE TABLE IF NOT EXISTS review_history (
    history_id     INT AUTO_INCREMENT PRIMARY KEY,
    session_id     INT NOT NULL,
    application_id INT NOT NULL,
    field_id       INT NULL,            -- NULL for application-wide actions
    action         VARCHAR(20) NOT NULL,
    reason         TEXT NULL,
    entered_value  DECIMAL(8,2) NULL,   -- e.g. distance in km
    source         VARCHAR(10) NULL,    -- how a value_entered row was produced: 'manual' or 'map'
    actor_id       INT NOT NULL,
    created_at     DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),

    FOREIGN KEY (session_id) REFERENCES session(session_id),
    FOREIGN KEY (application_id) REFERENCES application(application_id),
    FOREIGN KEY (application_id, field_id) REFERENCES response(application_id, field_id),
    FOREIGN KEY (actor_id) REFERENCES board_member(id),

    CHECK (action IN ('flagged', 'flag_removed', 'dismissed',
                      'value_entered', 'review_completed', 'comment_changed')),
    CHECK ((field_id IS NULL) = (action IN ('review_completed', 'comment_changed'))),
    CHECK (action NOT IN ('flagged', 'dismissed')
           OR (reason IS NOT NULL AND TRIM(reason) <> '')),
    CHECK (action <> 'value_entered'
           OR (entered_value IS NOT NULL AND entered_value >= 0)),

    INDEX idx_history_lookup (application_id, field_id, history_id)
);

CREATE TABLE IF NOT EXISTS session_application_signoff (
    signoff_id      INT AUTO_INCREMENT PRIMARY KEY,
    session_id      INT NOT NULL,
    application_id  INT NOT NULL,
    last_history_id INT NOT NULL,
    signed_off_at   DATETIME NOT NULL,
    signed_off_by   INT NOT NULL,
    FOREIGN KEY (session_id) REFERENCES session(session_id),
    FOREIGN KEY (application_id) REFERENCES application(application_id),
    FOREIGN KEY (last_history_id) REFERENCES review_history(history_id),
    FOREIGN KEY (signed_off_by) REFERENCES board_member(id)
);

CREATE TABLE IF NOT EXISTS institution_preference (
    application_id INT NOT NULL,
    institution_id INT NOT NULL,
    preference_number INT,
    score DECIMAL(6,2),
    status VARCHAR(30),
    PRIMARY KEY (application_id, institution_id),
    FOREIGN KEY (application_id) REFERENCES application(application_id),
    FOREIGN KEY (institution_id) REFERENCES institution(institution_id)
);

CREATE TABLE IF NOT EXISTS enrollment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    institution_admission_round_id INT NOT NULL,
    enrollment_timestamp DATETIME,
    UNIQUE KEY uq_enrollment_application_round (application_id, institution_admission_round_id),
    FOREIGN KEY (application_id) REFERENCES application(application_id),
    FOREIGN KEY (institution_admission_round_id) REFERENCES institution_admission_round(institution_admission_round_id)
);

-- Records each read the MIS consumer's API key makes against /enrolments,
-- for the institution admin to audit what an external system has pulled.
-- Distinct from webhook_delivery_log, which records the opposite direction
-- (SAMS pushing events out to the MIS's webhook).
CREATE TABLE IF NOT EXISTS mis_consumer_access_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    mis_id INT NOT NULL,
    endpoint VARCHAR(255) NOT NULL,
    requested_at DATETIME NOT NULL,
    response_status INT NOT NULL,
    FOREIGN KEY (mis_id) REFERENCES mis_consumer(mis_id)
);

CREATE TABLE IF NOT EXISTS list (
    list_id INT AUTO_INCREMENT PRIMARY KEY,
    list_name VARCHAR(150),
    institution_admission_round_id  INT NOT NULL,
    is_deleted BOOLEAN not null default false,
    created_at DATETIME,
    updated_at DATETIME,
    deleted_at DATETIME,
    FOREIGN KEY (institution_admission_round_id) REFERENCES institution_admission_round(institution_admission_round_id)
);

CREATE TABLE IF NOT EXISTS enlisted_applications (
    list_id INT NOT NULL,
    application_id INT NOT NULL,
    list_rank INT,
    category_id INT NOT NULL,
    PRIMARY KEY (list_id, application_id, category_id),
    FOREIGN KEY (list_id) REFERENCES list(list_id),
    FOREIGN KEY (application_id) REFERENCES application(application_id),
    FOREIGN KEY (category_id) REFERENCES category(id)
);

CREATE TABLE IF NOT EXISTS appeal (
    appeal_id INT AUTO_INCREMENT PRIMARY KEY,
    applicant_id int NOT NULL,
    list_id INT NOT NULL,
    type VARCHAR(30),
    status VARCHAR(30),
    body TEXT,
    FOREIGN KEY (applicant_id) REFERENCES applicant(id),
    FOREIGN KEY (list_id) REFERENCES list(list_id)
);

CREATE TABLE IF NOT EXISTS notification_log (
	id INT AUTO_increment primary key,
    institution_admission_round_id INT NOT NULL,
    application_id INT NOT NULL,
    timestamp DATETIME NOT NULL,
    event_trigger VARCHAR(50),
    message TEXT,
    FOREIGN KEY (institution_admission_round_id) REFERENCES institution_admission_round(institution_admission_round_id),
    FOREIGN KEY (application_id) REFERENCES application(application_id)
);

CREATE TABLE IF NOT EXISTS announcement (
    announcement_id INT AUTO_INCREMENT PRIMARY KEY,
    author_id INT NOT NULL,
    institution_id INT NULL,
    board_id INT NULL,
    audience ENUM(
        'institution_admins',
        'board_presidents',
        'board_members',
        'board_presidents_and_members',
        'applicants'
    ) NOT NULL,
    title VARCHAR(150) NOT NULL,
    body VARCHAR(600) NOT NULL,
    is_deleted BOOLEAN NOT NULL DEFAULT FALSE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,

    FOREIGN KEY (author_id) REFERENCES official_user(id),
    FOREIGN KEY (institution_id) REFERENCES institution(institution_id),
    FOREIGN KEY (board_id) REFERENCES review_board(board_id),

    CONSTRAINT chk_announcement_scope CHECK (
        (
            institution_id IS NULL
            AND board_id IS NULL
            AND audience = 'institution_admins'
        )
        OR (
            institution_id IS NOT NULL
            AND board_id IS NULL
            AND audience IN (
                'board_presidents',
                'board_members',
                'board_presidents_and_members',
                'applicants'
            )
        )
        OR (
            institution_id IS NULL
            AND board_id IS NOT NULL
            AND audience = 'board_members'
        )
    )
);

CREATE TABLE IF NOT EXISTS announcement_read (
    announcement_id INT NOT NULL,
    official_user_id INT NOT NULL,
    read_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (announcement_id, official_user_id),
    FOREIGN KEY (announcement_id) REFERENCES announcement(announcement_id),
    FOREIGN KEY (official_user_id) REFERENCES official_user(id)
);

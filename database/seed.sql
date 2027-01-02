USE sams;

-- ============================================================
-- NOTE: assumes schema.sql has already been run (which also
-- seeds `religion` and `role_type` lookup tables). This file
-- only inserts everything else, in FK-safe order.
-- ============================================================

-- ---------- applicant ----------
INSERT INTO applicant (id, nic, full_name, phone, address, email, is_active, password_hash, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, '199012345678', 'Kasun Perera',        '0771234567', 'No. 12, Galle Road, Colombo 03',      'kasun.perera@example.com',   TRUE, '$2b$12$abcdefghijklmnopqrstuv0001', FALSE, '2025-08-01 09:00:00', '2025-08-01 09:00:00', NULL),
(2, '198755512345','Nimali Silva',         '0712345678', 'No. 45, Kandy Road, Kadawatha',       'nimali.silva@example.com',   TRUE, '$2b$12$abcdefghijklmnopqrstuv0002', FALSE, '2025-08-01 09:05:00', '2025-08-01 09:05:00', NULL),
(3, '850234567V',  'Ruwan Fernando',       '0754567890', 'No. 7, Lake Road, Negombo',            'ruwan.fernando@example.com', TRUE, '$2b$12$abcdefghijklmnopqrstuv0003', FALSE, '2025-08-01 09:10:00', '2025-08-01 09:10:00', NULL),
(4, '199267891234','Chamari Jayasuriya',   '0765678901', 'No. 88, Temple Road, Nugegoda',        'chamari.j@example.com',      TRUE, '$2b$12$abcdefghijklmnopqrstuv0004', FALSE, '2025-08-01 09:15:00', '2025-08-01 09:15:00', NULL),
(5, '197834521V',  'Anura Bandara',        '0723456789', 'No. 3, Station Road, Gampaha',         'anura.bandara@example.com',  TRUE, '$2b$12$abcdefghijklmnopqrstuv0005', FALSE, '2025-08-01 09:20:00', '2025-08-01 09:20:00', NULL);

-- ---------- child ----------
INSERT INTO child (id, first_name, last_name, gender, religion, birth_certificate_no, dob, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 'Sithum',   'Perera',       'M', 'B', '123456', '2019-05-12', FALSE, '2025-08-01 09:01:00', '2025-08-01 09:01:00', NULL),
(2, 'Dilini',   'Silva',        'F', 'C', '234567', '2019-08-20', FALSE, '2025-08-01 09:06:00', '2025-08-01 09:06:00', NULL),
(3, 'Kavindu',  'Fernando',     'M', 'M', '345678', '2019-01-15', FALSE, '2025-08-01 09:11:00', '2025-08-01 09:11:00', NULL),
(4, 'Senuli',   'Jayasuriya',   'F', 'H', '456789', '2019-11-02', FALSE, '2025-08-01 09:16:00', '2025-08-01 09:16:00', NULL),
(5, 'Tharindu', 'Bandara',      'M', 'O', '567890', '2019-03-25', FALSE, '2025-08-01 09:21:00', '2025-08-01 09:21:00', NULL);

-- ---------- applicant_child ----------
-- child 1 has two guardians (mother primary, father secondary)
INSERT INTO applicant_child (child_id, applicant_id, relationship, is_primary_guardian) VALUES
(1, 1, 'M', TRUE),
(1, 3, 'F', FALSE),
(2, 2, 'M', TRUE),
(3, 3, 'F', TRUE),
(4, 4, 'M', TRUE),
(5, 5, 'F', TRUE);

-- ---------- institution ----------
-- lat/lng are approximate campus coordinates (for the distance visualizer's
-- map), not surveyed -- good enough for local dev/testing.
INSERT INTO institution (institution_id, name, email, address, phone, applications_editable_period, total_seats, armed_forces_seats, lat, lng, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 'Royal College',      'admissions@royal.edu.lk',   'Rajakeeya Mawatha, Colombo 07', '0112695411', 30, 200, 10, 6.9101000, 79.8620000, FALSE, '2025-07-01 08:00:00', '2025-07-01 08:00:00', NULL),
(2, 'Visakha Vidyalaya',  'admissions@visakha.edu.lk', 'Vajira Road, Colombo 05',        '0112584562', 30, 180, 8,  6.8863000, 79.8642000, FALSE, '2025-07-01 08:05:00', '2025-07-01 08:05:00', NULL),
(3, 'Ananda College',     'admissions@ananda.edu.lk',  'Maradana Road, Colombo 10',      '2695786',   30, 220, 12, 6.9284000, 79.8655000, FALSE, '2025-07-01 08:10:00', '2025-07-01 08:10:00', NULL);

-- ---------- mis_consumer ----------
INSERT INTO mis_consumer (mis_id, institution_id, is_active, key_prefix, key_hash, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 1, TRUE, 'mis_key_roy', 'b34e6441251ae0a9e0daf7f1e31812d61ead5d16c4b9515c2229537d25c87875', FALSE, NOW(), NOW(), NULL),
(2, 2, TRUE, 'mis_key_vis', 'e01ed7856474c1eef64e34ae0b32d36406289375f5923caf95be60c6acc9f2aa', FALSE, NOW(), NOW(), NULL);

-- ---------- webhook_config ----------
INSERT INTO webhook_config (id, institution_id, webhook_url, is_active, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 1, 'https://mis.royal.edu.lk/webhooks/sams',   TRUE, FALSE, NOW(), NOW(), NULL),
(2, 2, 'https://mis.visakha.edu.lk/webhooks/sams', TRUE, FALSE, NOW(), NOW(), NULL);

-- ---------- webhook_delivery_log ----------
INSERT INTO webhook_delivery_log (id, webhook_config_id, attempted_at, success, response_code, response_message) VALUES
(1, 1, '2025-09-05 10:31:00', TRUE,  200, 'Delivered: application_submitted'),
(2, 1, '2025-09-06 11:21:00', TRUE,  200, 'Delivered: application_submitted'),
(3, 1, '2025-09-07 12:16:00', FALSE, 500, 'MIS endpoint returned server error');

-- ---------- official_user ----------
INSERT INTO official_user (id, nic, name, email, phone, role_id, is_active, password_hash, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, '197511122334', 'Priya Rajapaksa',       'priya.r@sams.gov.lk',   '0771112223', 1, TRUE, '$2y$12$MQrXnSVuoZnzvJIR9DifhuGU3zN5rxZuf8u9SAMHtRm0dqAfxX1c6', FALSE, '2025-06-01 08:00:00', '2025-06-01 08:00:00', NULL),
(2, '198022233445', 'Sunil Wickramasinghe',  'sunil.w@royal.edu.lk',  '0772223334', 1, TRUE, '$2y$12$4xZZY.7Bkbz4k8pgGElFp.khCMrxqVk5vDrb/WaF7FMbv/z7ITryu', FALSE, '2025-06-01 08:05:00', '2025-06-01 08:05:00', NULL),
(3, '198533344556', 'Malini Gunawardena',    'malini.g@royal.edu.lk', '0773334445', 2, TRUE, '$2y$12$.hAfJX2pwfMBC5LUED079ecu95/.WVETHtK4S4DkYO533DUwLy0cG', FALSE, '2025-06-01 08:10:00', '2025-06-01 08:10:00', NULL),
(4, '199044455667', 'Ajith Kumara',          'ajith.k@royal.edu.lk',  '0774445556', 2, TRUE, '$2y$12$z55kFz82kj..bZ9eh0dLzu6KwY7jkWcGI6LqINxmwqs0oCEOtpz82', FALSE, '2025-06-01 08:15:00', '2025-06-01 08:15:00', NULL),
(5, '197655566778', 'Nadeeka Rathnayake',    'nadeeka.r@visakha.edu.lk','0775556667', 2, TRUE, '$2y$12$u.akTyW3MRFSQAm/w4f7keaq5dDPqaGA.WjvH0XVb2tRk.ebkwbCi', FALSE, '2025-06-01 08:20:00', '2025-06-01 08:20:00', NULL);

-- official_user passwords:
-- 1 => 'PriyaPass123'
-- 2 => 'SunilPass123'
-- 3 => 'MaliniPass123'
-- 4 => 'AjithPass123'
-- 5 => 'NadeekaPass123'

-- ---------- platform_admin / institution_admin / board_member ----------
INSERT INTO platform_admin (id, role_id) VALUES
(1, 1);

INSERT INTO institution_admin (id, role_id, institution_id) VALUES
(2, 1, 1);

INSERT INTO board_member (id, role_id, institution_id) VALUES
(3, 2, 1),
(4, 2, 1),
(5, 2, 2);

-- ---------- application_template ----------
INSERT INTO application_template (id, title, description, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 'Grade 1 Admission 2026', 'Standard Grade 1 admission template for the 2026 intake.', FALSE, '2025-06-15 09:00:00', '2025-06-15 09:00:00', NULL),
(2, 'Grade 1 Admission 2027', 'Standard Grade 1 admission template for the 2027 intake.', FALSE, '2025-06-15 09:05:00', '2025-06-15 09:05:00', NULL);

-- ---------- admission_round ----------
INSERT INTO admission_round (admission_round_id, max_school_preferences, cutoff_dob_upper, cutoff_dob_lower, applications_open_date, applications_close_date, is_admission_round_complete, application_template_id, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 3, '2019-12-31', '2019-01-01', '2025-09-01', '2025-10-31', FALSE, 1, FALSE, '2025-06-20 09:00:00', '2025-06-20 09:00:00', NULL),
(2, 3, '2020-12-31', '2020-01-01', '2026-09-01', '2026-10-31', FALSE, 2, FALSE, '2025-06-20 09:05:00', '2025-06-20 09:05:00', NULL);

-- ---------- application ----------
INSERT INTO application (application_id, child_id, admission_round_id, enrolled_institution_id, is_marked_fraud, marked_fraud_by, is_deleted, created_at, submitted_at, updated_at, deleted_at) VALUES
(1, 1, 1, NULL, FALSE, NULL, FALSE, '2025-09-05 10:00:00', '2025-09-05 10:30:00', '2025-09-05 10:30:00', NULL),
(2, 2, 1, NULL, FALSE, NULL, FALSE, '2025-09-06 11:00:00', '2025-09-06 11:20:00', '2025-09-06 11:20:00', NULL),
(3, 3, 1, NULL, FALSE, NULL, FALSE, '2025-09-07 12:00:00', '2025-09-07 12:15:00', '2025-09-07 12:15:00', NULL),
(4, 4, 1, NULL, FALSE, NULL, FALSE, '2025-09-08 13:00:00', '2025-09-08 13:10:00', '2025-09-08 13:10:00', NULL),
(5, 5, 1, NULL, FALSE, NULL, FALSE, '2025-09-09 14:00:00', '2025-09-09 14:05:00', '2025-09-09 14:05:00', NULL);

-- ---------- institution_admission_round ----------
INSERT INTO institution_admission_round (institution_admission_round_id, institution_id, admission_round_id, status, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 1, 1, 'open', FALSE, '2025-08-25 08:00:00', '2025-08-25 08:00:00', NULL),
(2, 2, 1, 'open', FALSE, '2025-08-25 08:05:00', '2025-08-25 08:05:00', NULL),
(3, 3, 1, 'open', FALSE, '2025-08-25 08:10:00', '2025-08-25 08:10:00', NULL);

-- ---------- institution_religious_quota ----------
INSERT INTO institution_religious_quota (institution_admission_round_id, religion, percentage, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 'B', 60.00, FALSE, '2025-08-25 08:01:00', '2025-08-25 08:01:00', NULL),
(1, 'C', 15.00, FALSE, '2025-08-25 08:01:00', '2025-08-25 08:01:00', NULL),
(1, 'M', 10.00, FALSE, '2025-08-25 08:01:00', '2025-08-25 08:01:00', NULL),
(1, 'H', 10.00, FALSE, '2025-08-25 08:01:00', '2025-08-25 08:01:00', NULL),
(1, 'O', 5.00,  FALSE, '2025-08-25 08:01:00', '2025-08-25 08:01:00', NULL),
(2, 'B', 50.00, FALSE, '2025-08-25 08:06:00', '2025-08-25 08:06:00', NULL),
(2, 'C', 30.00, FALSE, '2025-08-25 08:06:00', '2025-08-25 08:06:00', NULL),
(2, 'M', 10.00, FALSE, '2025-08-25 08:06:00', '2025-08-25 08:06:00', NULL),
(2, 'H', 5.00,  FALSE, '2025-08-25 08:06:00', '2025-08-25 08:06:00', NULL),
(2, 'O', 5.00,  FALSE, '2025-08-25 08:06:00', '2025-08-25 08:06:00', NULL);

-- ---------- review_board ----------
INSERT INTO review_board (board_id, institution_admission_round_id, board_number, name, president_id, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 1, 1, 'Board A', 3, FALSE, '2025-08-26 09:00:00', '2025-08-26 09:00:00', NULL),
(2, 2, 1, 'Board B', 5, FALSE, '2025-08-26 09:05:00', '2025-08-26 09:05:00', NULL);

-- ---------- review_board_members ----------
INSERT INTO review_board_members (board_id, board_member_id, joined_at, removed_at) VALUES
(1, 3, '2025-08-26 09:00:00', NULL),
(1, 4, '2025-08-26 09:00:00', NULL),
(2, 5, '2025-08-26 09:05:00', NULL);

-- ---------- evaluation_level ----------
INSERT INTO evaluation_level (evaluation_level_id, admission_round_id, level_order, name, interview_allocation_mode, description, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 1, 1, 'Document Verification', NULL, 'Verification of submitted documents against declared data.', FALSE, '2025-08-27 09:00:00', '2025-08-27 09:00:00', NULL),
(2, 1, 2, 'Interview',             'M',  'In-person interview and scoring stage.',                        FALSE, '2025-08-27 09:05:00', '2025-08-27 09:05:00', NULL);

-- ---------- session ----------
-- Board A (president = member 3). Session 1 (level 1) is live; sessions 2 and 3 (level 2) are scheduled.
INSERT INTO session (session_id, title, scheduled_for, scheduled_by, opened_at, ended_at, signed_off_at, opened_by, signed_off_by, board_id, evaluation_level_id) VALUES
(1, 'Verification batch 1', '2025-10-01 09:00:00', 3, '2025-10-01 09:05:00', NULL, NULL, 3,    NULL, 1, 1),
(2, 'Interview batch 1',    '2025-10-05 09:00:00', 3, NULL,                  NULL, NULL, NULL, NULL, 1, 2),
(3, 'Interview batch 2',    '2025-10-12 09:00:00', 3, NULL,                  NULL, NULL, NULL, NULL, 1, 2);

-- ---------- session_writers ----------
INSERT INTO session_writers (session_id, board_member_id) VALUES
(1, 4),
(1, 3),
(2, 3),
(3, 4);

-- ---------- review_board_assignment ----------
INSERT INTO review_board_assignment (board_id, evaluation_level_id) VALUES
(1, 1),
(1, 2),
(2, 1);

-- ---------- application_board_allocation ----------
INSERT INTO application_board_allocation (id, evaluation_level_id, application_id, board_id, allocated_at) VALUES
(1, 1, 1, 1, '2025-10-01 09:10:00'),
(2, 1, 2, 1, '2025-10-01 09:10:00'),
(3, 1, 3, 1, '2025-10-01 09:10:00'),
(4, 1, 4, 1, '2025-10-01 09:10:00'),
(5, 1, 5, 1, '2025-10-01 09:10:00');

-- ---------- comments ----------
INSERT INTO comments (id, board_id, application_id, comment, visibility, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 1, 1, 'Documents verified, all clear.', 'visible', FALSE, '2025-10-01 09:20:00', '2025-10-01 09:20:00', NULL);

-- ---------- form ----------
INSERT INTO form (form_id, name, is_required, application_template_id, is_common, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 'Personal & Family Details', TRUE, 1, TRUE,  FALSE, '2025-06-16 09:00:00', '2025-06-16 09:00:00', NULL),
(2, 'Religious Affidavit',       TRUE, 1, FALSE, FALSE, '2025-06-16 09:05:00', '2025-06-16 09:05:00', NULL);

-- ---------- category ----------
INSERT INTO category (id, name, description, percentage, form_id, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 'General Category', 'Standard proximity/general merit quota.', 70.00, 1, FALSE, '2025-06-16 09:01:00', '2025-06-16 09:01:00', NULL),
(2, 'Religious Quota',   'Reserved seats under religious affiliation quota.', 30.00, 2, FALSE, '2025-06-16 09:06:00', '2025-06-16 09:06:00', NULL);

-- ---------- field ----------
INSERT INTO field (field_id, field_type, label, description, value_prompt, field_order, max_score, scoring_criteria, scoring_type, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 'data',     'Full Name of Child',              NULL, NULL, 1, NULL, NULL, NULL, FALSE, '2025-06-16 09:02:00', '2025-06-16 09:02:00', NULL),
(2, 'data',     'Religion',                        NULL, NULL, 2, NULL, NULL, NULL, FALSE, '2025-06-16 09:03:00', '2025-06-16 09:03:00', NULL),
(3, 'document', 'Birth Certificate',               NULL, NULL, 3, NULL, NULL, NULL, FALSE, '2025-06-16 09:04:00', '2025-06-16 09:04:00', NULL),
(4, 'document', 'Religious/Baptismal Certificate',  NULL, NULL, 1, NULL, NULL, NULL, FALSE, '2025-06-16 09:07:00', '2025-06-16 09:07:00', NULL),
(5, 'data',     'Date of Birth',                   NULL, NULL, 4, NULL, NULL, NULL, FALSE, '2025-06-16 09:08:00', '2025-06-16 09:08:00', NULL),
(6, 'data',     'Home Address',                    NULL, 'Straight-line distance from this address to the school (km)', 5, NULL, NULL, NULL, FALSE, '2025-06-16 09:09:00', '2025-06-16 09:09:00', NULL),
(7, 'document', 'Proof of Residence',              NULL, NULL, 6, NULL, NULL, NULL, FALSE, '2025-06-16 09:10:00', '2025-06-16 09:10:00', NULL);

-- ---------- data_field ----------
INSERT INTO data_field (field_id, field_type, data_type, data_constraints) VALUES
(1, 'data', 'text',   'max:150'),
(2, 'data', 'select', 'ref:religion'),
(5, 'data', 'date',   NULL),
(6, 'data', 'text',   'max:255');

-- ---------- document_field ----------
INSERT INTO document_field (field_id, field_type, document_type) VALUES
(3, 'document', 'pdf,jpg,png'),
(4, 'document', 'pdf,jpg,png'),
(7, 'document', 'pdf,jpg,png');

-- ---------- options ----------
INSERT INTO options (option_id, field_id, field_type, display_order, text) VALUES
(1, 2, 'data', 1, 'Buddhist'),
(2, 2, 'data', 2, 'Christian'),
(3, 2, 'data', 3, 'Muslim'),
(4, 2, 'data', 4, 'Hindu'),
(5, 2, 'data', 5, 'Other');

-- ---------- form_field ----------
INSERT INTO form_field (form_id, field_id) VALUES
(1, 1),
(1, 2),
(1, 3),
(2, 4),
(1, 5),
(1, 6),
(1, 7);

-- ---------- application_category ----------
INSERT INTO application_category (application_id, category_id, score) VALUES
(1, 1, 85.50),
(2, 1, 78.00),
(3, 2, 92.00);

-- ---------- response ----------
INSERT INTO response (application_id, field_id, final_verification) VALUES
(1, 1, 'pending'),
(1, 2, 'pending'),
(1, 3, 'pending'),
(1, 5, 'pending'),
(1, 6, 'pending'),
(1, 7, 'pending'),
(2, 1, 'pending'),
(2, 2, 'pending'),
(2, 3, 'pending'),
(2, 5, 'pending'),
(2, 6, 'pending'),
(2, 7, 'pending'),
(3, 1, 'pending'),
(3, 2, 'pending'),
(3, 3, 'pending'),
(3, 5, 'pending'),
(3, 6, 'pending'),
(3, 7, 'pending'),
(4, 1, 'pending'),
(4, 2, 'pending'),
(4, 3, 'pending'),
(4, 5, 'pending'),
(4, 6, 'pending'),
(4, 7, 'pending'),
(5, 1, 'pending'),
(5, 2, 'pending'),
(5, 3, 'pending'),
(5, 5, 'pending'),
(5, 6, 'pending'),
(5, 7, 'pending');

-- ---------- data_response ----------
INSERT INTO data_response (application_id, field_id, value) VALUES
(1, 1, 'Sithum Perera'),
(1, 2, 'Buddhist'),
(1, 5, '2019-05-12'),
(1, 6, 'No. 12, Galle Road, Colombo 03'),
(2, 1, 'Dilini Silva'),
(2, 2, 'Christian'),
(2, 5, '2019-08-20'),
(2, 6, 'No. 45, Kandy Road, Kadawatha'),
(3, 1, 'Kavindu Fernando'),
(3, 2, 'Muslim'),
(3, 5, '2019-01-15'),
(3, 6, 'No. 7, Lake Road, Negombo'),
(4, 1, 'Senuli Jayasuriya'),
(4, 2, 'Hindu'),
(4, 5, '2019-11-02'),
(4, 6, 'No. 88, Temple Road, Nugegoda'),
(5, 1, 'Tharindu Bandara'),
(5, 2, 'Other'),
(5, 5, '2019-03-25'),
(5, 6, 'No. 3, Station Road, Gampaha');

-- ---------- document_response ----------
INSERT INTO document_response (application_id, field_id, file_path, mime_type, uploaded_at) VALUES
(1, 3, 'uploads/applications/1/birth_certificate.pdf', 'application/pdf', '2025-09-05 10:20:00'),
(1, 7, 'uploads/applications/1/proof_of_residence.pdf', 'application/pdf', '2025-09-05 10:20:00'),
(2, 3, 'uploads/applications/2/birth_certificate.pdf', 'application/pdf', '2025-09-05 10:20:00'),
(2, 7, 'uploads/applications/2/proof_of_residence.pdf', 'application/pdf', '2025-09-05 10:20:00'),
(3, 3, 'uploads/applications/3/birth_certificate.pdf', 'application/pdf', '2025-09-05 10:20:00'),
(3, 7, 'uploads/applications/3/proof_of_residence.pdf', 'application/pdf', '2025-09-05 10:20:00'),
(4, 3, 'uploads/applications/4/birth_certificate.pdf', 'application/pdf', '2025-09-05 10:20:00'),
(4, 7, 'uploads/applications/4/proof_of_residence.pdf', 'application/pdf', '2025-09-05 10:20:00'),
(5, 3, 'uploads/applications/5/birth_certificate.pdf', 'application/pdf', '2025-09-05 10:20:00'),
(5, 7, 'uploads/applications/5/proof_of_residence.pdf', 'application/pdf', '2025-09-05 10:20:00');

-- review_history starts empty, so all five applications begin in Not reviewed.

-- ---------- institution_preference ----------
INSERT INTO institution_preference (application_id, institution_id, preference_number, score, status) VALUES
(1, 1, 1, NULL, 'pending'),
(1, 2, 2, NULL, 'pending'),
(2, 1, 1, NULL, 'pending'),
(3, 1, 1, NULL, 'pending'),
(4, 1, 1, NULL, 'pending'),
(5, 1, 1, NULL, 'pending');

-- ---------- enrollment ----------
INSERT INTO enrollment (application_id, institution_admission_round_id, enrollment_timestamp) VALUES
(1, 1, '2025-11-15 10:00:00');

-- ---------- list ----------
INSERT INTO list (list_id, list_name, institution_admission_round_id, is_deleted, created_at, updated_at, deleted_at) VALUES
(1, 'Merit List - Round 1', 1, FALSE, '2025-11-10 09:00:00', '2025-11-10 09:00:00', NULL);

-- ---------- enlisted_applications ----------
INSERT INTO enlisted_applications (list_id, application_id, list_rank, category_id) VALUES
(1, 1, 1, 1),
(1, 2, 2, 1);

-- ---------- appeal ----------
INSERT INTO appeal (appeal_id, applicant_id, list_id, type, status, body) VALUES
(1, 1, 1, 'ranking', 'pending', 'Requesting re-evaluation of interview score.');

-- ---------- notification_log ----------
INSERT INTO notification_log (id, institution_admission_round_id, application_id, timestamp, event_trigger, message) VALUES
(1, 1, 1, '2025-09-05 10:30:00', 'application_submitted', 'Your application has been submitted successfully.');
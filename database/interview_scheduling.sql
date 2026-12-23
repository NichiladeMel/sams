CREATE TABLE IF NOT EXISTS interview_slot (
    interview_slot_id INT NOT NULL AUTO_INCREMENT,
    board_id INT NOT NULL,
    scheduled_at DATETIME NOT NULL,
    applicant_limit INT NOT NULL,
    PRIMARY KEY (interview_slot_id),
    UNIQUE KEY uq_interview_slot_board_time (board_id, scheduled_at),
    CONSTRAINT fk_interview_slot_board
        FOREIGN KEY (board_id) REFERENCES review_board (board_id),
    CONSTRAINT chk_interview_slot_applicant_limit CHECK (applicant_limit > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS interview_shortlist (
    institution_admission_round_id INT NOT NULL,
    application_id INT NOT NULL,
    shortlisted_by INT NOT NULL,
    shortlisted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (institution_admission_round_id, application_id),
    FOREIGN KEY (institution_admission_round_id)
        REFERENCES institution_admission_round (institution_admission_round_id),
    FOREIGN KEY (application_id) REFERENCES application (application_id),
    FOREIGN KEY (shortlisted_by) REFERENCES board_member (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS interview_slot_assignment (
    institution_admission_round_id INT NOT NULL,
    application_id INT NOT NULL,
    interview_slot_id INT NOT NULL,
    assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (institution_admission_round_id, application_id),
    FOREIGN KEY (institution_admission_round_id, application_id)
        REFERENCES interview_shortlist (institution_admission_round_id, application_id),
    FOREIGN KEY (interview_slot_id)
        REFERENCES interview_slot (interview_slot_id) ON DELETE CASCADE
) ENGINE=InnoDB;

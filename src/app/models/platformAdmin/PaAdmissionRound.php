<?php
declare(strict_types=1);

class PaAdmissionRound
{
    public const DATES = [
        'eligibility_cutoff_date' => 'Eligibility cutoff',
        'applications_close_date' => 'Applications close',
        'interview_cutoff_date' => 'Interview cut-off',
        'provisional_list_date' => 'Provisional list displayed',
        'appeals_close_date' => 'Appeals and objections close',
        'appeal_review_open_date' => 'Appeals and objections review starts',
        'appeal_review_close_date' => 'Appeals and objections review ends',
        'final_list_date' => 'Final list published',
    ];

    public static function today(): string
    {
        return (new DateTimeImmutable('today', new DateTimeZone('Asia/Colombo')))->format('Y-m-d');
    }

    public static function summary(PDO $pdo): ?array
    {
        try {
            $round = self::current($pdo);
        } catch (PDOException $error) {
            error_log('SAMS admission round load failed: ' . $error->getMessage());
            return null;
        }

        if ($round === null) {
            return null;
        }

        // A database awaiting the schedule migration can still show its quotas.
        $scheduleReady = self::hasScheduleColumns($round);
        $today = self::today();
        $nextDate = null;
        $nextLabel = null;
        foreach (self::DATES as $field => $label) {
            $date = $round[$field] ?? null;
            if ($field !== 'appeal_review_open_date' && $date !== null && $date >= $today) {
                $nextDate = $date;
                $nextLabel = $label;
                break;
            }
        }

        return $round + [
            'today' => $today,
            'next_date' => $nextDate,
            'next_label' => $nextLabel,
            'schedule_ready' => $scheduleReady,
            'rules_locked' => !$scheduleReady || self::rulesLocked($round, $today),
            'can_roll_over' => $scheduleReady && self::finished($round, $today),
        ];
    }

    private static function current(PDO $pdo, bool $lock = false): ?array
    {
        $sql = 'SELECT * FROM admission_round
                WHERE is_deleted = 0 AND is_admission_round_complete = 0
                ORDER BY admission_year DESC, admission_round_id DESC LIMIT 1';
        return $pdo->query($sql . ($lock ? ' FOR UPDATE' : ''))->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private static function hasScheduleColumns(array $round): bool
    {
        return array_diff_key(self::DATES, $round) === [] && array_key_exists('dob_cutoff', $round);
    }

    public static function rulesLocked(array $round, string $today): bool
    {
        // Changes are allowed through the cutoff day in Sri Lanka.
        $deadline = $round['eligibility_cutoff_date'] ?? null;
        return $round['is_admission_round_complete'] || ($deadline !== null && $today > $deadline);
    }

    private static function finished(array $round, string $today): bool
    {
        return !$round['is_admission_round_complete']
            && $round['final_list_date'] !== null && $round['final_list_date'] < $today;
    }

    public static function saveDobCutoff(PDO $pdo, array $input): void
    {
        self::change($pdo, $input, function (array $round, string $today) use ($pdo, $input): array {
            if (self::rulesLocked($round, $today)) {
                throw new DomainException('The DOB cutoff and school limit are locked after the eligibility cutoff.', 409);
            }

            $date = $input['dob_cutoff'] ?? '';
            if (!is_string($date) || !self::validDate($date)) {
                throw new DomainException('Enter a valid date of birth cutoff.', 422);
            }

            $limit = filter_var($input['max_school_preferences'] ?? null, FILTER_VALIDATE_INT);
            if ($limit === false || $limit < 1 || $limit > 20) {
                throw new DomainException('Enter a whole number from 1 to 20 for max school preferences.', 422);
            }

            $stmt = $pdo->prepare('UPDATE admission_round
                SET dob_cutoff = ?, max_school_preferences = ?, updated_at = NOW()
                WHERE admission_round_id = ?');
            $stmt->execute([$date, $limit, $round['admission_round_id']]);
            return ['dob_cutoff' => $date, 'max_school_preferences' => $limit];
        }, 'DOB cutoff and school limit saved.');
    }

    public static function saveDates(PDO $pdo, array $input): void
    {
        self::change($pdo, $input, function (array $round, string $today) use ($pdo, $input): array {
            if (self::finished($round, $today)) {
                throw new DomainException('This admission round has ended. Start the next round from the dashboard.', 409);
            }

            $values = [];
            $previous = '';
            foreach (self::DATES as $field => $label) {
                $date = $input[$field] ?? '';
                if (!is_string($date) || !self::validDate($date)) {
                    throw new DomainException("Enter a valid date for $label.", 422);
                }
                if ($date !== $round[$field] && ($date < $today || ($round[$field] !== null && $round[$field] < $today))) {
                    throw new DomainException('Past dates cannot be added or changed.', 422);
                }
                if ($date < $previous) {
                    throw new DomainException('Enter the admission schedule in chronological order.', 422);
                }
                $values[$field] = $date;
                $previous = $date;
            }

            $stmt = $pdo->prepare('UPDATE admission_round SET
                eligibility_cutoff_date = :eligibility_cutoff_date,
                applications_close_date = :applications_close_date,
                interview_cutoff_date = :interview_cutoff_date,
                provisional_list_date = :provisional_list_date,
                appeals_close_date = :appeals_close_date,
                appeal_review_open_date = :appeal_review_open_date,
                appeal_review_close_date = :appeal_review_close_date,
                final_list_date = :final_list_date, updated_at = NOW()
                WHERE admission_round_id = :round');
            $stmt->execute($values + ['round' => $round['admission_round_id']]);
            return $values;
        }, 'Admission schedule saved.');
    }

    // Copy the template so subsequent quota edits leave prior rounds intact.
    private static function copyTemplate(PDO $pdo, array $round, int $nextYear): int
    {
        $template = $pdo->prepare('INSERT INTO application_template (title, description, created_at, updated_at)
            SELECT REPLACE(title, ?, ?), REPLACE(description, ?, ?), NOW(), NOW()
            FROM application_template WHERE id = ? AND is_deleted = 0');
        $year = $round['admission_year'];
        $template->execute([$year, $nextYear, $year, $nextYear, $round['application_template_id']]);
        if (!$template->rowCount()) {
            throw new DomainException('The current application template is unavailable.', 409);
        }
        $templateId = (int) $pdo->lastInsertId();
        $forms = $pdo->prepare('SELECT form_id FROM form
            WHERE application_template_id = ? AND is_deleted = 0 ORDER BY form_id FOR UPDATE');
        $forms->execute([$round['application_template_id']]);
        $copyForm = $pdo->prepare('INSERT INTO form
            (name, is_required, application_template_id, is_common, created_at, updated_at)
            SELECT name, is_required, ?, is_common, NOW(), NOW() FROM form WHERE form_id = ?');
        $copyFields = $pdo->prepare('INSERT INTO form_field (form_id, field_id)
            SELECT ?, field_id FROM form_field WHERE form_id = ?');
        $copyCategories = $pdo->prepare('INSERT INTO category
            (name, description, percentage, form_id, created_at, updated_at)
            SELECT name, description, percentage, ?, NOW(), NOW()
            FROM category WHERE form_id = ? AND is_deleted = 0 ORDER BY id');
        foreach ($forms->fetchAll(PDO::FETCH_COLUMN) as $formId) {
            $copyForm->execute([$templateId, $formId]);
            $newFormId = $pdo->lastInsertId();
            $copyFields->execute([$newFormId, $formId]);
            $copyCategories->execute([$newFormId, $formId]);
        }
        return $templateId;
    }

    public static function rollOver(PDO $pdo, array $input): void
    {
        self::change($pdo, $input, function (array $round, string $today) use ($pdo): array {
            if (!self::finished($round, $today)) {
                throw new DomainException('The final deadline must pass before you can start the next round.', 409);
            }

            $nextYear = (int) $round['admission_year'] + 1;
            $templateId = self::copyTemplate($pdo, $round, $nextYear);
            $stmt = $pdo->prepare('UPDATE admission_round SET is_admission_round_complete = 1,
                                   updated_at = NOW() WHERE admission_round_id = ?');
            $stmt->execute([$round['admission_round_id']]);

            // Keep the month and day for the next intake. Opening dates are managed separately.
            $stmt = $pdo->prepare('INSERT INTO admission_round (
                    admission_year, max_school_preferences, application_template_id, dob_cutoff,
                    eligibility_cutoff_date, applications_close_date, interview_cutoff_date,
                    provisional_list_date, appeals_close_date, appeal_review_open_date,
                    appeal_review_close_date, final_list_date, created_at, updated_at
                )
                SELECT ?, max_school_preferences, ?, DATE_ADD(dob_cutoff, INTERVAL 1 YEAR),
                    DATE_ADD(eligibility_cutoff_date, INTERVAL 1 YEAR),
                    DATE_ADD(applications_close_date, INTERVAL 1 YEAR),
                    DATE_ADD(interview_cutoff_date, INTERVAL 1 YEAR),
                    DATE_ADD(provisional_list_date, INTERVAL 1 YEAR),
                    DATE_ADD(appeals_close_date, INTERVAL 1 YEAR),
                    DATE_ADD(appeal_review_open_date, INTERVAL 1 YEAR),
                    DATE_ADD(appeal_review_close_date, INTERVAL 1 YEAR),
                    DATE_ADD(final_list_date, INTERVAL 1 YEAR), NOW(), NOW()
                FROM admission_round WHERE admission_round_id = ?');
            $stmt->execute([$nextYear, $templateId, $round['admission_round_id']]);
            return ['admission_round_id' => (int) $pdo->lastInsertId(), 'admission_year' => $nextYear];
        }, 'The next admission round has started.', false);
    }

    public static function change(PDO $pdo, array $input, callable $save, string $message, bool $needsApproval = true): void
    {
        if ($needsApproval && ($input['ministry_approved'] ?? '') !== 'yes') {
            Response::json(422, false, null, 'Confirm that you received approval from the Ministry of Education.');
            return;
        }

        try {
            // Serialize schedule edits, quota saves and rollover against the current round.
            $pdo->beginTransaction();
            $round = self::current($pdo, true);
            if ($round === null
                || ($input['admission_round_id'] ?? '') !== (string) $round['admission_round_id']) {
                throw new DomainException('The current round has changed or is unavailable. Reload the page and try again.', 409);
            }

            if (!self::hasScheduleColumns($round)) {
                throw new DomainException('The admission round database needs an update before changes can be saved.', 409);
            }

            $result = $save($round, self::today());
            $pdo->commit();
        } catch (DomainException | PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($error instanceof DomainException) {
                Response::json($error->getCode(), false, null, $error->getMessage());
            } else {
                error_log('SAMS admission round change failed: ' . $error->getMessage());
                Response::json(500, false, null, 'Could not save the change. Reload the page and try again.');
            }
            return;
        }

        Response::json(200, true, $result, $message);
    }

    private static function validDate(string $date): bool
    {
        if (!preg_match('/\A[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}\z/', $date)) {
            return false;
        }

        [$year, $month, $day] = explode('-', $date);
        return checkdate((int) $month, (int) $day, (int) $year);
    }
}

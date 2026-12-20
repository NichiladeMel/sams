<?php
declare(strict_types=1);

class PaAdmissionCycle
{
    public const DATES = [
        'eligibility_cutoff_date' => 'Eligibility cut-off',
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
            $cycle = self::current($pdo);
        } catch (PDOException $error) {
            error_log('SAMS admission cycle load failed: ' . $error->getMessage());
            return null;
        }

        if ($cycle === null) {
            return null;
        }

        $today = self::today();
        $nextDate = null;
        $nextLabel = null;
        foreach (self::DATES as $field => $label) {
            $date = $cycle[$field];
            if ($field !== 'appeal_review_open_date' && $date !== null && $date >= $today) {
                $nextDate = $date;
                $nextLabel = $label;
                break;
            }
        }

        return $cycle + [
            'today' => $today,
            'next_date' => $nextDate,
            'next_label' => $nextLabel,
            'quota_locked' => self::quotaLocked($cycle, $today),
            'can_roll_over' => self::finished($cycle, $today),
        ];
    }

    private static function current(PDO $pdo, bool $lock = false): ?array
    {
        $sql = 'SELECT * FROM admission_cycle ORDER BY admission_cycle DESC LIMIT 1';
        return $pdo->query($sql . ($lock ? ' FOR UPDATE' : ''))->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public static function quotaLocked(array $cycle, string $today): bool
    {
        return $cycle['ended_at'] !== null
            || ($cycle['eligibility_cutoff_date'] !== null && $cycle['eligibility_cutoff_date'] < $today);
    }

    private static function finished(array $cycle, string $today): bool
    {
        return $cycle['ended_at'] === null
            && $cycle['final_list_date'] !== null && $cycle['final_list_date'] < $today;
    }

    public static function saveDates(PDO $pdo, array $input): void
    {
        self::change($pdo, $input, function (array $cycle, string $today) use ($pdo, $input): array {
            if (self::finished($cycle, $today)) {
                throw new DomainException('This admission cycle has ended. Start the next cycle from the dashboard.', 409);
            }

            $values = [];
            $previous = '';
            foreach (self::DATES as $field => $label) {
                $date = $input[$field] ?? '';
                if (!is_string($date) || !self::validDate($date)) {
                    throw new DomainException("Enter a valid date for $label.", 422);
                }
                if ($date !== $cycle[$field] && ($date < $today || ($cycle[$field] !== null && $cycle[$field] < $today))) {
                    throw new DomainException('Past dates cannot be added or changed.', 422);
                }
                if ($date < $previous) {
                    throw new DomainException('Enter the admission schedule in chronological order.', 422);
                }
                $values[$field] = $date;
                $previous = $date;
            }

            $assignments = [];
            foreach (array_keys(self::DATES) as $field) {
                $assignments[] = "$field = :$field";
            }
            $stmt = $pdo->prepare(
                'UPDATE admission_cycle SET ' . implode(', ', $assignments) . ' WHERE admission_cycle = :cycle'
            );
            $stmt->execute($values + ['cycle' => $cycle['admission_cycle']]);
            return $values;
        }, 'Admission schedule saved.');
    }

    public static function rollOver(PDO $pdo, array $input): void
    {
        self::change($pdo, $input, function (array $cycle, string $today) use ($pdo): array {
            if (!self::finished($cycle, $today)) {
                throw new DomainException('The final deadline must pass before you can start the next cycle.', 409);
            }

            $nextCycle = (int) $cycle['admission_cycle'] + 1;
            $stmt = $pdo->prepare('UPDATE admission_cycle SET ended_at = CURRENT_TIMESTAMP WHERE admission_cycle = ?');
            $stmt->execute([$cycle['admission_cycle']]);
            $stmt = $pdo->prepare('INSERT INTO admission_cycle (admission_cycle) VALUES (?)');
            $stmt->execute([$nextCycle]);
            return ['admission_cycle' => $nextCycle];
        }, 'The next admission cycle has started.', false);
    }

    public static function change(PDO $pdo, array $input, callable $save, string $message, bool $needsApproval = true): void
    {
        if ($needsApproval && ($input['ministry_approved'] ?? '') !== 'yes') {
            Response::json(422, false, null, 'Confirm that you received approval from the Ministry of Education.');
            return;
        }

        try {
            // Serialize schedule edits, quota saves and rollover against the current cycle.
            $pdo->beginTransaction();
            $cycle = self::current($pdo, true);
            if ($cycle === null || $cycle['ended_at'] !== null
                || ($input['admission_cycle'] ?? '') !== (string) $cycle['admission_cycle']) {
                throw new DomainException('The current cycle has changed or is unavailable. Reload the page and try again.', 409);
            }

            $result = $save($cycle, self::today());
            $pdo->commit();
        } catch (DomainException | PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($error instanceof DomainException) {
                Response::json($error->getCode(), false, null, $error->getMessage());
            } else {
                error_log('SAMS admission cycle change failed: ' . $error->getMessage());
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


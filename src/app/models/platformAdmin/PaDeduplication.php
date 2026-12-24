<?php
declare(strict_types=1);

class PaDeduplication
{
    private array $offers = [];       // child ID => schools that selected this child
    private array $waiting = [];      // school ID => category ID => list rank => applicant
    private array $listErrors = [];   // school ID => reason to pause a seat transfer

    public static function summary(PDO $pdo, int $round): array
    {
        $rounds = $pdo->query('SELECT admission_round_id FROM admission_round
            WHERE is_deleted = 0 AND is_admission_round_complete = 0
            ORDER BY admission_round_id DESC')->fetchAll(PDO::FETCH_COLUMN);
        if (!$round) {
            $round = (int) ($rounds[0] ?? 0);
        }
        if ($round && !in_array($round, $rounds)) {
            throw new DomainException('This round is closed or unavailable. Reload the page.');
        }

        $state = new self();
        if ($round) {
            $state->load($pdo, $round, false);
        }
        $resolved = 0;
        $multiple = 0;
        $reviews = [];
        foreach ($state->offers as $offers) {
            if (count(array_unique(array_column($offers, 'institution_id'))) > 1) {
                $multiple++;
            }
            $reason = $state->reviewReason($offers);
            if ($reason !== null) {
                $reviews[] = [
                    'applications' => implode(', ', array_unique(array_column($offers, 'application_id'))),
                    'schools' => implode(', ', array_column($offers, 'name')),
                    'reason' => $reason,
                ];
            } elseif (count($offers) === 1 && $offers[0]['status'] !== 'selected') {
                $resolved++;
            }
        }

        return [
            'rounds' => $rounds, 'round' => $round,
            'checked' => count($state->offers), 'multiple' => $multiple, 'resolved' => $resolved,
            'reviews' => $reviews,
        ];
    }

    public static function run(PDO $pdo, int $round, int $adminId): void
    {
        $pdo->beginTransaction();
        try {
            // Only one administrator can process this round at a time.
            $check = $pdo->prepare('SELECT admission_round_id FROM admission_round
                WHERE admission_round_id = ? AND is_deleted = 0 AND is_admission_round_complete = 0 FOR UPDATE');
            $check->execute([$round]);
            if (!$check->fetchColumn()) {
                throw new DomainException('This round is closed or unavailable. Reload the page.');
            }

            $state = new self();
            $state->load($pdo, $round, true);
            $state->resolve($pdo, $round, $adminId);
            $pdo->commit();
        } catch (Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }

    private function load(PDO $pdo, int $round, bool $lock): void
    {
        // The school supplies 'selected' and 'waitlisted' preferences and the list ranks.
        // A regular 'pending' application or a list entry alone is not an offer.
        $suffix = $lock ? ' FOR UPDATE' : '';
        $query = $pdo->prepare("SELECT DISTINCT a.child_id, a.application_id, i.institution_id, i.name,
                   p.preference_number, LOWER(TRIM(p.status)) AS status,
                   a.is_marked_fraud, (a.enrolled_institution_id IS NOT NULL OR e.id IS NOT NULL) AS enrolled
            FROM application a
            JOIN child c ON c.id = a.child_id
            JOIN institution_preference p ON p.application_id = a.application_id
            JOIN institution i ON i.institution_id = p.institution_id
            LEFT JOIN enrollment e ON e.application_id = a.application_id
            WHERE a.admission_round_id = ? AND a.submitted_at IS NOT NULL
              AND a.is_deleted = 0 AND c.is_deleted = 0 AND i.is_deleted = 0
              AND LOWER(TRIM(p.status)) IN ('selected', 'offer', 'offered', 'waitlisted')
            ORDER BY a.application_id, p.preference_number" . $suffix);
        $query->execute([$round]);
        $rows = $query->fetchAll();

        // The selected and waiting lists can be separate. Match the school, round and category.
        $list = $pdo->prepare('SELECT r.institution_id, ea.application_id, ea.category_id, ea.list_rank
            FROM institution_admission_round r
            JOIN list l ON l.institution_admission_round_id = r.institution_admission_round_id
            JOIN enlisted_applications ea ON ea.list_id = l.list_id
            WHERE r.admission_round_id = ? AND r.is_deleted = 0 AND l.is_deleted = 0' . $suffix);
        $list->execute([$round]);
        $entries = [];
        foreach ($list as $entry) {
            $entries[$entry['application_id']][$entry['institution_id']][] = $entry;
        }

        foreach ($rows as $row) {
            $app = $row['application_id'];
            $school = $row['institution_id'];
            $matches = $entries[$app][$school] ?? [];
            $row['category'] = count($matches) === 1 ? $matches[0]['category_id'] : null;
            if ($row['status'] !== 'waitlisted') {
                $this->offers[$row['child_id']][] = $row;
                continue;
            }

            // Enrolled or flagged applicants cannot receive a waiting-list seat.
            if ($row['enrolled'] || $row['is_marked_fraud']) {
                continue;
            }
            $rank = (int) ($matches[0]['list_rank'] ?? 0);
            $category = $row['category'];
            if (!$category || $rank < 1 || isset($this->waiting[$school][$category][$rank])) {
                $this->listErrors[$school] = "Check the waiting list category and rank at {$row['name']}.";
                continue;
            }
            $this->waiting[$school][$category][$rank] = $row;
        }
    }

    private function reviewReason(array $offers): ?string
    {
        // Separate applications can have different rankings. Never change an enrollment
        // or a flagged application, or guess a missing preference or waiting-list position.
        if (count(array_unique(array_column($offers, 'application_id'))) > 1) {
            return 'This child has offers on separate applications in the same round.';
        }
        foreach ($offers as $offer) {
            if ($offer['enrolled']) {
                return 'This applicant already has an enrollment.';
            }
            if ($offer['is_marked_fraud']) {
                return 'This application has been flagged for investigation.';
            }
            if ((int) $offer['preference_number'] < 1) {
                return "Check the preference number for {$offer['name']}.";
            }
        }

        // Only a lower preference releases a seat. The best offer needs no waiting list.
        foreach (array_slice($offers, 1) as $lower) {
            $school = $lower['institution_id'];
            if (isset($this->listErrors[$school])) {
                return $this->listErrors[$school];
            }
            if (isset($this->waiting[$school]) && !$lower['category']) {
                return "Check the admission category for {$lower['name']}.";
            }
        }
        return null;
    }

    private function resolve(PDO $pdo, int $round, int $adminId): void
    {
        foreach ($this->waiting as $school => $categories) {
            foreach (array_keys($categories) as $category) {
                ksort($this->waiting[$school][$category]);
            }
        }

        $log = $pdo->prepare('INSERT INTO pa_removed_offers
            (round_id, application_id, removed_school_id, kept_school_id, next_application_id, admin_id, removed_at)
            VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())');
        $update = $pdo->prepare('UPDATE institution_preference SET status = ?
            WHERE application_id = ? AND institution_id = ?');

        // Recheck each promoted applicant. Their new offer may free a seat at another school.
        $children = array_keys($this->offers);
        for ($index = 0; $index < count($children); $index++) {
            $child = $children[$index];
            $offers = $this->offers[$child];
            usort($offers, fn($a, $b) => $a['preference_number'] <=> $b['preference_number']);
            if ($this->reviewReason($offers) !== null) {
                continue;
            }

            $best = $offers[0];
            foreach (array_slice($offers, 1) as $lower) {
                $school = $lower['institution_id'];
                $next = $this->nextApplicant($school, $lower['category']);
                // Log before removal. Keep the preference itself for the applicant's history.
                $log->execute([$round, $lower['application_id'], $school, $best['institution_id'],
                    $next['application_id'] ?? null, $adminId]);
                $update->execute(['removed', $lower['application_id'], $school]);

                if ($next) {
                    $next['status'] = self::selectForOffer($pdo, $next['application_id'], $school);
                    $this->offers[$next['child_id']][] = $next;
                    $children[] = $next['child_id'];
                }
            }

            // Confirm only after removing lower choices, even for a single selection.
            if ($best['status'] === 'selected') {
                $update->execute(['offered', $best['application_id'], $best['institution_id']]);
                $best['status'] = 'offered';
            }
            $this->offers[$child] = [$best];
        }
    }

    private function nextApplicant(int $school, ?int $category): ?array
    {
        if (empty($this->waiting[$school][$category])) {
            return null;
        }
        $rank = array_key_first($this->waiting[$school][$category]);
        $next = $this->waiting[$school][$category][$rank];
        unset($this->waiting[$school][$category][$rank]);
        return $next;
    }

    // The school selection process can use this same method when it first allocates a seat.
    public static function selectForOffer(PDO $pdo, int $application, int $school): string
    {
        // Active: hold every selection, even the only one, until deduplication.
        $status = 'selected';

        // Automatic mode (disabled): uncomment the next line to issue an offer immediately.
        // $status = 'offered';

        $stmt = $pdo->prepare('UPDATE institution_preference SET status = ?
            WHERE application_id = ? AND institution_id = ?');
        $stmt->execute([$status, $application, $school]);
        return $status;
    }
}

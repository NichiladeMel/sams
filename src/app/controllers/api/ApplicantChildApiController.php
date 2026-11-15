<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/../../models/ApplicantChild.php';

/** Applicant-only Child CRUD. Writes require a CSRF token bound to the auth cookie. */
final class ApplicantChildApiController
{
    public function children(array $params): void
    {
        header('Cache-Control: no-store');
        $applicantId = $this->applicantId();
        if ($applicantId === null) return;

        try {
            // A readable header allows same-origin JS to submit a CSRF token.
            header('X-CSRF-Token: ' . $this->csrfToken());
            Response::json(200, true, ApplicantChild::listForApplicant($applicantId), 'Children retrieved successfully.');
        } catch (PDOException $exception) {
            error_log('Applicant children list: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load children.');
        }
    }

    public function manageChild(array $params): void
    {
        header('Cache-Control: no-store');
        $applicantId = $this->applicantId();
        if ($applicantId === null) return;

        $supplied = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($supplied) || !hash_equals($this->csrfToken(), $supplied)) {
            Response::json(403, false, null, 'Invalid CSRF token. Reload the page and try again.');
            return;
        }

        $action = $this->field('action');
        if (!in_array($action, ['add', 'edit', 'delete'], true)) {
            Response::json(400, false, null, 'Invalid child action.');
            return;
        }
        $id = filter_var($_POST['child_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($action !== 'add' && $id === false) {
            Response::json(422, false, null, 'Invalid child ID.');
            return;
        }
        if ($action === 'delete') {
            $this->remove($applicantId, (int) $id);
            return;
        }

        $values = $this->validatedFields();
        if ($values === null) return;
        try {
            if ($action === 'add') {
                $childId = ApplicantChild::create($applicantId, $values);
                Response::json(201, true, ['child_id' => $childId], 'Child added successfully.');
            } elseif (ApplicantChild::update($applicantId, (int) $id, $values)) {
                Response::json(200, true, null, 'Child updated successfully.');
            } else {
                Response::json(403, false, null, 'Unauthorized action.');
            }
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                $message = $action === 'add'
                    ? 'A child with this birth certificate number already exists.'
                    : 'Another child already uses this birth certificate number.';
                Response::json(409, false, null, $message);
                return;
            }
            error_log('Applicant child write: ' . $exception->getMessage());
            Response::json(500, false, null, $action === 'add' ? 'Unable to add child.' : 'Unable to update child.');
        }
    }

    private function remove(int $applicantId, int $childId): void
    {
        try {
            $outcome = ApplicantChild::remove($applicantId, $childId);
            match ($outcome) {
                'removed' => Response::json(200, true, null, 'Child removed successfully.'),
                'forbidden' => Response::json(403, false, null, 'Unauthorized action.'),
                'has_application' => Response::json(409, false, null, 'This child has an existing application and cannot be removed.'),
                'shared_child' => Response::json(409, false, null, 'This child is linked to another guardian and cannot be removed globally with the current schema.'),
                default => Response::json(500, false, null, 'Unable to remove child.'),
            };
        } catch (PDOException $exception) {
            error_log('Applicant child removal: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to remove child.');
        }
    }

    private function applicantId(): ?int
    {
        $user = Auth::requireApiRole(['applicant']);
        $id = filter_var($user['sub'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($id === false || $id === null) {
            Response::json(401, false, null, 'Invalid applicant session.');
            return null;
        }
        return (int) $id;
    }

    /** Token stays stable for the lifetime of the signed login cookie. */
    private function csrfToken(): string
    {
        $secret = getenv('JWT_SECRET');
        $cookie = $_COOKIE['auth_token'] ?? '';
        if (!is_string($secret) || $secret === '' || !is_string($cookie)) {
            throw new RuntimeException('CSRF server configuration missing.');
        }
        return hash_hmac('sha256', 'applicant-child:' . $cookie, $secret);
    }

    private function field(string $name): string
    {
        return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : '';
    }

    private function validatedFields(): ?array
    {
        $gender = ['Male' => 'M', 'Female' => 'F', 'M' => 'M', 'F' => 'F'][$this->field('gender')] ?? '';
        $relationship = ['Mother' => 'M', 'Father' => 'F', 'Guardian' => 'G', 'M' => 'M', 'F' => 'F', 'G' => 'G'][$this->field('relationship')] ?? '';
        // An unchecked HTML checkbox is absent; any other unexpected value is invalid.
        $primaryFlag = $_POST['is_primary_guardian'] ?? '0';
        if (!is_string($primaryFlag) || !in_array($primaryFlag, ['0', '1'], true)) {
            Response::json(422, false, null, 'Invalid primary guardian value.');
            return null;
        }
        $fields = [
            'first_name' => $this->field('first_name'),
            'last_name' => $this->field('last_name'),
            'dob' => $this->field('dob'),
            'gender' => $gender,
            'religion' => $this->field('religion'),
            'birth_certificate_no' => $this->field('birth_certificate_no'),
            'relationship' => $relationship,
            'is_primary_guardian' => $primaryFlag === '1' ? 1 : 0,
        ];
        if ($fields['first_name'] === '' || $fields['last_name'] === '' || $fields['dob'] === ''
            || $gender === '' || $relationship === '' || $fields['birth_certificate_no'] === ''
            || !in_array($fields['religion'], ['B', 'C', 'M', 'H', 'O'], true)) {
            Response::json(422, false, null, 'Please fill all required fields.');
            return null;
        }
        foreach (['first_name', 'last_name', 'birth_certificate_no'] as $key) {
            if (preg_match('//u', $fields[$key]) !== 1) {
                Response::json(422, false, null, 'Child details must use valid UTF-8 text.');
                return null;
            }
        }
        if (strlen($fields['first_name']) > 25 || strlen($fields['last_name']) > 30) {
            Response::json(422, false, null, 'Child name is longer than the database allows.');
            return null;
        }
        if (strlen($fields['birth_certificate_no']) > 6) {
            Response::json(422, false, null, 'Birth certificate number cannot exceed 6 characters.');
            return null;
        }
        // Reject malformed dates (including NUL bytes) before PHP's date parser,
        // which otherwise raises ValueError and returns a server error.
        if (preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $fields['dob']) !== 1) {
            Response::json(422, false, null, 'Invalid date of birth.');
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $fields['dob']);
        if (!$date || $date->format('Y-m-d') !== $fields['dob']) {
            Response::json(422, false, null, 'Invalid date of birth.');
            return null;
        }
        // Browser max-date is a UX hint, not a security boundary.
        // Validate direct API requests against the same no-future-date rule.
        if ($date > new DateTimeImmutable('today')) {
            Response::json(422, false, null, 'Date of birth cannot be in the future.');
            return null;
        }
        return $fields;
    }
}

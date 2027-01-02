<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/InstitutionAdmin.php';
require_once __DIR__ . '/../../models/InstitutionIntake.php';

class InstitutionIntakeApiController
{
    public function capacity(array $params): void
    {
        header('Cache-Control: no-store');

        $user = Auth::requireApiRole(['institution_admin']);

        try {
            $institutionId = InstitutionAdmin::findInstitutionId(
                (int) $user['sub']
            );

            if ($institutionId === null) {
                Response::json(
                    403, false, null,
                    'Your account has no assigned institution.'
                );
                return;
            }

            $data = InstitutionIntake::capacity($institutionId);

            if ($data === null) {
                Response::json(
                    404, false, null, 'Institution not found.'
                );
                return;
            }

            Response::json(
                200, true, $data, 'Seat capacity loaded.'
            );
        } catch (\PDOException $exception) {
            error_log($exception->getMessage());

            Response::json(
                500, false, null, 'Unable to load seat capacity.'
            );
        }
    }

    public function updateCapacity(array $params): void
    {
        header('Cache-Control: no-store');

        $user = Auth::requireApiRole(['institution_admin']);

        if (
            ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')
            !== 'XMLHttpRequest'
        ) {
            Response::json(403, false, null, 'Invalid request.');
            return;
        }

        $fetchSite = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';

        if ($fetchSite !== '' && $fetchSite !== 'same-origin') {
            Response::json(
                403, false, null,
                'Cross-site requests are not allowed.'
            );
            return;
        }

        $contentType = strtolower(
            trim(explode(
                ';', $_SERVER['CONTENT_TYPE'] ?? ''
            )[0])
        );

        if ($contentType !== 'application/json') {
            Response::json(
                415, false, null, 'Send the request as JSON.'
            );
            return;
        }

        try {
            $input = json_decode(
                file_get_contents('php://input'),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            Response::json(
                400, false, null, 'Invalid JSON request.'
            );
            return;
        }

        $rawSeats = is_array($input)
            ? ($input['total_seats'] ?? null)
            : null;

        $totalSeats = is_int($rawSeats) || is_string($rawSeats)
            ? filter_var(
                $rawSeats,
                FILTER_VALIDATE_INT,
                ['options' => [
                    'min_range' => 0,
                    'max_range' => 2147483647,
                ]]
            )
            : false;

        if ($totalSeats === false) {
            Response::json(
                422, false, null,
                'Total seats must be a whole number between 0 and 2147483647.'
            );
            return;
        }

        try {
            $institutionId = InstitutionAdmin::findInstitutionId(
                (int) $user['sub']
            );

            if ($institutionId === null) {
                Response::json(
                    403, false, null,
                    'Your account has no assigned institution.'
                );
                return;
            }

            $data = InstitutionIntake::updateCapacity(
                $institutionId,
                $totalSeats
            );

            if ($data === null) {
                Response::json(
                    404, false, null, 'Institution not found.'
                );
                return;
            }

            Response::json(
                200, true, $data, 'Seat capacity updated.'
            );
        } catch (\DomainException $exception) {
            Response::json(
                422, false, null, $exception->getMessage()
            );
        } catch (\PDOException $exception) {
            error_log($exception->getMessage());

            Response::json(
                500, false, null, 'Unable to update seat capacity.'
            );
        }
    }

         public function quotas(array $params): void
    {
        header('Cache-Control: no-store');

        $user = Auth::requireApiRole(['institution_admin']);
        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        $saving = $method === 'POST';
        $clearing = $method === 'DELETE';

        if ($saving || $clearing) {
            $fetchSite = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
            if (
                ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest'
                || ($fetchSite !== '' && $fetchSite !== 'same-origin')
            ) {
                Response::json(403, false, null, 'Invalid request.');
                return;
            }

            $contentType = strtolower(trim(explode(
                ';',
                $_SERVER['CONTENT_TYPE'] ?? ''
            )[0]));

            if ($contentType !== 'application/json') {
                Response::json(415, false, null, 'Send the request as JSON.');
                return;
            }

            try {
                $input = json_decode(
                    file_get_contents('php://input'),
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                );
            } catch (\JsonException $exception) {
                Response::json(400, false, null, 'Invalid JSON request.');
                return;
            }

            $roundId = $input['institution_admission_round_id'] ?? null;
            if (!is_int($roundId) || $roundId < 1) {
                Response::json(422, false, null, 'Invalid admission round.');
                return;
            }
        }

        if ($saving) {
            $values = $input['quotas'] ?? null;
            if (!is_array($values)) {
                Response::json(422, false, null, 'Invalid quota request.');
                return;
            }

            $quotas = [];
            $totalHundredths = 0;

            foreach (['B', 'C', 'M', 'H', 'O'] as $code) {
                $value = $values[$code] ?? null;
                if (
                    !is_string($value)
                    || !preg_match('/\A[0-9]{1,3}(?:\.[0-9]{1,2})?\z/', $value)
                ) {
                    Response::json(
                        422, false, null,
                        'Enter all five percentages using up to two decimal places.'
                    );
                    return;
                }

                $parts = explode('.', $value, 2);
                $hundredths = (int) $parts[0] * 100
                    + (int) str_pad($parts[1] ?? '', 2, '0');

                if ($hundredths > 10000) {
                    Response::json(
                        422, false, null, 'Each percentage must be between 0 and 100.'
                    );
                    return;
                }

                $totalHundredths += $hundredths;
                $quotas[$code] = $value;
            }

            if ($totalHundredths !== 10000) {
                Response::json(422, false, null, 'The quotas must add up to 100.00%.');
                return;
            }
        }

        try {
            $institutionId = InstitutionAdmin::findInstitutionId((int) $user['sub']);
            if ($institutionId === null) {
                Response::json(403, false, null, 'Your account has no assigned institution.');
                return;
            }

            if ($clearing) {
                InstitutionIntake::clearReligiousQuotas($institutionId, $roundId);
                Response::json(200, true, null, 'Religious quotas cleared.');
                return;
            }

            if ($saving) {
                InstitutionIntake::saveReligiousQuotas($institutionId, $roundId, $quotas);
                Response::json(200, true, null, 'Religious quotas saved.');
                return;
            }

            Response::json(
                200,
                true,
                InstitutionIntake::religiousQuotas($institutionId),
                'Religious quotas loaded.'
            );
        } catch (\DomainException $exception) {
            Response::json(409, false, null, $exception->getMessage());
        } catch (\PDOException $exception) {
            error_log('Intake quotas: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to process religious quotas.');
        }
    }

    public function distanceFields(array $params): void
    {
        header('Cache-Control: no-store');

        $user = Auth::requireApiRole(['institution_admin']);
        $saving = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';

        $roundId = null;
        $fieldId = null;
        $mode = null;

        if ($saving) {
            $fetchSite = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
            if (
                ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest'
                || ($fetchSite !== '' && $fetchSite !== 'same-origin')
            ) {
                Response::json(403, false, null, 'Invalid request.');
                return;
            }

            $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
            if ($contentType !== 'application/json') {
                Response::json(415, false, null, 'Send the request as JSON.');
                return;
            }

            try {
                $input = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException $exception) {
                Response::json(400, false, null, 'Invalid JSON request.');
                return;
            }

            $limits = ['options' => ['min_range' => 1, 'max_range' => 2147483647]];
            $roundId = filter_var($input['institution_admission_round_id'] ?? null, FILTER_VALIDATE_INT, $limits);
            $fieldId = filter_var($input['field_id'] ?? null, FILTER_VALIDATE_INT, $limits);
            $mode = is_string($input['distance_mode'] ?? null) ? $input['distance_mode'] : null;

            if ($roundId === false || $fieldId === false || !in_array($mode, ['assist', 'authoritative'], true)) {
                Response::json(422, false, null, 'Invalid distance field setting.');
                return;
            }
        }

        try {
            $institutionId = InstitutionAdmin::findInstitutionId((int) $user['sub']);
            if ($institutionId === null) {
                Response::json(403, false, null, 'Your account has no assigned institution.');
                return;
            }

            if ($saving) {
                InstitutionIntake::saveDistanceFieldMode($institutionId, $roundId, $fieldId, $mode);
                Response::json(200, true, null, 'Distance field setting saved.');
                return;
            }

            Response::json(
                200,
                true,
                InstitutionIntake::distanceFieldSettings($institutionId),
                'Distance field settings loaded.'
            );
        } catch (\DomainException $exception) {
            Response::json(409, false, null, $exception->getMessage());
        } catch (\PDOException $exception) {
            error_log('Intake distance fields: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to process distance field settings.');
        }
    }

        public function deleteInterviewSlot(): void
    {
        $user = Auth::requireApiRole(['institution_admin']);

        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
            Response::json(403, false, null, 'Invalid request.');
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true);
        $slotId = filter_var($body['interview_slot_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647],
        ]);

        if ($slotId === false) {
            Response::json(422, false, null, 'Select a valid interview slot.');
            return;
        }

        try {
            $institutionId = InstitutionAdmin::findInstitutionId((int) $user['sub']);
            if (!$institutionId) {
                Response::json(403, false, null, 'No institution is assigned to this account.');
                return;
            }

            $rounds = InstitutionIntake::activePipelineRounds($institutionId);
            if (count($rounds) !== 1) {
                Response::json(409, false, null, 'Exactly one active admission round is required.');
                return;
            }

            $roundId = (int) $rounds[0]['institution_admission_round_id'];

            if (!InstitutionIntake::deleteInterviewSlot($roundId, $slotId)) {
                Response::json(404, false, null, 'Interview slot not found in the active round.');
                return;
            }

            Response::json(200, true, null, 'Interview slot deleted.');
        } catch (\PDOException $exception) {
            error_log($exception->getMessage());
            Response::json(500, false, null, 'Unable to delete the interview slot.');
        }
    }


    public function createInterviewSlot(): void
    {
        $this->saveInterviewSlot(false);
    }

    public function updateInterviewSlot(): void
    {
        $this->saveInterviewSlot(true);
    }

    private function saveInterviewSlot(bool $updating): void
    {
        $user = Auth::requireApiRole(['institution_admin']);

        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
            Response::json(403, false, null, 'Invalid request.');
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true);
        $limits = ['options' => ['min_range' => 1, 'max_range' => 2147483647]];
        $roundId = filter_var($body['institution_admission_round_id'] ?? null, FILTER_VALIDATE_INT, $limits);
        $boardId = filter_var($body['board_id'] ?? null, FILTER_VALIDATE_INT, $limits);
        $capacity = filter_var($body['applicant_limit'] ?? null, FILTER_VALIDATE_INT, $limits);
        $slotId = filter_var($body['interview_slot_id'] ?? null, FILTER_VALIDATE_INT, $limits);
        $dateTime = $body['scheduled_at'] ?? null;

        $scheduled = is_string($dateTime) && preg_match('/^[1-9]\d{3}-\d{2}-\d{2} \d{2}:\d{2}$/D', $dateTime)
            ? \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $dateTime)
            : false;

        if ($updating && $slotId === false) {
            Response::json(422, false, null, 'Select a valid interview slot.');
            return;
        }

        if ($roundId === false || $boardId === false || $capacity === false
            || !$scheduled || $scheduled->format('Y-m-d H:i') !== $dateTime
        ) {
            Response::json(422, false, null, 'Enter a valid date, time, panel and applicant limit.');
            return;
        }

        try {
            $institutionId = InstitutionAdmin::findInstitutionId((int) $user['sub']);
            if (!$institutionId) {
                Response::json(403, false, null, 'No institution is assigned to this account.');
                return;
            }

            $rounds = InstitutionIntake::activePipelineRounds($institutionId);
            if (count($rounds) !== 1
                || (int) $rounds[0]['institution_admission_round_id'] !== $roundId
            ) {
                Response::json(409, false, null, 'The active admission round changed. Refresh and try again.');
                return;
            }

            $scheduledAt = $scheduled->format('Y-m-d H:i:s');

            if ($updating) {
                if (!InstitutionIntake::updateInterviewSlot($roundId, $slotId, $boardId, $scheduledAt, $capacity)) {
                    Response::json(422, false, null, 'Choose a slot and an eligible interview panel for this round.');
                    return;
                }

                Response::json(200, true, ['interview_slot_id' => $slotId], 'Interview slot updated.');
                return;
            }

            $slotId = InstitutionIntake::createInterviewSlot($roundId, $boardId, $scheduledAt, $capacity);
            if ($slotId === null) {
                Response::json(422, false, null, 'Choose an eligible interview panel for this round.');
                return;
            }

            Response::json(201, true, ['interview_slot_id' => $slotId], 'Interview slot created.');
        } catch (DomainException $exception) {
            Response::json(409, false, null, $exception->getMessage());
            return;

        } catch (\PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                Response::json(409, false, null, 'This panel already has a slot at that time.');
                return;
            }

            error_log($exception->getMessage());
            Response::json(500, false, null, 'Unable to save the interview slot.');
        }
    }



            public function interviewSchedule(): void
    {
        $user = Auth::requireApiRole(['institution_admin']);

        try {
            $institutionId = InstitutionAdmin::findInstitutionId((int) $user['sub']);

            if (!$institutionId) {
                Response::json(403, false, null, 'No institution is assigned to this account.');
                return;
            }

            $rounds = InstitutionIntake::activePipelineRounds($institutionId);

            if (count($rounds) > 1) {
                Response::json(409, false, null, 'More than one admission round is active.');
                return;
            }

            $round = $rounds[0] ?? null;
            $rows = $round === null
                ? []
                : InstitutionIntake::interviewSchedule(
                    (int) $round['institution_admission_round_id']
                );
                $panels = [];
                $slots = [];

                $assignments = $round === null
                    ? []
                    : InstitutionIntake::assignedApplicantsBySlot(
                        (int) $round['institution_admission_round_id']
                    );

            foreach ($rows as $row) {
                $boardId = (int) $row['board_id'];
                $panels[$boardId] = [
                    'board_id' => $boardId,
                    'panel_name' => $row['panel_name'],
                ];

                if ($row['interview_slot_id'] !== null) {
                    $slots[] = [
                    'interview_slot_id' => (int) $row['interview_slot_id'],
                    'board_id' => $boardId,
                    'panel_name' => $row['panel_name'],
                    'scheduled_at' => $row['scheduled_at'],
                    'applicant_limit' => (int) $row['applicant_limit'],
                    'assigned_application_ids' =>
                        $assignments[$row['interview_slot_id']] ?? [],
                ];
                }
            }

                Response::json(200, true, [
            'round' => $round,
            'panels' => array_values($panels),
            'slots' => $slots,

            'awaiting_slot_count' => $round === null
                ? null
                : InstitutionIntake::countApplicantsAwaitingSlot(
                    (int) $round['institution_admission_round_id']
                ),

            'awaiting_applications' => $round === null
                ? []
                : InstitutionIntake::awaitingApplications(
                    (int) $round['institution_admission_round_id']
                ),

        ], $round === null ? 'No active admission round.' : 'Interview schedule loaded.');
        } catch (\PDOException $exception) {
            error_log($exception->getMessage());
            Response::json(500, false, null, 'Unable to load the interview schedule.');
        }
    }

            public function unassignInterviewApplicant(): void
        {
            $user = Auth::requireApiRole(['institution_admin']);

            if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
                Response::json(403, false, null, 'Invalid request.');
                return;
            }

            $body = json_decode(file_get_contents('php://input'), true);

            $applicationId = filter_var(
                $body['application_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $slotId = filter_var(
                $body['interview_slot_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($applicationId < 1 || $slotId < 1) {
                Response::json(422, false, null, 'Invalid applicant or slot.');
                return;
            }

            try {
                $institutionId = InstitutionAdmin::findInstitutionId(
                    (int) $user['sub']
                );

                if (!$institutionId) {
                    Response::json(403, false, null, 'Institution not found.');
                    return;
                }

                InstitutionIntake::unassignInterviewApplicant(
                    $institutionId,
                    $applicationId,
                    $slotId
                );

                Response::json(
                    200, true, null,
                    'Applicant returned to the waiting list.'
                );

            } catch (DomainException $exception) {
                Response::json(409, false, null, $exception->getMessage());

            } catch (PDOException $exception) {
                error_log($exception->getMessage());
                Response::json(500, false, null, 'Unable to unassign applicant.');
            }
        }

            public function assignInterviewApplicant(): void
        {
            $user = Auth::requireApiRole(['institution_admin']);

            if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
                Response::json(403, false, null, 'Invalid request.');
                return;
            }

            $body = json_decode(file_get_contents('php://input'), true);

            $applicationId = filter_var(
                $body['application_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $slotId = filter_var(
                $body['interview_slot_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($applicationId < 1 || $slotId < 1) {
                Response::json(422, false, null, 'Select an applicant and a slot.');
                return;
            }

            try {
                $institutionId = InstitutionAdmin::findInstitutionId(
                    (int) $user['sub']
                );

                if (!$institutionId) {
                    Response::json(403, false, null, 'Institution not found.');
                    return;
                }

                InstitutionIntake::assignApplicantToSlot(
                    $institutionId,
                    $applicationId,
                    $slotId
                );

                Response::json(200, true, null, 'Applicant assigned successfully.');

            } catch (DomainException $exception) {
                Response::json(409, false, null, $exception->getMessage());

            } catch (PDOException $exception) {
                error_log($exception->getMessage());

                Response::json(500, false, null, 'Unable to assign applicant.');
            }
        }


        public function stagePipeline(array $params): void
       {
        header('Cache-Control: no-store');

        $user = Auth::requireApiRole(['institution_admin']);

        try {
            $institutionId = InstitutionAdmin::findInstitutionId((int) $user['sub']);

            if ($institutionId === null) {
                Response::json(403, false, null, 'Your account has no assigned institution.');
                return;
            }

                    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $fetchSite = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
            if (
                ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest'
                || ($fetchSite !== '' && $fetchSite !== 'same-origin')
            ) {
                Response::json(403, false, null, 'Invalid request.');
                return;
            }

            $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
            if ($contentType !== 'application/json') {
                Response::json(415, false, null, 'Send the request as JSON.');
                return;
            }

            $input = json_decode(file_get_contents('php://input'), true);

            if (($input['action'] ?? null) === 'recalculate_scores') {
                $roundId = $input['admission_round_id'] ?? null;

                if (!is_int($roundId) || $roundId < 1) {
                    Response::json(422, false, null, 'A valid admission round is required.');
                    return;
                }

                try {
                    $counts = InstitutionIntake::recalculateScores($institutionId, $roundId);
                } catch (\DomainException $exception) {
                    Response::json(409, false, null, $exception->getMessage());
                    return;
                }

                Response::json(200, true, $counts, 'Score recalculation completed.');
                return;
            }

            $allowed = [
                'intake_config', 'applications_open', 'verification',
                'interviews', 'list_generation', 'enrollment',
            ];

            if (
                !is_array($input)
                || !is_int($input['admission_round_id'] ?? null)
                || $input['admission_round_id'] < 1
                || !array_key_exists('pipeline_stage', $input)
                || ($input['pipeline_stage'] !== null
                    && !in_array($input['pipeline_stage'], $allowed, true))
            ) {
                Response::json(422, false, null, 'Select a valid pipeline stage.');
                return;
            }

            try {
                $round = InstitutionIntake::savePipelineStage(
                    $institutionId,
                    $input['admission_round_id'],
                    $input['pipeline_stage']
                );
            } catch (\DomainException $exception) {
                Response::json(409, false, null, $exception->getMessage());
                return;
            }

            $message = $round['pipeline_stage'] === null ? 'Stage cleared.' : 'Stage saved.';
            Response::json(200, true, ['round' => $round], $message);
            return;
        }

            $rounds = InstitutionIntake::activePipelineRounds($institutionId);

            if (count($rounds) > 1) {
                Response::json(409, false, null, 'More than one active admission round was found.');
                return;
            }

            $round = $rounds[0] ?? null;
            $data = ['round' => $round];

            if (($_GET['include'] ?? '') === 'notifications') {
                $data['notifications'] = $round === null
                    ? []
                    : InstitutionIntake::stageNotifications(
                        (int) $round['institution_admission_round_id']
                    );
            }

        Response::json(200, true, $data, 'Stage pipeline loaded.');

        } catch (\PDOException $exception) {
            error_log('Stage pipeline: ' . $exception->getMessage());
            Response::json(500, false, null, 'Unable to load the stage pipeline.');
        }
    }    

             public function deleteListDraft(array $params): void
    {
        $user = Auth::requireApiRole(['institution_admin']);

        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
            Response::json(403, false, null, 'Invalid request.');
            return;
        }

        $institutionId = (int) InstitutionAdmin::findInstitutionId((int) $user['sub']);
        if (!$institutionId) {
            Response::json(404, false, null, 'Institution not found.');
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true);
        $listId = $body['list_id'] ?? null;
        if (!is_int($listId) || $listId < 1) {
            Response::json(422, false, null, 'Select a draft to delete.');
            return;
        }

        $rounds = InstitutionIntake::activePipelineRounds($institutionId);
        if (count($rounds) !== 1) {
            Response::json(409, false, null, 'Deleting a draft requires exactly one active admission round.');
            return;
        }

        $roundId = (int) $rounds[0]['institution_admission_round_id'];
        if (!InstitutionIntake::deleteListDraft($institutionId, $roundId, $listId)) {
            Response::json(404, false, null, 'Draft not found. Reload the draft list.');
            return;
        }

        Response::json(200, true, null, 'Draft deleted.');
    }
      
             public function renameListDraft(array $params): void
    {
        $user = Auth::requireApiRole(['institution_admin']);

        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
            Response::json(403, false, null, 'Invalid request.');
            return;
        }

        $institutionId = (int) InstitutionAdmin::findInstitutionId((int) $user['sub']);
        if (!$institutionId) {
            Response::json(404, false, null, 'Institution not found.');
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true);
        $listId = $body['list_id'] ?? null;
        $value = $body['list_name'] ?? null;
        $name = is_string($value) ? trim($value) : '';

        if (!is_int($listId) || $listId < 1 ||
            preg_match('/\A[^\r\n]{1,150}\z/u', $name) !== 1) {
            Response::json(422, false, null, 'Select a draft and enter a name of 1 to 150 characters.');
            return;
        }

        $rounds = InstitutionIntake::activePipelineRounds($institutionId);
        if (count($rounds) !== 1) {
            Response::json(409, false, null, 'Editing a draft requires exactly one active admission round.');
            return;
        }

        $roundId = (int) $rounds[0]['institution_admission_round_id'];

        if (!InstitutionIntake::renameListDraft($institutionId, $roundId, $listId, $name)) {
            Response::json(409, false, null, 'No change saved. Reload the drafts and check the name.');
            return;
        }

        Response::json(200, true, null, 'Draft renamed.');
    }

           public function createListDraft(array $params): void
    {
        $user = Auth::requireApiRole(['institution_admin']);

        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
            Response::json(403, false, null, 'Invalid request.');
            return;
        }

        $institutionId = (int) InstitutionAdmin::findInstitutionId((int) $user['sub']);

        if (!$institutionId) {
            Response::json(404, false, null, 'Institution not found.');
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true);
        $value = $body['list_name'] ?? null;
        $name = is_string($value) ? trim($value) : '';

        if (preg_match('/\A[^\r\n]{1,150}\z/u', $name) !== 1) {
            Response::json(422, false, null, 'Enter a draft name of 1 to 150 characters.');
            return;
        }

        $rounds = InstitutionIntake::activePipelineRounds($institutionId);

        if (count($rounds) !== 1) {
            Response::json(409, false, null, 'Creating a draft requires exactly one active admission round.');
            return;
        }

        $roundId = (int) $rounds[0]['institution_admission_round_id'];

        if (!InstitutionIntake::createListDraft($institutionId, $roundId, $name)) {
            Response::json(409, false, null, 'The admission round is no longer available.');
            return;
        }

        Response::json(201, true, null, 'Draft list created.');
    }


        public function readDraftRanking(array $params): void
    {
        $user = Auth::requireApiRole(['institution_admin']);
        $institutionId = (int) InstitutionAdmin::findInstitutionId((int) $user['sub']);

        if (!$institutionId) {
            Response::json(404, false, null, 'Institution not found.');
            return;
        }

        $listId = filter_var($_GET['list_id'] ?? '', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        if ($listId === false) {
            Response::json(422, false, null, 'Select a valid draft.');
            return;
        }

        $rounds = InstitutionIntake::activePipelineRounds($institutionId);
        if (count($rounds) !== 1) {
            Response::json(409, false, null, 'Viewing rankings requires exactly one active admission round.');
            return;
        }

        $roundId = (int) $rounds[0]['institution_admission_round_id'];
        $rows = InstitutionIntake::readDraftRanking($institutionId, $roundId, $listId);

        if ($rows === null) {
            Response::json(404, false, null, 'Draft not found in the active admission round.');
            return;
        }

        Response::json(200, true, ['rows' => $rows], 'Saved rankings loaded.');
    }


      
          public function saveDraftRanking(array $params): void
    {
        $user = Auth::requireApiRole(['institution_admin']);

        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
            Response::json(403, false, null, 'Invalid request.');
            return;
        }

        $institutionId = (int) InstitutionAdmin::findInstitutionId((int) $user['sub']);
        if (!$institutionId) {
            Response::json(404, false, null, 'Institution not found.');
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true);
        $listId = $body['list_id'] ?? null;
        $categoryId = $body['category_id'] ?? null;

        if (!is_int($listId) || $listId < 1 || !is_int($categoryId) || $categoryId < 1) {
            Response::json(422, false, null, 'Select a draft and a quota category.');
            return;
        }

        $rounds = InstitutionIntake::activePipelineRounds($institutionId);
        if (count($rounds) !== 1) {
            Response::json(409, false, null, 'Saving requires exactly one active admission round.');
            return;
        }

        $roundId = (int) $rounds[0]['institution_admission_round_id'];
        $savedCount = InstitutionIntake::saveDraftRanking(
            $institutionId,
            $roundId,
            $listId,
            $categoryId
        );

        if ($savedCount === null) {
            Response::json(404, false, null, 'Draft not found in the active admission round.');
            return;
        }

        if ($savedCount === 0) {
            Response::json(422, false, null, 'No scored applications were found for that category.');
            return;
        }

        Response::json(200, true, ['saved_count' => $savedCount], 'Ranking saved to draft.');
    }

        public function publishDraftRanking(array $params): void
    {
        $user = Auth::requireApiRole(['institution_admin']);

        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
            Response::json(403, false, null, 'Invalid request.');
            return;
        }

        $institutionId = (int) InstitutionAdmin::findInstitutionId((int) $user['sub']);
        if (!$institutionId) {
            Response::json(404, false, null, 'Institution not found.');
            return;
        }

        $body = json_decode(file_get_contents('php://input'), true);
        $listId = $body['list_id'] ?? null;

        if (!is_int($listId) || $listId < 1) {
            Response::json(422, false, null, 'Select a draft to publish.');
            return;
        }

        $rounds = InstitutionIntake::activePipelineRounds($institutionId);
        if (count($rounds) !== 1) {
            Response::json(409, false, null, 'Publishing requires exactly one active admission round.');
            return;
        }

        $roundId = (int) $rounds[0]['institution_admission_round_id'];
        $publishedCount = InstitutionIntake::publishDraftRanking($institutionId, $roundId, $listId);

        if ($publishedCount === null) {
            Response::json(404, false, null, 'Draft not found in the active admission round.');
            return;
        }

        if ($publishedCount === 0) {
            Response::json(422, false, null, 'Save rankings to this draft before publishing.');
            return;
        }

        Response::json(200, true, ['published_count' => $publishedCount], 'Ranking published.');
    }


        public function listRankingPreview(array $params): void
    {
        $user = Auth::requireApiRole(['institution_admin']);
        $institutionId = (int) InstitutionAdmin::findInstitutionId((int) $user['sub']);

        if (!$institutionId) {
            Response::json(404, false, null, 'Institution not found.');
            return;
        }

        $rounds = InstitutionIntake::activePipelineRounds($institutionId);

        if (count($rounds) !== 1) {
            Response::json(409, false, null, 'The preview requires exactly one active admission round.');
            return;
        }

        $roundId = (int) $rounds[0]['institution_admission_round_id'];
        $rows = InstitutionIntake::listRankingPreview($institutionId, $roundId);

        Response::json(200, true, ['rows' => $rows], 'Ranking preview loaded.');
    }

        public function listGeneration(array $params): void
        {
            header('Cache-Control: no-store');
            $user = Auth::requireApiRole(['institution_admin']);

            try {
                $institutionId = (int) InstitutionAdmin::findInstitutionId((int) $user['sub']);
                if (!$institutionId) {
                    Response::json(404, false, null, 'Institution not found.');
                    return;
                }

                $rounds = InstitutionIntake::activePipelineRounds($institutionId);
                if (count($rounds) > 1) {
                    Response::json(409, false, null, 'More than one active admission round was found.');
                    return;
                }

                $round = $rounds[0] ?? null;
                $drafts = [];
                $publishedLists = [];

                if ($round !== null) {
                    $lists = InstitutionIntake::listsForRound(
                        $institutionId,
                        (int) $round['institution_admission_round_id']
                    );

                    foreach ($lists as $list) {
                        if ((int) $list['is_draft'] === 1) {
                            $drafts[] = $list;
                        } else {
                            $publishedLists[] = $list;
                        }
                    }
                }

                Response::json(200, true, [
                    'round' => $round,
                    'drafts' => $drafts,
                    'published_lists' => $publishedLists,
                ], 'Admission lists loaded.');
            } catch (PDOException $exception) {
                error_log('Admission lists: ' . $exception->getMessage());
                Response::json(500, false, null, 'Could not load admission lists.');
            }
        }

        public function readPublishedRanking(array $params): void
        {
            header('Cache-Control: no-store');
            $user = Auth::requireApiRole(['institution_admin']);

            try {
                $institutionId = (int) InstitutionAdmin::findInstitutionId((int) $user['sub']);
                if (!$institutionId) {
                    Response::json(404, false, null, 'Institution not found.');
                    return;
                }

                $listId = filter_var($_GET['list_id'] ?? '', FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1],
                ]);
                if ($listId === false) {
                    Response::json(422, false, null, 'Select a valid published list.');
                    return;
                }

                $rounds = InstitutionIntake::activePipelineRounds($institutionId);
                if (count($rounds) !== 1) {
                    Response::json(409, false, null, 'Viewing rankings requires one active admission round.');
                    return;
                }

                $rows = InstitutionIntake::readPublishedRanking(
                    $institutionId,
                    (int) $rounds[0]['institution_admission_round_id'],
                    $listId
                );

                if ($rows === null) {
                    Response::json(404, false, null, 'Published list not found in the active admission round.');
                    return;
                }

                Response::json(200, true, ['rows' => $rows], 'Published ranking loaded.');
            } catch (PDOException $exception) {
                error_log('Published ranking: ' . $exception->getMessage());
                Response::json(500, false, null, 'Could not load the published ranking.');
            }
        }
}
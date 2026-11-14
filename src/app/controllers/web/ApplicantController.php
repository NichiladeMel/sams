<?php
declare(strict_types=1);

/** Applicant HTML pages. Database reads belong to the API model. */
final class ApplicantController
{
    /** Applicant-owned appeal overview. */
    public function appeals(array $params): void
    {
        $this->renderAppealPage('applicant/appeals', 'Appeals & Objections', 'appeals');
    }

    private function renderAppealPage(string $view, string $title, string $kind, ?int $id = null): void
    {
        Auth::requireRole('applicant');
        View::render($view, [
            'pageTitle' => $title,
            'viewKind' => $kind,
            'appealId' => $id,
            'iconsHref' => '/assets/images/applicant/icons.svg#',
            'styles' => ['/assets/css/applicant/appeals.css'],
            'scripts' => ['/assets/js/applicant/appeals.js'],
        ], 'applicant');
    }

    public function appealCreate(array $params): void
    {
        $this->renderAppealPage('applicant/appeal-create', 'Submit Appeal', 'appeal-create');
    }

    public function appealDetails(array $params): void
    {
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) {
            http_response_code(404);
            echo 'Appeal not found.';
            return;
        }
        $this->renderAppealPage('applicant/appeal-details', 'Appeal Details', 'appeal-details', (int)$id);
    }

    /** Read-only Applicant help, with no unsupported support-ticket endpoint. */
    public function help(array $params): void
    {
        Auth::requireRole('applicant');
        View::render('applicant/help', [
            'pageTitle' => 'Help & Support', 'viewKind' => 'help',
            'iconsHref' => '/assets/images/applicant/icons.svg#',
            'styles' => ['/assets/css/applicant/help.css'],
            'scripts' => ['/assets/js/applicant/help.js'],
        ], 'applicant');
    }

    public function settings(array $params): void
    {
        Auth::requireRole('applicant');
        View::render('applicant/settings', [
            'pageTitle' => 'Account Settings', 'viewKind' => 'settings',
            'iconsHref' => '/assets/images/applicant/icons.svg#',
            'styles' => ['/assets/css/applicant/profile-settings.css'],
            'scripts' => ['/assets/js/applicant/settings.js'],
        ], 'applicant');
    }

    public function profile(array $params): void
    {
        Auth::requireRole('applicant');
        View::render('applicant/profile', [
            'pageTitle' => 'My Profile', 'viewKind' => 'profile',
            'iconsHref' => '/assets/images/applicant/icons.svg#',
            'styles' => ['/assets/css/applicant/profile-settings.css'],
            'scripts' => ['/assets/js/applicant/profile.js'],
        ], 'applicant');
    }

    /** Read-only Applicant notification center. */
    public function notifications(array $params): void
    {
        Auth::requireRole('applicant');
        View::render('applicant/notifications', [
            'pageTitle' => 'Notifications', 'viewKind' => 'notifications',
            'iconsHref' => '/assets/images/applicant/icons.svg#',
            'styles' => ['/assets/css/applicant/notifications.css'],
            'scripts' => ['/assets/js/applicant/notifications.js'],
        ], 'applicant');
    }

    public function applicationCreate(array $params): void
    {
        Auth::requireRole('applicant');
        View::render('applicant/application-create', [
            'pageTitle' => 'New Application',
            'viewKind' => 'application-create',
            'iconsHref' => '/assets/images/applicant/icons.svg#',
            'styles' => [
                '/assets/css/applicant/applications.css',
                '/assets/css/applicant/application-create.css',
            ],
            'scripts' => ['/assets/js/applicant/application-create.js'],
        ], 'applicant');
    }

    public function applicationEdit(array $params): void
    {
        Auth::requireRole('applicant');
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) {
            http_response_code(404);
            echo 'Application not found.';
            return;
        }
        View::render('applicant/application-edit', [
            'pageTitle' => 'Edit Application',
            'viewKind' => 'application-edit',
            'applicationId' => (int)$id,
            'iconsHref' => '/assets/images/applicant/icons.svg#',
            'styles' => [
                '/assets/css/applicant/applications.css',
                '/assets/css/applicant/application-edit.css',
            ],
            'scripts' => ['/assets/js/applicant/application-edit.js'],
        ], 'applicant');
    }

    public function applications(array $params): void
    {
        $this->renderApplicationsPage('applicant/applications', 'My Applications', 'applications');
    }

    public function applicationDetails(array $params): void
    {
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || $id === null) {
            http_response_code(404);
            echo 'Application not found.';
            return;
        }
        $this->renderApplicationsPage('applicant/application-details', 'Application Details', 'application-details', (int)$id);
    }

    private function renderApplicationsPage(string $view, string $title, string $kind, ?int $id = null): void
    {
        Auth::requireRole('applicant');
        View::render($view, [
            'pageTitle' => $title,
            'viewKind' => $kind,
            'applicationId' => $id,
            'iconsHref' => '/assets/images/applicant/icons.svg#',
            'styles' => $kind === 'application-details'
                ? ['/assets/css/applicant/applications.css', '/assets/css/applicant/application-lifecycle.css']
                : ['/assets/css/applicant/applications.css'],
            'scripts' => $kind === 'application-details'
                ? ['/assets/js/applicant/applications.js', '/assets/js/applicant/application-lifecycle.js']
                : ['/assets/js/applicant/applications.js'],
        ], 'applicant');
    }

    public function schools(array $params): void
    {
        $this->renderSchoolPage('applicant/schools', 'Schools', 'schools');
    }

    public function schoolDetails(array $params): void
    {
        $id = filter_var($params['id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($id === false || $id === null) {
            http_response_code(404);
            echo 'School not found.';
            return;
        }
        $this->renderSchoolPage('applicant/school-details', 'School Details', 'school-details', (int) $id);
    }

    private function renderSchoolPage(string $page, string $title, string $kind, ?int $id = null): void
    {
        Auth::requireRole('applicant');

        View::render($page, [
            'pageTitle' => $title,
            'viewKind' => $kind,
            'schoolId' => $id,
            'iconsHref' => '/assets/images/applicant/icons.svg#',
            'styles' => ['/assets/css/applicant/schools.css'],
            'scripts' => ['/assets/js/applicant/schools.js'],
        ], 'applicant');
    }

    public function children(array $params): void
    {
        $this->renderChildrenPage('applicant/children', 'My Children', 'children');
    }

    public function addChild(array $params): void
    {
        $this->renderChildrenPage('applicant/child-form', 'Add Child', 'child-add');
    }

    public function editChild(array $params): void
    {
        $this->renderChildrenPage('applicant/child-form', 'Edit Child', 'child-edit');
    }

    public function childDetails(array $params): void
    {
        $this->renderChildrenPage('applicant/child-details', 'Child Details', 'child-details');
    }

    private function renderChildrenPage(string $view, string $title, string $kind): void
    {
        Auth::requireRole('applicant');
        View::render($view, [
            'title' => $title,
            'pageTitle' => $title,
            'viewKind' => $kind,
            'iconsHref' => '/assets/images/applicant/icons.svg#',
            'styles' => ['/assets/css/applicant/children.css'],
            'scripts' => ['/assets/js/applicant/children.js'],
        ], 'applicant');
    }

    public function dashboard(array $params): void
    {
        Auth::requireRole('applicant');

        View::render('applicant/dashboard', [
            'title' => 'Dashboard',
            'pageTitle' => 'Dashboard',
            'iconsHref' => '/assets/images/applicant/icons.svg#',
        ], 'applicant');
    }
}

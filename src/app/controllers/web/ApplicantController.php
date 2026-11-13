<?php
declare(strict_types=1);

/** Applicant HTML pages. Database reads belong to the API model. */
final class ApplicantController
{
    public function schools(array $params): void
    {
        $this->renderSchoolPage('applicant/schools', 'Schools', 'schools');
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

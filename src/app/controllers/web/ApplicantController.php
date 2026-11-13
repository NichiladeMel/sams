<?php
declare(strict_types=1);

/** Applicant HTML pages. Database reads belong to the API model. */
final class ApplicantController
{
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

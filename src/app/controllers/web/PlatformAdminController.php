<?php
declare(strict_types=1);

class PlatformAdminController {
    public function dashboard(array $params): void {
        $this->render('dashboard', 'Dashboard');
    }

    public function onboardInstitution(array $params): void {
        $this->render('onboard-institution', 'Onboard Institution');
    }

    public function manageInstitution(array $params): void {
        $this->render('manage-institution', 'Manage Institutions');
    }

    public function globalRules(array $params): void {
        $this->render('global-rules', 'Global Rules');
    }

    public function deduplication(array $params): void {
        $this->render('deduplication', 'Deduplication');
    }

    public function help(array $params): void {
        $this->render('help', 'Help & support');
    }

    private function render(string $page, string $title): void {
        Auth::requireRole('platform_admin');
        View::render('platform-admin/' . $page, [
            'title' => $title,
            'pageTitle' => $title,
            'pageKey' => $page,
            'currentPath' => '/platform/' . $page,
        ], 'platform-admin');
    }
}

<?php
declare(strict_types=1);

require_once __DIR__ . '/../../models/platformAdmin/PaAdmissionRound.php';
require_once __DIR__ . '/../../models/platformAdmin/PaHelp.php';
require_once __DIR__ . '/../../models/platformAdmin/PaSettings.php';

class PlatformAdminController {
    public function dashboard(array $params): void {
        $this->renderAdmissionPage('dashboard', 'Dashboard');
    }

    public function onboardInstitution(array $params): void {
        $this->render('onboard-institution', 'Onboard Institution');
    }

    public function manageInstitution(array $params): void {
        $this->render('manage-institution', 'Manage Institutions');
    }

    public function globalRules(array $params): void {
        $this->renderAdmissionPage('global-rules', 'Global Rules');
    }

    public function deduplication(array $params): void {
        $this->render('deduplication', 'Deduplication');
    }

    public function configApplication(array $params): void {
        $this->renderAdmissionPage('config-application', 'Configure Application');
    }

    public function help(array $params): void {
        $this->render('help', 'Help & support', ['topics' => PaHelp::topics()]);
    }

    public function settings(array $params): void {
        $user = Auth::requireRole('platform_admin');
        $this->renderPage('settings', 'Settings', ['profile' => PaSettings::profile((int) $user['sub'])]);
    }

    public function auditLog(array $params): void {
        $this->render('audit-log', 'Audit Log');
    }

    private function render(string $page, string $title, array $data = []): void {
        Auth::requireRole('platform_admin');
        $this->renderPage($page, $title, $data);
    }

    private function renderAdmissionPage(string $page, string $title): void {
        Auth::requireRole('platform_admin');
        $this->renderPage($page, $title, ['admission' => PaAdmissionRound::summary(Database::connect())]);
    }

    private function renderPage(string $page, string $title, array $data): void {
        $viewName = [
            'dashboard' => 'paDashboard',
            'onboard-institution' => 'paOnboardInstitution',
            'manage-institution' => 'paManageInstitutions',
            'global-rules' => 'paGlobalRules',
            'deduplication' => 'paDeduplication',
            'config-application' => 'paConfigApplication',
            'settings' => 'paSettings',
            'help' => 'paHelp',
            'audit-log' => 'paAuditLog',
        ][$page] ?? $page;
        View::render('platformAdmin/' . $viewName, [
            'title' => $title,
            'pageTitle' => $title,
            'pageKey' => $page,
            'currentPath' => '/platform/' . $page,
        ] + $data, 'paLayout');
    }
}

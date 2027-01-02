<?php
declare(strict_types=1);

require_once __DIR__ . '/../../core/Auth.php';

class PlatformAdminApiController {
    public function handle(array $params): void {
        $payload = Auth::requireApiRole(['platform_admin']);
        // Reuse the platform action handlers already present in this archive.
        require __DIR__ . '/PlatformAdminActions.php';
    }
}

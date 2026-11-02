<?php
declare(strict_types=1);

if (!function_exists('boardEscape')) {
    function boardEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('e')) {
    function e(string $value): string
    {
        return boardEscape($value);
    }
}

if (!function_exists('renderBoardIcon')) {
    function renderBoardIcon(string $name, string $class = 'icon'): string
    {
        $icons = [
            'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
            'applications' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h4"/>',
            'sessions' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M20 8v6M23 11h-6"/>',
            'reports' => '<path d="M4 19V5M4 19h17"/><path d="m7 15 4-4 3 2 5-7"/>',
            'notifications' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
            'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19 15l2 1-2 4-3-1-2 1-1 3H9l-1-3-2-1-3 1-2-4 2-1v-3l-2-2 2-4 3 1 2-1 1-3h4l1 3 2 1 3-1 2 4-2 2z"/>',
            'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9a2.5 2.5 0 1 1 4.2 1.8c-1.1 1-1.8 1.2-1.8 2.7"/><path d="M12 17h.01"/>',
            'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
            'close' => '<path d="m18 6-12 12M6 6l12 12"/>',
            'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
            'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
            'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
            'logout' => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
            'arrow-right' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'check' => '<path d="m5 12 4 4L19 6"/>',
            'graduation' => '<path d="m2 10 10-5 10 5-10 5-10-5Z"/><path d="M6 12v5c4 3 8 3 12 0v-5M22 10v6"/>',
        ];

        $content = $icons[$name] ?? $icons['dashboard'];

        return '<svg class="' . boardEscape($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $content . '</svg>';
    }
}

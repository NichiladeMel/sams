<?php
declare(strict_types=1);

if (!function_exists('e')) {
    function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('renderPaIcon')) {
    function renderPaIcon(string $name, string $class = 'icon'): string
    {
        $icons = [
            'dashboard'    => '<rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect>',
            'onboard'      => '<rect x="4" y="3" width="16" height="18" rx="1"></rect><path d="M9 21v-4h6v4"></path>',
            'institutions' => '<circle cx="8" cy="9" r="3"></circle><circle cx="16" cy="9" r="3"></circle><path d="M2 20c0-3.3 2.7-6 6-6s6 2.7 6 6"></path><path d="M12 20c0-3.3 2.7-6 6-6"></path>',
            'scoring'      => '<path d="M4 6h16M4 12h16M4 18h16"></path><circle cx="9" cy="6" r="1.5" fill="currentColor" stroke="none"></circle><circle cx="15" cy="12" r="1.5" fill="currentColor" stroke="none"></circle><circle cx="9" cy="18" r="1.5" fill="currentColor" stroke="none"></circle>',
            'dedup'        => '<rect x="4" y="4" width="12" height="12" rx="1"></rect><rect x="9" y="9" width="12" height="12" rx="1"></rect>',
            'audit'        => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path><polyline points="14 3 14 9 20 9"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line>',
            'settings'     => '<circle cx="12" cy="12" r="3"></circle><circle cx="12" cy="12" r="8"></circle>',
            'help'         => '<circle cx="12" cy="12" r="9"></circle><path d="M12 16v-2"></path><circle cx="12" cy="8" r="0.6" fill="currentColor" stroke="none"></circle>',
            'shield'       => '<path d="M12 3l8 4v5c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V7l8-4z"></path><path d="M9 12l2 2 4-4"></path>',
            'menu'         => '<line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="21" y2="18"></line>',
            'bell'         => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path>',
            'logout'       => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line>',
        ];

        $content = $icons[$name] ?? $icons['dashboard'];

        return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $content . '</svg>';
    }
}
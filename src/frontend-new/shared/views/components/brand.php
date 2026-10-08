<?php
/**
 * Reusable SAMS brand component.
 *
 * Expected variable:
 * $href - destination for the brand link.
 */

$brandHref = $href ?? '/frontend/shared/views/pages/index.php';
?>

<a href="<?= htmlspecialchars($brandHref, ENT_QUOTES, 'UTF-8') ?>" class="brand-logo">
    <span class="brand-icon-box" aria-hidden="true">
        <svg
            width="20"
            height="20"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
        >
            <path d="M12 3l8 4v5c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V7l8-4z"></path>
            <path d="M9 12l2 2 4-4"></path>
        </svg>
    </span>

    <span class="brand-text">
        <span class="brand-title">SAMS</span>
        <span class="brand-sub">Student Admission Management System</span>
    </span>
</a>
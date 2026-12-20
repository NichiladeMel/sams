<?php
declare(strict_types=1);

class PaHelp
{
    public static function topics(): array
    {
        return [
            ['dashboard', 'Dashboard', 'shows applicant and institution totals, the current admission cycle, and the closing date.'],
            ['onboard-institution', 'Onboard Institution', 'creates an institution and its administrator.'],
            ['manage-institution', 'Manage Institutions', 'searches and updates existing institutions.'],
            ['global-rules', 'Global Rules', 'displays admission quota percentages.'],
            ['deduplication', 'Deduplication', 'previews how potential duplicate applications could be reviewed.'],
            ['config-application', 'Configure Application', 'lets you prepare a local application draft.'],
            ['audit-log', 'Audit Log', 'shows examples of platform admin activity.'],
            ['settings', 'Settings', 'lets you update your profile or change your password.'],
        ];
    }
}

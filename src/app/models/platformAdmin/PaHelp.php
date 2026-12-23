<?php
declare(strict_types=1);

class PaHelp
{
    public static function topics(): array
    {
        return [
            ['dashboard', 'Dashboard', 'shows applicant and institution totals, the current admission round, and the next deadline.'],
            ['onboard-institution', 'Onboard Institution', 'creates an institution and its administrator.'],
            ['manage-institution', 'Manage Institutions', 'searches and updates existing institutions.'],
            ['global-rules', 'Global Rules', 'lets you set deadlines and allocate 100% of seats across categories. The DOB cutoff and quotas lock after the eligibility cutoff.'],
            ['deduplication', 'Deduplication', 'confirms the highest preferred offer for each child and passes open seats to the next applicants on the waiting list.'],
            ['config-application', 'Configure Application', 'lets you prepare a local application draft.'],
            ['audit-log', 'Audit Log', 'shows examples of platform admin activity.'],
            ['settings', 'Settings', 'lets you update your profile or change your password.'],
        ];
    }
}

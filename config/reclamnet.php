<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Evidence Storage Quota (Megabytes per Household)
    |--------------------------------------------------------------------------
    |
    | Maximum combined size of uploaded evidence files per household.
    | Set to 0 to disable the quota (useful for private self-hosted instances).
    |
    */
    'evidence_storage_quota_mb' => (int) env('EVIDENCE_STORAGE_QUOTA_MB', 50),

    /*
    |--------------------------------------------------------------------------
    | Require Email Verification
    |--------------------------------------------------------------------------
    |
    | When enabled, newly registered users must verify their email address
    | before accessing domain routes (dashboard, outages, claims, exports).
    | Defaults to false so self-hosters without SMTP are not locked out.
    |
    */
    'require_email_verification' => (bool) env('REQUIRE_EMAIL_VERIFICATION', false),
];

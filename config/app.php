<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    */
    'name' => env('APP_NAME', 'SIDMS Pro'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    */
    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    */
    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    */
    'url' => env('APP_URL', 'http://localhost'),
    'asset_url' => env('ASSET_URL'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    */
    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    */
    'locale' => 'en',
    'fallback_locale' => 'en',
    'faker_locale' => 'en_US',

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    */
    'key' => env('APP_KEY'),
    'cipher' => 'AES-256-CBC',

    /*
    |--------------------------------------------------------------------------
    | Custom Encryption Settings (SIDMS Pro)
    |--------------------------------------------------------------------------
    */
    'encryption_master_key' => env('ENCRYPTION_MASTER_KEY'),
    'file_encryption_algorithm' => env('FILE_ENCRYPTION_ALGORITHM', 'AES-256-GCM'),
    'max_file_size' => env('MAX_FILE_SIZE', 104857600), // 100MB
    'allowed_file_types' => explode(',', env('ALLOWED_FILE_TYPES', 'pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip,rar,jpg,jpeg,png,gif')),

    /*
    |--------------------------------------------------------------------------
    | OTP / 2FA Settings
    |--------------------------------------------------------------------------
    */
    'otp_enabled' => env('OTP_ENABLED', true),
    'otp_length' => env('OTP_LENGTH', 6),
    'otp_expiry_minutes' => env('OTP_EXPIRY_MINUTES', 5),

    /*
    |--------------------------------------------------------------------------
    | Security & Audit Settings
    |--------------------------------------------------------------------------
    */
    'strict_session_security' => env('STRICT_SESSION_SECURITY', false),
    'enable_virus_scan' => env('ENABLE_VIRUS_SCAN', false),
    'enable_rate_limiting' => env('ENABLE_RATE_LIMITING', true),
    'audit_log_enabled' => env('AUDIT_LOG_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Organization Name (watermark & copyright branding)
    |--------------------------------------------------------------------------
    | Shown in the document watermark and copyright footer, e.g.
    | "Harare City Council". Falls back to APP_NAME if not set.
    */
    'organization_name' => env('ORGANIZATION_NAME', env('APP_NAME', 'SIDMS-PRO')),

    /*
    |--------------------------------------------------------------------------
    | Virtual Board Meetings (Jitsi)
    |--------------------------------------------------------------------------
    */
    'jitsi_server' => env('JITSI_SERVER', 'https://meet.jit.si'),

    /*
    |--------------------------------------------------------------------------
    | Strict Session Security (CIA - Confidentiality/Integrity)
    |--------------------------------------------------------------------------
    | When true, SessionSecurityMiddleware also force-logs-out a user whose
    | IP address changes mid-session (in addition to the always-on user-agent
    | check). Off by default because legitimate IP changes happen often on
    | mobile/4G networks; enable for higher-security deployments.
    */
    'strict_session_security' => env('STRICT_SESSION_SECURITY', false),

    /*
    |--------------------------------------------------------------------------
    | Service Providers (Moved to bootstrap/providers.php in Laravel 11)
    |--------------------------------------------------------------------------
    */
];
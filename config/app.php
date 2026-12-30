<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | This value is the name of your application, which will be used when the
    | framework needs to place the application's name in a notification or
    | other UI elements where an application name needs to be displayed.
    |
    */

    'name' => env('APP_NAME', 'Assess'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | This value determines the "environment" your application is currently
    | running in. This may determine how you prefer to configure various
    | services the application utilizes. Set this in your ".env" file.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | When your application is in debug mode, detailed error messages with
    | stack traces will be shown on every error that occurs within your
    | application. If disabled, a simple generic error page is shown.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | This URL is used by the console to properly generate URLs when using
    | the Artisan command line tool. You should set this to the root of
    | the application so that it's available within Artisan commands.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default timezone for your application, which
    | will be used by the PHP date and date-time functions. The timezone
    | is set to "UTC" by default as it is suitable for most use cases.
    |
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The application locale determines the default locale that will be used
    | by Laravel's translation / localization methods. This option can be
    | set to any locale for which you plan to have translation strings.
    |
    */

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | This key is utilized by Laravel's encryption services and should be set
    | to a random, 32 character string to ensure that all encrypted values
    | are secure. You should do this prior to deploying the application.
    |
    */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | These configuration options determine the driver used to determine and
    | manage Laravel's "maintenance mode" status. The "cache" driver will
    | allow maintenance mode to be controlled across multiple machines.
    |
    | Supported drivers: "file", "cache"
    |
    */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Version
    |--------------------------------------------------------------------------
    */

    'version' => '2.2.11',

    /*
    |--------------------------------------------------------------------------
    | Additional settings
    |--------------------------------------------------------------------------
    */

    'description' => env('APP_DESCRIPTION', 'NHS College of Leadership and Management assess'),
    'welcome' => env('APP_WELCOME', "<p>Use this tool to assess yourself against the standards within the <a href='https://lmframework.leadershipacademy.nhs.uk/'>NHS Leadership and Management Framework</a></p><hr>"),
    'organisation' => env('APP_ORGANISATION', 'NHS College of Leadership and Management'),
    'org_address' => env('APP_ORG_ADDRESS', '7 & 8 Wellington Place, Leeds, West Yorkshire, LS1 4AP, England.'),
    'org_url' => env('APP_ORG_URL', 'https://leadershipacademy.nhs.uk'),
    'profile_url' => env('APP_PROFILE_URL', 'https://profile.leadershipacademy.nhs.uk'),
    'profile_api_url' => env('PROFILE_API_URL', 'https://profile.leadershipacademy.nhs.uk/api'),
    'profile_api_attempts' => (int) env('PROFILE_API_ATTEMPTS', 2),
    'profile_api_interval' => (int) env('PROFILE_API_INTERVAL', 500),
    'profile_api_connect_timeout' => (int) env('PROFILE_API_CONNECT_TIMEOUT', 5),
    'profile_api_request_timeout' => (int) env('PROFILE_API_REQUEST_TIMEOUT', 10),
    'profile_check_enabled' => (bool) env('PROFILE_CHECK_ENABLED', true),
    'rebrand_profile_id' => (bool) env('APP_REBRAND_PROFILE_ID', false),
    'show_rater_comments' => (bool) env('APP_SHOW_RATER_COMMENTS', false),
    'support_url' => env('APP_SUPPORT_URL', 'https://support.leadershipacademy.nhs.uk/'),
    'page_title_prefix' => env('PAGE_TITLE_PREFIX', 'NHS leadership and management assess | '),
    'footer_copyright_text' => env('FOOTER_COPYRIGHT_TEXT', '© NHS England'),
    'show_node_type_prefix' => env('SHOW_NODE_TYPE_PREFIX', false),
    'auth0_admin_permission_cache_ttl' => env('AUTH0_ADMIN_PERMISSION_CACHE_TTL', 300),
    'assessment_min_interval_months' => env('ASSESSMENT_MIN_INTERVAL_MONTHS', 3),
    'rater_invitation_expiry_days' => env('RATER_INVITATION_EXPIRY_DAYS', 90),
    'pdf_engine' => env('PDF_ENGINE', 'dompdf'),
    'gotenberg_url' => env('GOTENBERG_URL', 'https://gotenberg.staging.nhsla.net'),
    'gotenberg_basic_auth_enabled' => env('GOTENBERG_BASIC_AUTH_ENABLED', false),
    'gotenberg_basic_auth_username' => env('GOTENBERG_BASIC_AUTH_USERNAME', false),
    'gotenberg_basic_auth_password' => env('GOTENBERG_BASIC_AUTH_PASSWORD', false),
    'alert_banner_on' => env('ALERT_BANNER_ON', false),

    'user_guide_url' => env('USER_GUIDE_URL', 'https://support.leadershipacademy.nhs.uk/article/74-certificant-user-guide'),
    'contact_us_url' => env('CONTACT_US_URL', 'https://www.leadershipacademy.nhs.uk/contact-us/'),
    'corporate_accessibility_url' => env('CORPORATE_ACCESSIBILITY_URL', 'https://www.leadershipacademy.nhs.uk/accessibility/'),
    'corporate_tac_url' => env('CORPORATE_TAC_URL', 'https://www.leadershipacademy.nhs.uk/terms-and-conditions/'),
    'corporate_privacy_url' => env('CORPORATE_PRIVACY_URL', 'https://www.leadershipacademy.nhs.uk/privacy/'),
    'corporate_cookies_url' => env('CORPORATE_COOKIES_URL', 'https://www.leadershipacademy.nhs.uk/how-we-use-our-cookies/'),
    'corporate_contact_url' => env('CORPORATE_CONTACT_URL', 'https://www.leadershipacademy.nhs.uk/contact-us/'),
];

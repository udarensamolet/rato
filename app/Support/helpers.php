<?php

use App\Models\Setting;
use App\Support\BusinessProfile;

if (! function_exists('setting')) {
    /**
     * Read a public site setting managed from the admin panel.
     *
     * Returns the default when the key is missing, blank, or the settings
     * table does not exist yet (fresh install before migrating).
     */
    function setting(string $key, ?string $default = null): ?string
    {
        try {
            return Setting::get($key, $default);
        } catch (Throwable) {
            return $default;
        }
    }
}

if (! function_exists('business')) {
    /**
     * The shop's identity — address, hours, socials, FAQ.
     *
     * Resolved from the container so it is a single instance per request and
     * can be swapped in tests.
     */
    function business(): BusinessProfile
    {
        return app(BusinessProfile::class);
    }
}

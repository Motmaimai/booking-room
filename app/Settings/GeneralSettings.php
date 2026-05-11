<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    public string $site_name;

    public string $site_email;

    public string $site_phone;

    public string $site_contact;

    public string $site_address;

    public ?array $logo;

    public string $slogan;

    public string $google_map;

    public string $site_facebook;

    public string $site_twitter;

    public string $site_instagram;

    public string $site_pinterest;

    public string $rate_adults;

    public string $rate_children;

    public string $rate_dollar;

    public ?array $frequently;

    public ?array $terms_conditions;

    public string $meta_title;

    public string $meta_description;

    public string $meta_keywords;

    public static function group(): string
    {
        return 'general';
    }
}

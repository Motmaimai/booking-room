<?php
use App\Models\Room;
use App\Settings\GeneralSettings;

if (!function_exists('settings')) {
    function settings()
    {
        return app(GeneralSettings::class);
    }
}

if (!function_exists('generate_toc')) {
    function generate_toc($html)
    {
        preg_match_all('/<h([2-3])>(.*?)<\/h[2-3]>/', $html, $matches);

        $toc = [];

        foreach ($matches[2] as $index => $title) {
            $id = \Illuminate\Support\Str::slug($title);

            $toc[] = [
                'id' => $id,
                'title' => $title,
                'level' => $matches[1][$index],
            ];
        }

        return $toc;
    }
}

if (!function_exists('image_upload_attributes')) {
    /** Attributes that let resources/js/media/prepare-images.js shrink photos before upload. */
    function image_upload_attributes(string $profile): string
    {
        if (!config('image.browser_checkin_optimization')) {
            return '';
        }

        $settings = config("image.profiles.$profile");

        return sprintf('data-image-edge="%d" data-image-max="%d"', $settings['edge'], $settings['kib'] * 1024);
    }
}

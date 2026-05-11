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

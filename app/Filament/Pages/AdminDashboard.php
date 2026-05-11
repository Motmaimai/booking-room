<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;


class AdminDashboard extends Page
{
    protected string $view = 'filament.pages.admin-dashboard';

    public function getHeaderWidgets(): array
    {
        return [
        ];
    }

    public function getFooterWidgets(): array
    {
        return [
        ];
    }

    public function getColumns(): int | array
    {
        return [
            'md' => 2,
            'xl' => 3,
        ];
    }
}

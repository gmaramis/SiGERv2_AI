<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class SettingCard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'filament.pages.setting-card';

    protected static bool $shouldRegisterNavigation = false;
}

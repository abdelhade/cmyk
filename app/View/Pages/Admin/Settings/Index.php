<?php

namespace App\View\Pages\Admin\Settings;

use App\View\Page;
use Illuminate\Contracts\View\View;

class Index extends Page
{
    /**
     * @param  array{app_name: mixed, locale: mixed, timezone: mixed}  $settings
     */
    public function __construct(
        public array $settings,
    ) {}

    public function render(): View
    {
        return view('pages.admin.settings.index');
    }
}

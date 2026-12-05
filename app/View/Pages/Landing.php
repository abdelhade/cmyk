<?php

namespace App\View\Pages;

use App\View\Page;
use Illuminate\Contracts\View\View;

class Landing extends Page
{
    public function render(): View
    {
        return view('pages.landing');
    }
}

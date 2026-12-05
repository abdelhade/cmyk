<?php

namespace App\View\Pages\Auth;

use App\View\Page;
use Illuminate\Contracts\View\View;

class Login extends Page
{
    public function render(): View
    {
        return view('pages.auth.login');
    }
}

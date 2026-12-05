<?php

namespace App\View\Pages\Admin\Users;

use App\Models\User;
use App\View\Page;
use Illuminate\Contracts\View\View;

class Edit extends Page
{
    public function __construct(
        public User $user,
    ) {}

    public function render(): View
    {
        return view('pages.admin.users.edit');
    }
}

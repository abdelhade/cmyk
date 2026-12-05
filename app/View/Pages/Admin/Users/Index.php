<?php

namespace App\View\Pages\Admin\Users;

use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class Index extends Page
{
    use BuildsSortUrls;

    /**
     * @param  Collection<int, \App\Models\User>  $users
     * @param  array{q: string, status: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public Collection $users,
        public array $filters,
    ) {}

    public function render(): View
    {
        return view('pages.admin.users.index');
    }

    protected function indexRoute(): string
    {
        return 'admin.users.index';
    }
}

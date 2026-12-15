<?php

namespace App\View\Pages\Admin\Users;

use App\Models\User;
use App\View\Concerns\BuildsSortUrls;
use App\View\Page;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;

class Index extends Page
{
    use BuildsSortUrls;

    /**
     * @param  LengthAwarePaginator<int, User>  $users
     * @param  array{q: string, status: string, sort: string, dir: string}  $filters
     */
    public function __construct(
        public LengthAwarePaginator $users,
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

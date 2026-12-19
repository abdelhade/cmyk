<?php

namespace App\View\Components\Admin\Items;

use App\Models\ItemGroup;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class GroupForm extends Component
{
    public bool $isEdit;

    /**
     * @param  Collection<int, ItemGroup>  $groups
     * @param  Collection<int, \App\Models\ActivityType>  $activityTypes
     */
    public function __construct(
        public Collection $groups,
        public ?ItemGroup $group = null,
        public Collection $activityTypes = new Collection,
    ) {
        $this->isEdit = $group !== null;
    }

    public function render(): View
    {
        return view('components.admin.items.group-form');
    }
}

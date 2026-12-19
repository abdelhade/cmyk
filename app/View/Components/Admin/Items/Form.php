<?php

namespace App\View\Components\Admin\Items;

use App\Models\Item;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class Form extends Component
{
    public bool $isEdit;

    /**
     * @param  Collection<int, \App\Models\ItemGroup>  $groups
     * @param  Collection<int, \App\Models\ActivityType>  $activityTypes
     */
    public function __construct(
        public Collection $groups,
        public ?Item $item = null,
        public Collection $activityTypes = new Collection,
    ) {
        $this->isEdit = $item !== null;
    }

    public function render(): View
    {
        return view('components.admin.items.form');
    }
}

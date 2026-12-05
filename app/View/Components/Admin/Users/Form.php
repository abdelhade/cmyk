<?php

namespace App\View\Components\Admin\Users;

use App\Models\User;
use App\Support\AdminPermissions;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Form extends Component
{
    public bool $isEdit;

    /**
     * @var list<string>
     */
    public array $selectedPermissions;

    public function __construct(
        public ?User $user = null,
    ) {
        $this->isEdit = $user !== null;
        $this->selectedPermissions = old('permissions', $user?->permissions ?? AdminPermissions::allKeys());
        if (! is_array($this->selectedPermissions)) {
            $this->selectedPermissions = [];
        }
    }

    public function render(): View
    {
        return view('components.admin.users.form', [
            'screens' => AdminPermissions::SCREENS,
            'actions' => AdminPermissions::ACTIONS,
            'customs' => AdminPermissions::customs(),
        ]);
    }

    public function isChecked(string $key): bool
    {
        return in_array($key, $this->selectedPermissions, true);
    }
}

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
        $roles = array_intersect_key(User::ROLE_LABELS, array_flip(User::STAFF_ROLES));

        return view('components.admin.users.form', [
            'screens' => AdminPermissions::SCREENS,
            'actions' => AdminPermissions::ACTIONS,
            'customs' => AdminPermissions::customs(),
            'roles' => $roles,
            'selectedRole' => (string) old('role', $this->user?->role ?? 'staff'),
        ]);
    }

    public function isChecked(string $key): bool
    {
        return in_array($key, $this->selectedPermissions, true);
    }
}

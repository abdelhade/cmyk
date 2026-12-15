<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AdminPermissions;
use App\View\Pages\Admin\Users\Create;
use App\View\Pages\Admin\Users\Edit;
use App\View\Pages\Admin\Users\Index;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const SORTABLE = ['name', 'username', 'role', 'created_at'];

    public function index(Request $request): Index
    {
        $sort = in_array($request->query('sort'), self::SORTABLE, true)
            ? $request->query('sort')
            : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $users = User::query()
            ->where('role', '!=', 'customer')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', $q)
                        ->orWhere('username', 'like', $q)
                        ->orWhere('email', 'like', $q);
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                if ($request->string('status') === 'active') {
                    $query->where('is_active', true);
                } elseif ($request->string('status') === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        return new Index(
            users: $users,
            filters: [
                'q' => $request->string('q')->toString(),
                'status' => $request->string('status')->toString(),
                'sort' => $sort,
                'dir' => $dir,
            ],
        );
    }

    public function create(): Create
    {
        return new Create;
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'role' => $data['role'] ?? 'staff',
            'permissions' => $data['permissions'],
            'password' => Hash::make($data['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'تم إنشاء المستخدم بنجاح.');
    }

    public function edit(User $user): Edit
    {
        abort_if($user->role === 'customer', 404);

        return new Edit(user: $user);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === 'customer', 404);

        $data = $this->validated($request, $user);

        if ($user->id === $request->user()->id && ! $request->boolean('is_active', true)) {
            return back()->with('error', 'لا يمكنك تعطيل حسابك الحالي.')->withInput();
        }

        if ($user->id === $request->user()->id && ! in_array('users.view', $data['permissions'], true)) {
            return back()->with('error', 'لا يمكنك إزالة صلاحية عرض المستخدمين عن حسابك الحالي.')->withInput();
        }

        if ($user->id === $request->user()->id && $user->isAdmin() && ($data['role'] ?? $user->role) !== 'admin') {
            return back()->with('error', 'لا يمكنك تغيير دورك الإداري عن حسابك الحالي.')->withInput();
        }

        $user->fill([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'role' => $data['role'] ?? $user->role,
            'permissions' => $data['permissions'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'تم تحديث بيانات المستخدم.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'لا يمكنك حذف حسابك الحالي.');
        }

        $user->customer?->update(['user_id' => null]);
        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'تم حذف المستخدم.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $allowed = AdminPermissions::allKeys();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:100',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user?->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
            ],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:6'],
            'role' => ['nullable', 'string', Rule::in(User::STAFF_ROLES)],
            'is_active' => ['nullable', 'boolean'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($allowed)],
        ], [
            'username.unique' => 'اسم المستخدم مستخدم مسبقاً.',
            'email.unique' => 'البريد الإلكتروني مستخدم مسبقاً.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 6 أحرف.',
        ]);

        $data['permissions'] = array_values(array_unique($data['permissions'] ?? []));

        return $data;
    }
}

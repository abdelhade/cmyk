<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    private const SORTABLE = ['name', 'username', 'email', 'role', 'is_active', 'created_at'];

    public function index(Request $request): View
    {
        $sort = in_array($request->query('sort'), self::SORTABLE, true)
            ? $request->query('sort')
            : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $users = User::query()
            ->with('customer:id,user_id,name')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', $q)
                        ->orWhere('username', 'like', $q)
                        ->orWhere('email', 'like', $q);
                });
            })
            ->when($request->filled('role'), fn ($query) => $query->where('role', $request->string('role')))
            ->when($request->filled('status'), function ($query) use ($request) {
                if ($request->string('status') === 'active') {
                    $query->where('is_active', true);
                } elseif ($request->string('status') === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->get();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => $this->roleOptions(),
            'filters' => [
                'q' => $request->string('q')->toString(),
                'role' => $request->string('role')->toString(),
                'status' => $request->string('status')->toString(),
                'sort' => $sort,
                'dir' => $dir,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => $this->roleOptions(),
            'user' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        User::create([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'تم إنشاء المستخدم بنجاح.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'roles' => $this->roleOptions(),
            'user' => $user->loadMissing('customer:id,user_id,name'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if ($user->id === $request->user()->id && ! $request->boolean('is_active', true)) {
            return back()->with('error', 'لا يمكنك تعطيل حسابك الحالي.')->withInput();
        }

        if ($user->id === $request->user()->id && $data['role'] !== 'admin') {
            return back()->with('error', 'لا يمكنك تغيير دور حسابك الحالي عن مدير النظام.')->withInput();
        }

        $user->fill([
            'name' => $data['name'],
            'username' => $data['username'],
            'email' => $data['email'],
            'role' => $data['role'],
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

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        $roles = array_keys($this->roleOptions());

        return $request->validate([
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
            'role' => ['required', Rule::in($roles)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:6'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'username.unique' => 'اسم المستخدم مستخدم مسبقاً.',
            'email.unique' => 'البريد الإلكتروني مستخدم مسبقاً.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 6 أحرف.',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function roleOptions(): array
    {
        return [
            'admin' => 'مدير النظام / المطبعة',
            'sales' => 'المبيعات / خدمة العملاء',
            'design' => 'التصميم وما قبل الطباعة',
            'production' => 'مدير الإنتاج',
            'inventory' => 'المخازن والمشتريات',
            'accounting' => 'الحسابات',
            'customer' => 'عميل (بوابة العملاء)',
        ];
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerCategory;
use App\View\Pages\Admin\CustomerCategories\Create;
use App\View\Pages\Admin\CustomerCategories\Edit;
use App\View\Pages\Admin\CustomerCategories\Index;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerCategoryController extends Controller
{
    private const SORTABLE = ['name', 'customers_count', 'created_at'];

    public function index(Request $request): Index
    {
        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';

        $categories = CustomerCategory::query()
            ->withCount('customers')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = '%'.$request->string('q')->trim().'%';
                $query->where('name', 'like', $q);
            })
            ->orderBy($sort, $dir)
            ->orderBy('id')
            ->get();

        return new Index(
            categories: $categories,
            filters: [
                'q' => $request->string('q')->toString(),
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
        CustomerCategory::create($data);

        return redirect()
            ->route('admin.customer-categories.index')
            ->with('success', 'تمت إضافة فئة العملاء بنجاح.');
    }

    public function edit(CustomerCategory $customerCategory): Edit
    {
        return new Edit(category: $customerCategory);
    }

    public function update(Request $request, CustomerCategory $customerCategory): RedirectResponse
    {
        $data = $this->validated($request, $customerCategory);
        $customerCategory->update($data);
        $customerCategory->customers()->update(['classification' => $customerCategory->name]);

        return redirect()
            ->route('admin.customer-categories.index')
            ->with('success', 'تم تحديث فئة العملاء.');
    }

    /**
     * @return array{name: string}
     */
    private function validated(Request $request, ?CustomerCategory $category = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('customer_categories', 'name')->ignore($category?->id),
            ],
        ], [
            'name.unique' => 'هذه الفئة موجودة مسبقاً.',
        ]);
    }
}

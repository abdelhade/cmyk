<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityType;
use App\Models\Customer;
use App\Models\CustomerCategory;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\Supplier;
use App\Services\AccountingService;
use App\Services\PricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QuickCreateController extends Controller
{
    public function meta(): JsonResponse
    {
        return response()->json([
            'account_types' => AccountingController::ACCOUNT_TYPES,
            'item_groups' => ItemGroup::query()
                ->with('parent:id,name')
                ->orderBy('parent_id')
                ->orderBy('name')
                ->get(['id', 'name', 'parent_id'])
                ->map(fn (ItemGroup $g) => [
                    'id' => $g->id,
                    'name' => ($g->parent ? $g->parent->name.' ← ' : '').$g->name,
                ]),
            'customer_categories' => CustomerCategory::query()
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (CustomerCategory $c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                ]),
        ]);
    }

    public function storeCustomerCategory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:customer_categories,name'],
        ], [
            'name.unique' => 'هذه الفئة موجودة مسبقاً.',
        ]);

        $category = CustomerCategory::create($data);

        return response()->json([
            'ok' => true,
            'message' => 'تم إنشاء فئة العملاء بنجاح.',
            'option' => [
                'id' => $category->id,
                'text' => $category->name,
                'entity' => 'customer_category',
            ],
        ]);
    }

    public function storeAccount(Request $request, AccountingService $accounting): JsonResponse
    {
        $types = array_keys(AccountingController::ACCOUNT_TYPES);

        $data = $request->validate([
            'type' => ['required', Rule::in($types)],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'classification' => ['nullable', 'string', 'max:100'],
            'customer_category_id' => ['nullable', 'exists:customer_categories,id'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
        ]);

        $type = $data['type'];
        $parent = $accounting->parentAccountForType($type);

        $result = DB::transaction(function () use ($accounting, $parent, $type, $data) {
            if ($type === 'customer') {
                $category = CustomerCategory::customerPayload(
                    isset($data['customer_category_id']) ? (int) $data['customer_category_id'] : null
                );
                $customer = Customer::create([
                    'name' => $data['name'],
                    'phone' => $data['phone'] ?? null,
                    'address' => $data['address'] ?? null,
                    'customer_category_id' => $category['customer_category_id'],
                    'classification' => $category['classification'],
                    'credit_limit' => $data['credit_limit'] ?? 0,
                    'payment_terms' => '50% مقدم',
                    'price_list_name' => $category['classification'] ?: 'قياسي',
                    'opening_balance' => 0,
                ]);
                $account = $accounting->ensureCustomerAccount($customer);

                return [
                    'id' => $account?->id ?? $customer->id,
                    'text' => $account
                        ? $account->code.' — '.$account->name
                        : $customer->name,
                    'entity' => 'account',
                    'customer_id' => $customer->id,
                ];
            }

            if ($type === 'supplier') {
                $supplier = Supplier::create([
                    'name' => $data['name'],
                    'phone' => $data['phone'] ?? null,
                    'specialty' => $data['classification'] ?? null,
                    'type' => 'material',
                    'opening_balance' => 0,
                ]);
                $account = $accounting->ensureSupplierAccount($supplier);

                return [
                    'id' => $account?->id ?? $supplier->id,
                    'text' => $account
                        ? $account->code.' — '.$account->name
                        : $supplier->name,
                    'entity' => 'account',
                    'supplier_id' => $supplier->id,
                ];
            }

            $account = $accounting->createChildAccount($parent, $data['name'], $type, false);

            return [
                'id' => $account->id,
                'text' => $account->code.' — '.$account->name,
                'entity' => 'account',
            ];
        });

        return response()->json([
            'ok' => true,
            'message' => 'تم إنشاء الحساب بنجاح.',
            'option' => $result,
        ]);
    }

    public function storeSupplier(Request $request, AccountingService $accounting): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:material,outsource'],
            'phone' => ['nullable', 'string', 'max:50'],
            'specialty' => ['nullable', 'string', 'max:255'],
        ]);

        $supplier = DB::transaction(function () use ($data, $accounting) {
            $supplier = Supplier::create([
                ...$data,
                'opening_balance' => 0,
            ]);
            $accounting->ensureSupplierAccount($supplier);

            return $supplier;
        });

        return response()->json([
            'ok' => true,
            'message' => 'تم إنشاء المورد بنجاح.',
            'option' => [
                'id' => $supplier->id,
                'text' => $supplier->name,
                'entity' => 'supplier',
            ],
        ]);
    }

    public function storeCustomer(Request $request, AccountingService $accounting): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'customer_category_id' => ['nullable', 'exists:customer_categories,id'],
            'credit_limit' => ['required', 'numeric', 'min:0'],
        ]);

        $customer = DB::transaction(function () use ($data, $accounting) {
            $category = CustomerCategory::customerPayload(
                isset($data['customer_category_id']) ? (int) $data['customer_category_id'] : null
            );
            $customer = Customer::create([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'customer_category_id' => $category['customer_category_id'],
                'classification' => $category['classification'],
                'credit_limit' => $data['credit_limit'],
                'payment_terms' => '50% مقدم',
                'price_list_name' => $category['classification'] ?: 'قياسي',
                'opening_balance' => 0,
            ]);
            $accounting->ensureCustomerAccount($customer);

            return $customer;
        });

        return response()->json([
            'ok' => true,
            'message' => 'تم إنشاء العميل بنجاح.',
            'option' => [
                'id' => $customer->id,
                'text' => $customer->name,
                'entity' => 'customer',
            ],
        ]);
    }

    public function storeItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'item_group_id' => ['required', 'exists:item_groups,id'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'activity_type' => ['nullable', Rule::in(ActivityType::allowedOrderSlugs())],
        ]);

        $group = ItemGroup::find($data['item_group_id']);
        $activity = $data['activity_type'] ?? $group?->activity_type ?? 'offset';
        $activityTypeId = ActivityType::where('slug', $activity)->value('id') ?? $group?->activity_type_id;

        $item = Item::create([
            'item_group_id' => $data['item_group_id'],
            'activity_type_id' => $activityTypeId,
            'name' => $data['name'],
            'activity_type' => $activity,
            'pricing_mode' => 'fixed',
            'base_price' => $data['base_price'],
            'default_wastage_percent' => PricingService::defaultWastageForActivity($activity),
            'is_active' => true,
            'stock_qty' => 0,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'تم إنشاء الصنف بنجاح.',
            'option' => [
                'id' => $item->id,
                'text' => $item->name.' (مخزون: 0.000)',
                'entity' => 'item',
                'base_price' => (float) $item->base_price,
            ],
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\ActivityType;
use App\Models\Customer;
use App\Models\Item;
use App\Models\ItemGroup;
use App\Models\JournalEntry;
use App\Models\Order;
use App\Models\OrderChangeRequest;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Services\AccountingService;
use App\Services\DashboardStatsService;
use App\Services\OrderWorkflowService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class ServicesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_order_sequence_does_not_collide_after_deletion_and_effective_total_handles_eager_loading(): void
    {
        $workflow = app(OrderWorkflowService::class);
        $customer = Customer::firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();

        $first = $workflow->createOrder($customer, $admin, [
            'title' => 'أمر أول',
            'activity_type' => 'offset',
            'quantity' => 500,
            'estimated_price' => 1000,
        ]);
        $second = $workflow->createOrder($customer, $admin, [
            'title' => 'أمر ثاني',
            'activity_type' => 'offset',
            'quantity' => 500,
            'estimated_price' => 1000,
        ]);

        $this->assertSame('ORD-2086', $first->order_number);
        $this->assertSame('ORD-2087', $second->order_number);

        $second->delete();

        $third = $workflow->createOrder($customer, $admin, [
            'title' => 'أمر ثالث',
            'activity_type' => 'offset',
            'quantity' => 500,
            'estimated_price' => 1000,
        ]);

        $this->assertSame('ORD-2088', $third->order_number);

        OrderChangeRequest::create([
            'order_id' => $first->id,
            'description' => 'تعديل معتمد',
            'extra_cost' => 250,
            'status' => 'approved',
        ]);
        OrderChangeRequest::create([
            'order_id' => $first->id,
            'description' => 'تعديل معلق',
            'extra_cost' => 999,
            'status' => 'pending',
        ]);

        $freshWithoutRelation = Order::findOrFail($first->id);
        $this->assertSame(1250.0, $freshWithoutRelation->effectiveTotal());

        $freshWithRelation = Order::with('changeRequests')->findOrFail($first->id);
        $this->assertSame(1250.0, $freshWithRelation->effectiveTotal());
    }

    public function test_workflow_rejects_invalid_stage_jumps_and_out_of_stage_proof_approval(): void
    {
        $workflow = app(OrderWorkflowService::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $order = Order::where('order_number', 'ORD-2085')->firstOrFail(); // stage 2

        $this->expectException(InvalidArgumentException::class);
        $workflow->transition($order, 5, $admin);
    }

    public function test_workflow_rejects_proof_approval_outside_stage_4(): void
    {
        $workflow = app(OrderWorkflowService::class);
        $admin = User::where('username', 'admin')->firstOrFail();
        $order = Order::where('order_number', 'ORD-2085')->firstOrFail(); // stage 2

        $this->expectException(InvalidArgumentException::class);
        $workflow->approveProof($order, $admin);
    }

    public function test_accounting_rejects_unbalanced_or_zero_journal_entries_and_keeps_sequence_safe(): void
    {
        $accounting = app(AccountingService::class);
        $cash = Account::where('code', '110101')->firstOrFail();
        $expense = Account::where('code', '5103')->firstOrFail();

        try {
            $accounting->createJournalEntry('قيد غير متوازن', [
                ['account_id' => $expense->id, 'debit' => 500, 'credit' => 0],
                ['account_id' => $cash->id, 'debit' => 0, 'credit' => 400],
            ]);
            $this->fail('Expected InvalidArgumentException for unbalanced entry');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('متوازناً', $e->getMessage());
        }

        try {
            $accounting->createJournalEntry('قيد صفري', [
                ['account_id' => $expense->id, 'debit' => 0, 'credit' => 0],
                ['account_id' => $cash->id, 'debit' => 0, 'credit' => 0],
            ]);
            $this->fail('Expected InvalidArgumentException for zero entry');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('متوازناً', $e->getMessage());
        }

        $e1 = $accounting->createJournalEntry('قيد 1', [
            ['account_id' => $expense->id, 'debit' => 100, 'credit' => 0],
            ['account_id' => $cash->id, 'debit' => 0, 'credit' => 100],
        ], null, null, '2026-12-15');

        $e2 = $accounting->createJournalEntry('قيد 2', [
            ['account_id' => $expense->id, 'debit' => 200, 'credit' => 0],
            ['account_id' => $cash->id, 'debit' => 0, 'credit' => 200],
        ], null, null, '2026-12-15');

        $n1 = (int) substr($e1->entry_number, -4);
        $n2 = (int) substr($e2->entry_number, -4);
        $this->assertSame($n1 + 1, $n2);

        JournalEntry::whereKey($e2->id)->delete();

        $e3 = $accounting->createJournalEntry('قيد 3', [
            ['account_id' => $expense->id, 'debit' => 50, 'credit' => 0],
            ['account_id' => $cash->id, 'debit' => 0, 'credit' => 50],
        ], null, null, '2026-12-15');

        $this->assertSame('JE-2026-'.str_pad((string) ($n2 + 1), 4, '0', STR_PAD_LEFT), $e3->entry_number);
    }

    public function test_dashboard_stats_kanban_and_reports_render_accurately(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.kanban'))->assertOk();
        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk();

        $stats = app(DashboardStatsService::class)->build('30d', app(OrderWorkflowService::class));

        $this->assertSame('30d', $stats['period']);
        $this->assertCount(8, $stats['kpis']);
        $this->assertCount(12, $stats['financeKpis']);
        $this->assertTrue($stats['blockedOrders']->contains('order_number', 'ORD-2082'));
        $this->assertNotEmpty($stats['topCustomers']);
        $this->assertGreaterThanOrEqual($stats['topCustomers'][1]['balance'] ?? 0, $stats['topCustomers'][0]['balance']);
    }

    public function test_view_only_permissions_cannot_perform_mutations_and_order_store_validates_specs_and_file_type(): void
    {
        Storage::fake('public');

        $viewer = User::create([
            'name' => 'مراقب فقط',
            'username' => 'viewer',
            'email' => 'viewer@cmyk.local',
            'role' => 'staff',
            'permissions' => ['orders.view', 'purchase_orders.view', 'customers.view'],
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $order = Order::where('order_number', 'ORD-2085')->firstOrFail();
        $po = PurchaseOrder::firstOrFail();
        $customer = Customer::firstOrFail();
        $supplier = Supplier::where('type', 'outsource')->firstOrFail();

        $this->actingAs($viewer)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($viewer)->get(route('admin.kanban'))->assertOk();

        $this->actingAs($viewer)->post(route('admin.orders.pricing', $order), [
            'final_price' => 9999,
            'required_down_payment' => 0,
        ])->assertForbidden();

        $this->actingAs($viewer)->post(route('admin.orders.payments', $order), [
            'amount' => 100,
        ])->assertForbidden();

        $this->actingAs($viewer)->post(route('admin.orders.transition', $order), [
            'target_stage' => 3,
        ])->assertForbidden();

        $this->actingAs($viewer)->post(route('admin.orders.outsource', $order), [
            'supplier_id' => $supplier->id,
            'task_name' => 'قص',
            'cost' => 100,
        ])->assertForbidden();

        $this->actingAs($viewer)->post(route('admin.po.advance', $po))->assertForbidden();

        $this->actingAs($viewer)->post(route('admin.customers.ledger.store', $customer), [
            'entry_type' => 'receipt',
            'amount' => 100,
        ])->assertForbidden();

        $admin = User::where('username', 'admin')->firstOrFail();

        // Disallowed executable upload is rejected
        $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_id' => $customer->id,
            'title' => 'طلب ملف غير مسموح',
            'activity_type' => 'offset',
            'quantity' => 100,
            'design_file' => UploadedFile::fake()->create('exploit.php', 10),
        ])->assertSessionHasErrors('design_file');

        // specs_summary is validated and saved in attributes_json
        $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_id' => $customer->id,
            'title' => 'طلب بمواصفات ملخصة',
            'activity_type' => 'offset',
            'quantity' => 100,
            'specs_summary' => 'وجهين سلوفان مط',
        ])->assertRedirect();

        $created = Order::where('title', 'طلب بمواصفات ملخصة')->firstOrFail();
        $this->assertSame('وجهين سلوفان مط', $created->attributes_json['تفاصيل النشاط'] ?? null);
    }

    public function test_pricing_and_change_requests_are_locked_after_production_and_invoicing(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $inProdOrder = Order::where('order_number', 'ORD-2079')->firstOrFail(); // stage 6, specs_locked = true
        $originalFinalPrice = (float) $inProdOrder->final_price;

        $this->actingAs($admin)->post(route('admin.orders.pricing', $inProdOrder), [
            'final_price' => $originalFinalPrice + 500,
            'required_down_payment' => 0,
        ])->assertSessionHas('error');

        $this->assertSame($originalFinalPrice, (float) $inProdOrder->fresh()->final_price);

        $cr = OrderChangeRequest::create([
            'order_id' => $inProdOrder->id,
            'description' => 'تغليف إضافي',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('admin.orders.change-requests.handle', [$inProdOrder, $cr]), [
            'status' => 'approved',
            'extra_cost' => 150,
        ])->assertSessionHas('success');

        // Re-processing an already approved change request is blocked
        $this->actingAs($admin)->post(route('admin.orders.change-requests.handle', [$inProdOrder, $cr]), [
            'status' => 'rejected',
            'extra_cost' => 0,
        ])->assertSessionHas('error');
        $this->assertSame('approved', $cr->fresh()->status);

        // Advance to stage 9 (invoiced)
        $this->actingAs($admin)->post(route('admin.orders.transition', $inProdOrder), ['target_stage' => 7]);
        $this->actingAs($admin)->post(route('admin.orders.transition', $inProdOrder), ['target_stage' => 8]);
        $this->actingAs($admin)->post(route('admin.orders.transition', $inProdOrder), ['target_stage' => 9]);

        $pendingAfterInvoice = OrderChangeRequest::create([
            'order_id' => $inProdOrder->id,
            'description' => 'تعديل بعد الفوترة',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->post(route('admin.orders.change-requests.handle', [$inProdOrder, $pendingAfterInvoice]), [
            'status' => 'approved',
            'extra_cost' => 200,
        ])->assertSessionHas('error');

        $this->actingAs($admin)->post(route('admin.orders.pricing', $inProdOrder), [
            'final_price' => $originalFinalPrice,
            'required_down_payment' => 0,
            'wastage_percent' => 10,
        ])->assertSessionHas('error');
    }

    public function test_paginated_admin_lists_user_roles_and_purchase_invoice_flow(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.accounts.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.customers.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.suppliers.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.po.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();

        // Create user with explicit role
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'محاسب المطبعة',
            'username' => 'acc_user',
            'email' => 'acc@cmyk.local',
            'password' => 'secret123',
            'role' => 'accounting',
            'is_active' => '1',
            'permissions' => ['dashboard.view', 'accounts.view'],
        ])->assertRedirect(route('admin.users.index'));

        $createdUser = User::where('username', 'acc_user')->firstOrFail();
        $this->assertSame('accounting', $createdUser->role);
        $this->assertSame('الحسابات', $createdUser->roleLabel());

        // Self-demotion is blocked
        $this->actingAs($admin)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => $admin->email,
            'role' => 'sales',
            'is_active' => '1',
            'permissions' => ['users.view'],
        ])->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role);

        // Purchase invoice increments stock and generates PI- sequence
        $supplier = Supplier::where('type', 'material')->firstOrFail();
        $item = Item::firstOrFail();
        $stockBefore = (float) $item->stock_qty;

        $this->actingAs($admin)->post(route('admin.purchase-invoices.store'), [
            'supplier_id' => $supplier->id,
            'invoiced_at' => '2026-12-15',
            'paid_amount' => 500,
            'lines' => [
                [
                    'item_id' => $item->id,
                    'quantity' => 10,
                    'unit_price' => 100,
                ],
            ],
        ])->assertRedirect(route('admin.purchase-invoices.index'));

        $this->assertSame($stockBefore + 10, (float) $item->fresh()->stock_qty);
        $this->assertDatabaseHas('purchase_orders', [
            'supplier_id' => $supplier->id,
            'po_number' => 'PI-2026-0001',
            'total_amount' => 1000,
            'paid_amount' => 500,
            'status' => 'invoiced',
        ]);
    }

    public function test_settings_persistence_public_statement_token_credit_blocked_proof_and_dynamic_activities(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        // Settings persist in DB and render in settings page + statement print
        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'company_name' => 'مطبعة الإبداع الحديثة',
            'company_phone' => '01055556666',
            'company_address' => 'القاهرة — مدينة نصر',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('settings', ['key' => 'company_name', 'value' => 'مطبعة الإبداع الحديثة']);
        $this->actingAs($admin)->get(route('admin.settings.index'))
            ->assertOk()
            ->assertSee('مطبعة الإبداع الحديثة')
            ->assertSee('01055556666');

        $customer = Customer::firstOrFail();
        $this->actingAs($admin)->get(route('admin.customers.statement.print', $customer))
            ->assertOk()
            ->assertSee('مطبعة الإبداع الحديثة');

        // Public statement link generation & viewing (dual HMAC hashes: code + id)
        $cashAccount = Account::where('code', '110101')->firstOrFail();
        $resp = $this->actingAs($admin)->postJson(route('admin.accounts.statement.link', $cashAccount))
            ->assertOk()
            ->assertJsonStructure(['url']);

        $publicUrl = $resp->json('url');
        $this->assertMatchesRegularExpression('#/statement/[0-9a-f]{64}/[0-9a-f]{64}$#', $publicUrl);
        $this->get($publicUrl)->assertOk()->assertSee($cashAccount->name);
        $this->get('/statement/invalid-token-xyz')->assertNotFound();

        // Plain unsalted sha256(code)/sha256(id) and tampered pairs must fail
        $plainCodeHash = hash('sha256', $cashAccount->code);
        $plainIdHash = hash('sha256', (string) $cashAccount->id);
        $this->get("/statement/{$plainCodeHash}/{$plainIdHash}")->assertNotFound();

        $otherAccount = Account::where('code', '!=', $cashAccount->code)->where('is_group', false)->firstOrFail();
        $this->get("/statement/{$cashAccount->statementCodeHash()}/{$otherAccount->statementIdHash()}")->assertNotFound();
        $this->get("/statement/{$otherAccount->statementCodeHash()}/{$cashAccount->statementIdHash()}")->assertNotFound();

        // Legacy single-token link remains valid until token rotation
        $legacyToken = $cashAccount->fresh()->statement_token;
        $this->get("/statement/{$legacyToken}")->assertOk()->assertSee($cashAccount->name);

        // Rotating statement_token invalidates previous dual-hash URL
        $cashAccount->update(['statement_token' => bin2hex(random_bytes(24))]);
        $this->get($publicUrl)->assertNotFound();

        // Proof approval when customer is over credit limit keeps order at stage 4 with approved proof
        $blockedOrder = Order::where('order_number', 'ORD-2082')->firstOrFail();
        $blockedOrder->update(['proof_status' => 'pending']);

        $approvedBlocked = app(OrderWorkflowService::class)->approveProof($blockedOrder->fresh(), $admin, 'اعتماد البروفة');
        $this->assertSame(4, (int) $approvedBlocked->stage);
        $this->assertSame('approved', $approvedBlocked->proof_status);

        // Dynamic ActivityType works in order creation and activityLabel()
        $activity = ActivityType::create([
            'name' => 'طباعة UV',
            'slug' => 'uv_print',
            'is_active' => true,
            'sort_order' => 10,
        ]);

        $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_id' => $customer->id,
            'title' => 'أمر طباعة UV',
            'activity_type' => $activity->slug,
            'quantity' => 10,
            'estimated_price' => 500,
        ])->assertRedirect();

        $uvOrder = Order::where('title', 'أمر طباعة UV')->firstOrFail();
        $this->assertSame('طباعة UV', $uvOrder->activityLabel());
    }

    public function test_login_route_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('login.attempt'), [
                'username' => 'admin',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('username');
        }

        $this->post(route('login.attempt'), [
            'username' => 'admin',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_job_ticket_sales_invoice_print_and_order_material_issues(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $order = Order::where('order_number', 'ORD-2079')->firstOrFail(); // stage 6, final_price 700, outsource 180
        $item = Item::firstOrFail();
        $item->update(['stock_qty' => 20, 'base_price' => 15]);

        // View-only user cannot issue materials
        $viewer = User::create([
            'name' => 'مشاهد',
            'username' => 'mat_viewer',
            'email' => 'mat_viewer@cmyk.local',
            'role' => 'staff',
            'permissions' => ['orders.view'],
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->actingAs($viewer)->post(route('admin.orders.materials', $order), [
            'item_id' => $item->id,
            'quantity' => 2,
        ])->assertForbidden();

        // Insufficient stock is rejected without modifying stock_qty
        $this->actingAs($admin)->post(route('admin.orders.materials', $order), [
            'item_id' => $item->id,
            'quantity' => 50,
        ])->assertSessionHas('error');
        $this->assertSame(20.0, (float) $item->fresh()->stock_qty);

        // Valid material issue deducts stock and computes profit
        $this->actingAs($admin)->post(route('admin.orders.materials', $order), [
            'item_id' => $item->id,
            'quantity' => 4,
            'notes' => 'تشغيل مبدئي',
        ])->assertSessionHas('success');

        $this->assertSame(16.0, (float) $item->fresh()->stock_qty);
        $order->refresh();
        $this->assertSame(60.0, $order->materialCostTotal());
        $this->assertSame(180.0, $order->outsourceCostTotal());
        $this->assertSame(460.0, $order->estimatedProfit()); // 700 - 60 - 180

        // Order show renders material modal & costing summary
        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('خامات التشغيل والتكلفة')
            ->assertSee($item->name);

        // Job Ticket renders without financial prices, and Sales Invoice returns 404 before stage 9
        $this->actingAs($admin)->get(route('admin.orders.job-ticket', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee($item->name)
            ->assertDontSee('460.00');

        $this->actingAs($admin)->get(route('admin.orders.invoice-print', $order))->assertNotFound();

        // Complete order to stage 9 -> invoice print becomes available and material issues are locked
        $this->actingAs($admin)->post(route('admin.orders.transition', $order), ['target_stage' => 7]);
        $this->actingAs($admin)->post(route('admin.orders.transition', $order), ['target_stage' => 8]);
        $this->actingAs($admin)->post(route('admin.orders.transition', $order), ['target_stage' => 9]);

        $order->refresh();
        $this->actingAs($admin)->get(route('admin.orders.invoice-print', $order))
            ->assertOk()
            ->assertSee($order->invoice_number)
            ->assertSee('700.00');

        $this->actingAs($admin)->post(route('admin.orders.materials', $order), [
            'item_id' => $item->id,
            'quantity' => 1,
        ])->assertSessionHas('error');
        $this->assertSame(16.0, (float) $item->fresh()->stock_qty);
    }

    public function test_account_statement_modal_actions_and_stable_token_for_viewers(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $supplierAccount = Account::where('category', 'supplier')->where('is_group', false)->firstOrFail();

        // Both accounts.index and accounts.show render the statement modal with all 3 action buttons
        $this->actingAs($admin)->get(route('admin.accounts.index', ['type' => 'supplier']))
            ->assertOk()
            ->assertSee('id="statementModal"', false)
            ->assertSee('نسخ الرابط')
            ->assertSee('فتح الرابط')
            ->assertSee('تنزيل الكشف PDF');

        $this->actingAs($admin)->get(route('admin.accounts.show', $supplierAccount))
            ->assertOk()
            ->assertSee('id="statementModal"', false)
            ->assertSee('نسخ الرابط')
            ->assertSee('فتح الرابط')
            ->assertSee('تنزيل الكشف PDF');

        // A user with accounts.view permission can generate/retrieve the statement link, and token stays stable
        $viewer = User::create([
            'name' => 'مراجع حسابات',
            'username' => 'acc_viewer',
            'email' => 'acc_viewer@cmyk.local',
            'password' => 'secret123',
            'role' => 'accounting',
            'is_active' => true,
            'permissions' => ['accounts.view'],
        ]);

        $firstUrl = $this->actingAs($viewer)
            ->postJson(route('admin.accounts.statement.link', $supplierAccount))
            ->assertOk()
            ->json('url');

        $secondUrl = $this->actingAs($viewer)
            ->postJson(route('admin.accounts.statement.link', $supplierAccount))
            ->assertOk()
            ->json('url');

        $this->assertSame($firstUrl, $secondUrl);

        $this->get($firstUrl)
            ->assertOk()
            ->assertSee($supplierAccount->name)
            ->assertSee('downloadStatementPdf', false);
    }

    public function test_group_and_item_forms_use_activity_type_id(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $screen = ActivityType::where('slug', 'screen')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.groups.create'))
            ->assertOk()
            ->assertSee('name="activity_type_id"', false)
            ->assertSee('value="'.$screen->id.'"', false);

        $this->actingAs($admin)
            ->post(route('admin.groups.store'), [
                'name' => 'بلاستيك',
                'activity_type_id' => $screen->id,
            ])
            ->assertRedirect(route('admin.groups.index'));

        $group = ItemGroup::where('name', 'بلاستيك')->firstOrFail();
        $this->assertSame($screen->id, $group->activity_type_id);
        $this->assertSame('screen', $group->activity_type);

        $this->actingAs($admin)
            ->get(route('admin.groups.edit', $group))
            ->assertOk()
            ->assertSee('name="activity_type_id"', false);

        $this->actingAs($admin)
            ->get(route('admin.items.create', ['activity_type_id' => $screen->id]))
            ->assertOk()
            ->assertSee('name="activity_type_id"', false);

        $this->actingAs($admin)
            ->post(route('admin.items.store'), [
                'item_group_id' => $group->id,
                'activity_type_id' => $screen->id,
                'name' => 'طباعة كيس بلاستيك',
                'pricing_mode' => 'fixed',
                'base_price' => 25,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.activities.show', $screen->id));

        $item = Item::where('name', 'طباعة كيس بلاستيك')->firstOrFail();
        $this->assertSame($screen->id, $item->activity_type_id);
        $this->assertSame('screen', $item->activity_type);

        $this->actingAs($admin)
            ->get(route('admin.items.edit', $item))
            ->assertOk()
            ->assertSee('name="activity_type_id"', false);
    }

    public function test_public_statement_shows_orders_and_stages_for_customers_only(): void
    {
        $customer = Customer::whereHas('orders')->firstOrFail();
        $order = $customer->orders()->firstOrFail();
        $customerAccount = app(AccountingService::class)->ensureCustomerAccount($customer);

        $customerUrl = route('accounts.statement.public', [
            'codeHash' => $customerAccount->statementCodeHash(),
            'idHash' => $customerAccount->statementIdHash(),
        ]);

        $this->get($customerUrl)
            ->assertOk()
            ->assertSee('الطلبات ومراحلها')
            ->assertSee($order->order_number)
            ->assertSee($order->title)
            ->assertSee($order->stage.'/9 — '.$order->stageName());

        $supplier = Supplier::firstOrFail();
        $supplierAccount = app(AccountingService::class)->ensureSupplierAccount($supplier);

        $supplierUrl = route('accounts.statement.public', [
            'codeHash' => $supplierAccount->statementCodeHash(),
            'idHash' => $supplierAccount->statementIdHash(),
        ]);

        $this->get($supplierUrl)
            ->assertOk()
            ->assertDontSee('الطلبات ومراحلها');
    }

    public function test_credit_exception_does_not_bypass_proof_approval_and_show_page_distinguishes_gate(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $order = Order::where('order_number', 'ORD-2082')->firstOrFail();
        $order->update(['stage' => 4, 'proof_status' => 'pending', 'credit_exception' => false]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('اعتماد البروفة (4 ← 5):')
            ->assertSee('فتح التصميم والبروفة')
            ->assertDontSee('بوابة التشغيل المالي (4 ← 5):')
            ->assertDontSee('منح استثناء إداري');

        // Granting credit exception does not bypass unapproved proof
        $this->actingAs($admin)
            ->post(route('admin.orders.credit-exception', $order))
            ->assertSessionHas('success', 'تم منح الاستثناء المالي؛ يرجى اعتماد البروفة أولاً لنقل الأوردر لمرحلة التشغيل (5).');

        $this->actingAs($admin)
            ->post(route('admin.orders.transition', $order), ['target_stage' => 5])
            ->assertSessionHas('error');
        $this->assertSame(4, (int) $order->fresh()->stage);

        // Approving proof with credit exception allows entering stage 5
        $order->update(['proof_status' => 'approved']);
        $this->actingAs($admin)
            ->post(route('admin.orders.transition', $order), ['target_stage' => 5])
            ->assertSessionHas('success');
        $this->assertSame(5, (int) $order->fresh()->stage);
    }

    public function test_admin_proof_modal_displays_image_preview_only_for_images(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $order = Order::where('order_number', 'ORD-2082')->firstOrFail();

        $order->update([
            'proof_file_path' => 'proofs/sample-proof.jpeg',
            'proof_file_name' => 'sample-proof.jpeg',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('<img', false)
            ->assertSee('storage/proofs/sample-proof.jpeg', false)
            ->assertSee('عرض بالحجم الكامل');

        $order->update([
            'proof_file_path' => 'proofs/sample-proof.pdf',
            'proof_file_name' => 'sample-proof.pdf',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertDontSee('عرض بالحجم الكامل');
    }
}

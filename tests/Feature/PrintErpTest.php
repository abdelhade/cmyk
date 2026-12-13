<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Item;
use App\Models\Order;
use App\Models\PortalNotification;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrintErpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_staff_login_and_guest_portal_lookup(): void
    {
        $this->post('/login', [
            'username' => 'admin',
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')->assertOk();

        $this->post('/logout')->assertRedirect(route('login'));

        $this->get('/portal')->assertOk();
        $this->get('/admin')->assertRedirect(route('login'));

        $this->get(route('portal.orders.show', Order::where('order_number', 'ORD-2084')->firstOrFail()))
            ->assertRedirect(route('portal.lookup'));

        $this->post(route('portal.track'), [
            'order_number' => 'ORD-2084',
            'phone' => '000',
        ])->assertSessionHasErrors('order_number');

        $this->post(route('portal.track'), [
            'order_number' => 'ORD-2084',
            'phone' => '01012345678',
        ])->assertRedirect(route('portal.orders.show', Order::where('order_number', 'ORD-2084')->firstOrFail()));

        $this->get(route('portal.orders.show', Order::where('order_number', 'ORD-2084')->firstOrFail()))
            ->assertOk();
    }

    public function test_guest_portal_completes_proof_loop_and_change_request(): void
    {
        Storage::fake('public');

        $customer = Customer::where('name', 'شركة النور للتجارة')->firstOrFail();
        $signageItem = Item::where('activity_type', 'signage')->firstOrFail();
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_id' => $customer->id,
            'item_id' => $signageItem->id,
            'title' => 'يفطة واجهة فرع التجمع',
            'activity_type' => 'signage',
            'quantity' => 1,
            'width_m' => 4,
            'height_m' => 2,
            'design_file' => UploadedFile::fake()->create('signage.pdf', 100),
        ])->assertRedirect();

        $order = Order::where('title', 'يفطة واجهة فرع التجمع')->firstOrFail();
        $this->assertEquals(8.00, (float) $order->area_sqm);
        $this->assertEquals(3800.00, (float) $order->estimated_price);
        $this->assertEquals(2, $order->stage);

        $this->post(route('portal.track'), [
            'order_number' => $order->order_number,
            'phone' => $customer->phone,
        ])->assertRedirect(route('portal.orders.show', $order));

        $this->actingAs($admin)->post(route('admin.orders.transition', $order), ['target_stage' => 3]);
        $this->actingAs($admin)->post(route('admin.orders.proof', $order), [
            'proof_file' => UploadedFile::fake()->image('proof.jpg'),
            'proof_notes' => 'بروفة أولى',
        ]);

        $order->refresh();
        $this->assertEquals(4, $order->stage);
        $this->assertEquals('pending', $order->proof_status);

        $this->post(route('portal.orders.proof.revision', $order), [
            'proof_notes' => 'تكبير الشعار',
        ])->assertRedirect();

        $order->refresh();
        $this->assertEquals(3, $order->stage);
        $this->assertEquals('revision_requested', $order->proof_status);

        $this->actingAs($admin)->post(route('admin.orders.proof', $order), [
            'proof_file' => UploadedFile::fake()->image('proof-v2.jpg'),
            'proof_notes' => 'تم تعديل الشعار',
        ]);

        $this->post(route('portal.orders.proof.approve', $order))->assertRedirect();

        $order->refresh();
        $this->assertEquals(5, $order->stage);
        $this->assertTrue($order->specs_locked);
        $this->assertGreaterThan(0, (float) $order->wastage_percent);

        $this->post(route('portal.orders.change-requests.store', $order), [
            'description' => 'إضافة إطار ألومنيوم إضافي',
        ])->assertRedirect();

        $this->assertDatabaseHas('order_change_requests', [
            'order_id' => $order->id,
            'description' => 'إضافة إطار ألومنيوم إضافي',
            'status' => 'pending',
        ]);
    }

    public function test_financial_gate_blocks_over_credit_limit_until_admin_grants_exception(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $blockedOrder = Order::where('order_number', 'ORD-2082')->firstOrFail();

        // Attempt transition 4 -> 5 should fail due to credit limit / unpaid down payment
        $this->actingAs($admin)
            ->post(route('admin.orders.transition', $blockedOrder), ['target_stage' => 5])
            ->assertSessionHas('error');

        $this->assertEquals(4, $blockedOrder->fresh()->stage);

        // Grant admin exception
        $this->actingAs($admin)
            ->post(route('admin.orders.credit-exception', $blockedOrder))
            ->assertSessionHas('success');

        // Now transition 4 -> 5 succeeds
        $this->actingAs($admin)
            ->post(route('admin.orders.transition', $blockedOrder), ['target_stage' => 5])
            ->assertSessionHas('success');

        $blockedOrder->refresh();
        $this->assertEquals(5, $blockedOrder->stage);
        $this->assertTrue($blockedOrder->specs_locked);
        $this->assertEquals(3.00, (float) $blockedOrder->wastage_percent);
    }

    public function test_completing_order_to_stage_9_posts_invoice_and_notifications_and_outsource_links_supplier(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $order = Order::where('order_number', 'ORD-2079')->firstOrFail();
        $outsourceSupplier = Supplier::where('type', 'outsource')->firstOrFail();
        $customer = Customer::findOrFail($order->customer_id);
        $balanceBefore = $customer->currentBalance();

        // Outsource assignment adds supplier credit
        $supplierBalBefore = $outsourceSupplier->currentBalance();
        $this->actingAs($admin)->post(route('admin.orders.outsource', $order), [
            'supplier_id' => $outsourceSupplier->id,
            'task_name' => 'تكسير خاص',
            'cost' => 250,
        ])->assertSessionHas('success');
        $this->assertEquals($supplierBalBefore + 250, $outsourceSupplier->fresh()->currentBalance());

        // Advance Stage 6 -> 7 -> 8 -> 9
        $this->actingAs($admin)->post(route('admin.orders.transition', $order), ['target_stage' => 7]);
        $this->actingAs($admin)->post(route('admin.orders.transition', $order), ['target_stage' => 8]);
        $this->actingAs($admin)->post(route('admin.orders.transition', $order), ['target_stage' => 9]);

        $order->refresh();
        $this->assertEquals(9, $order->stage);
        $this->assertNotNull($order->invoice_number);
        $this->assertEquals($balanceBefore + $order->effectiveTotal(), $customer->fresh()->currentBalance());

        $this->assertTrue(
            CustomerLedgerEntry::where('order_id', $order->id)->where('entry_type', 'invoice')->exists()
        );
        $this->assertTrue(
            PortalNotification::where('order_id', $order->id)->where('channel', 'whatsapp')->exists()
        );
    }

    public function test_purchase_order_cycle_posts_supplier_ledger_entries(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $supplier = Supplier::where('type', 'material')->firstOrFail();
        $initialBalance = $supplier->currentBalance();

        $this->actingAs($admin)->post(route('admin.po.store'), [
            'supplier_id' => $supplier->id,
            'ordered_at' => now()->toDateString(),
            'notes' => 'أحبار طباعة',
            'lines' => [
                [
                    'item_name' => 'حبر أسود',
                    'quantity' => 2,
                    'unit_price' => 1000,
                ],
            ],
        ])->assertSessionHas('success');

        $po = PurchaseOrder::where('notes', 'أحبار طباعة')->firstOrFail();
        $this->assertEquals('ordered', $po->status);

        $this->actingAs($admin)->post(route('admin.po.advance', $po)); // received
        $this->assertEquals('received', $po->fresh()->status);

        $this->actingAs($admin)->post(route('admin.po.advance', $po)); // invoiced
        $this->assertEquals('invoiced', $po->fresh()->status);
        $this->assertEquals($initialBalance + 2000, $supplier->fresh()->currentBalance());

        $this->actingAs($admin)->post(route('admin.po.advance', $po)); // paid
        $this->assertEquals('paid', $po->fresh()->status);
        $this->assertEquals($initialBalance, $supplier->fresh()->currentBalance());
    }

    public function test_recording_order_payment_works_without_optional_notes_or_reference(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $order = Order::where('order_number', 'ORD-2085')->firstOrFail();
        $paidBefore = (float) $order->down_payment_paid;

        $this->actingAs($admin)
            ->post(route('admin.orders.payments', $order), ['amount' => 1500])
            ->assertSessionHas('success');

        $this->assertEquals($paidBefore + 1500, (float) $order->fresh()->down_payment_paid);
        $this->assertDatabaseHas('customer_ledger_entries', [
            'order_id' => $order->id,
            'entry_type' => 'receipt',
            'credit' => 1500,
        ]);
    }

    public function test_chart_of_accounts_auto_creates_customer_supplier_and_posts_balanced_vouchers(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.accounts.index'))->assertOk();

        // Creating a customer auto-creates a COA child under 1103
        $this->actingAs($admin)->post(route('admin.customer-categories.store'), [
            'name' => 'شركات طباعة',
        ])->assertSessionHas('success');

        $printCategory = \App\Models\CustomerCategory::where('name', 'شركات طباعة')->firstOrFail();

        $this->actingAs($admin)->post(route('admin.customers.store'), [
            'name' => 'مطبعة الشروق العميلة',
            'phone' => '01234567890',
            'payment_terms' => 'آجل',
            'price_list_name' => 'قياسي',
            'customer_category_id' => $printCategory->id,
            'credit_limit' => 15000,
            'opening_balance' => 1000,
        ])->assertSessionHas('success');

        $customer = Customer::where('name', 'مطبعة الشروق العميلة')->firstOrFail();
        $this->assertNotNull($customer->account_id);
        $this->assertEquals($printCategory->id, $customer->customer_category_id);
        $this->assertEquals('شركات طباعة', $customer->classification);
        $this->assertEquals(1000.00, $customer->account->balance());

        $this->actingAs($admin)->post(route('admin.accounts.store'), [
            'type' => 'customer',
            'name' => 'عميل فئة الجملة',
            'phone' => '01000000001',
            'credit_limit' => 20000,
            'customer_category_id' => \App\Models\CustomerCategory::where('name', 'جملة')->value('id'),
        ])->assertSessionHas('success');

        $fromAccounts = Customer::where('name', 'عميل فئة الجملة')->firstOrFail();
        $this->assertEquals('جملة', $fromAccounts->classification);
        $this->assertEquals(
            \App\Models\CustomerCategory::where('name', 'جملة')->value('id'),
            $fromAccounts->customer_category_id
        );

        $this->actingAs($admin)->get(route('admin.accounts.create', ['type' => 'customer']))
            ->assertOk()
            ->assertSee('فئة العميل')
            ->assertSee('جملة');

        // Creating a supplier auto-creates a COA child under 2101
        $this->actingAs($admin)->post(route('admin.suppliers.store'), [
            'name' => 'مورد أحبار النيل',
            'type' => 'material',
        ])->assertSessionHas('success');

        $supplier = Supplier::where('name', 'مورد أحبار النيل')->firstOrFail();
        $this->assertNotNull($supplier->account_id);
        $this->assertEquals('supplier', $supplier->account->category);

        // Posting an expense voucher from Cashbox (110101) to Rent/Electricity (5103)
        $cashbox = Account::where('code', '110101')->firstOrFail();
        $expense = Account::where('code', '5103')->firstOrFail();
        $cashBefore = $cashbox->balance();

        $this->actingAs($admin)->post(route('admin.vouchers.store'), [
            'voucher_type' => 'expense',
            'cash_account_id' => $cashbox->id,
            'counter_account_id' => $expense->id,
            'amount' => 1200,
            'description' => 'سداد فاتورة كهرباء المطبعة',
        ])->assertSessionHas('success');

        $this->assertEquals($cashBefore - 1200, $cashbox->fresh()->balance());
        $this->assertEquals(1200.00, $expense->fresh()->balance());

        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk();
    }
}

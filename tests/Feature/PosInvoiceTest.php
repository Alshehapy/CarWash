<?php

namespace Tests\Feature;

use App\Livewire\Pos\Terminal;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\VehicleClass;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PosInvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_cashier_can_create_a_paid_invoice_with_qr(): void
    {
        $this->seed();

        $company = Company::query()->where('slug', 'lamaa')->firstOrFail();
        $branch = Branch::query()->where('company_id', $company->id)->where('code', 'MLZ')->firstOrFail();
        $cashier = User::query()->where('company_id', $company->id)->where('email', 'cashier@lamaa.sa')->firstOrFail();
        $class = VehicleClass::query()->where('company_id', $company->id)->where('name_ar', 'سيدان')->firstOrFail();
        $service = Service::query()->where('company_id', $company->id)->where('name_ar', 'غسيل داخلي وخارجي')->firstOrFail();

        app(TenantContext::class)->set($company->id);
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($cashier);

        $component = Livewire::test(Terminal::class, ['branchId' => $branch->id]);
        $component->call('openShift');
        $component->set('vehicleClassId', $class->id);
        $component->call('loadServices');
        $component->call('addService', $service->id);
        $component->assertCount('cart', 1);
        $component->call('fillFullPayment');
        $component->call('save');

        $invoice = Invoice::query()->latest('id')->first();

        $this->assertNotNull($invoice);
        $this->assertSame('paid', $invoice->status);
        $this->assertNotEmpty($invoice->qr_payload);
        $this->assertGreaterThan(0, (float) $invoice->total);
        $this->assertSame(1, $invoice->items()->count());
        $component->assertSet('cart', []);
    }

    public function test_pos_can_sell_a_subscription_plan_to_a_customer(): void
    {
        $this->seed();

        $company = Company::query()->where('slug', 'lamaa')->firstOrFail();
        $branch = Branch::query()->where('company_id', $company->id)->where('code', 'MLZ')->firstOrFail();
        $cashier = User::query()->where('company_id', $company->id)->where('email', 'cashier@lamaa.sa')->firstOrFail();
        $plan = SubscriptionPlan::query()->where('company_id', $company->id)->firstOrFail();
        $customer = Customer::query()->where('company_id', $company->id)->firstOrFail();

        app(TenantContext::class)->set($company->id);
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($cashier);

        $component = Livewire::test(Terminal::class, ['branchId' => $branch->id]);
        $component->call('openShift');
        $component->set('customerId', $customer->id);
        $component->call('addSubscription', $plan->id);
        $component->assertCount('cart', 1);
        $component->call('fillFullPayment');
        $component->call('save');

        $this->assertDatabaseHas('customer_subscriptions', [
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'status' => 'active',
        ]);
    }

    public function test_pos_applies_a_promo_code_within_the_user_discount_limit(): void
    {
        $this->seed();

        $company = Company::query()->where('slug', 'lamaa')->firstOrFail();
        $branch = Branch::query()->where('company_id', $company->id)->where('code', 'MLZ')->firstOrFail();
        $owner = User::query()->where('company_id', $company->id)->where('email', 'owner@lamaa.sa')->firstOrFail();
        $class = VehicleClass::query()->where('company_id', $company->id)->where('name_ar', 'سيدان')->firstOrFail();
        $service = Service::query()->where('company_id', $company->id)->where('name_ar', 'غسيل داخلي وخارجي')->firstOrFail();

        app(TenantContext::class)->set($company->id);
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($owner);

        $component = Livewire::test(Terminal::class, ['branchId' => $branch->id]);
        $component->call('openShift');
        $component->set('vehicleClassId', $class->id);
        $component->call('loadServices');
        $component->call('addService', $service->id);
        $component->set('discountCode', 'WELCOME10');
        $component->call('applyDiscountCode');

        $this->assertNotNull($component->get('appliedDiscountId'));

        $component->call('fillFullPayment');
        $component->call('save');

        $invoice = Invoice::query()->latest('id')->first();
        $this->assertNotNull($invoice);
        $this->assertGreaterThan(0, (float) $invoice->discount_amount);
    }
}

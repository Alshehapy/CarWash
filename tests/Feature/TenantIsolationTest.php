<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoices_are_isolated_per_company(): void
    {
        $this->seed();

        $lamaa = Company::query()->where('slug', 'lamaa')->firstOrFail();
        $elite = Company::query()->where('slug', 'elite')->firstOrFail();

        app(TenantContext::class)->set($lamaa->id);
        $this->assertSame(6, Invoice::query()->count());

        app(TenantContext::class)->set($elite->id);
        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(0, Invoice::withoutGlobalScope('company')->where('company_id', $elite->id)->count());
    }

    public function test_a_company_cannot_open_another_companys_invoice(): void
    {
        $this->seed();

        $lamaa = Company::query()->where('slug', 'lamaa')->firstOrFail();
        $elite = Company::query()->where('slug', 'elite')->firstOrFail();
        $eliteBranch = Branch::query()->where('company_id', $elite->id)->firstOrFail();
        $owner = User::query()->where('company_id', $lamaa->id)->where('email', 'owner@lamaa.sa')->firstOrFail();

        app(TenantContext::class)->set($elite->id);

        $invoice = Invoice::create([
            'company_id' => $elite->id,
            'branch_id' => $eliteBranch->id,
            'number' => 'ELT-TEST-00001',
            'type' => 'sale',
            'status' => 'paid',
            'subtotal' => 10,
            'vat_amount' => 1.5,
            'total' => 11.5,
            'paid_amount' => 11.5,
            'issued_at' => now(),
        ]);

        app(TenantContext::class)->forget();

        $this->actingAs($owner)
            ->get('/lamaa/invoices/'.$invoice->id)
            ->assertNotFound();
    }
}

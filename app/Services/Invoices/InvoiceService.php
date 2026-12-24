<?php

namespace App\Services\Invoices;

use App\Models\Booking;
use App\Models\Branch;
use App\Models\CashMovement;
use App\Models\Commission;
use App\Models\CommissionRule;
use App\Models\Company;
use App\Models\CustomerSubscription;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Item;
use App\Models\LoyaltyTransaction;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionUsage;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\Accounting\PeriodGuard;
use App\Services\Inventory\StockService;
use App\Services\Zatca\ZatcaQrService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * محرّك الفواتير (قلب النظام).
 *
 * المسؤوليات:
 * - createSale(): إنشاء فاتورة بيع كاملة داخل Transaction واحدة:
 *   حساب المجموع ← التحقق من سقف الخصم ← حساب الضريبة ← ترقيم الفاتورة ←
 *   حفظ البنود ← الاشتراكات ← المدفوعات ← خصم مخزون التجزئة ← العمولات ← الولاء.
 * - cancel(): لا نحذف فاتورة مرحّلة، بل ننشئ "إشعار دائن" عكسيًا ونعيد
 *   الأرصدة والزيارات والعمولات (مبدأ الإلغاء المحاسبي).
 *
 * مصطلحات:
 * - subtotal: مجموع البنود قبل الخصم والضريبة.
 * - discount_amount: مبلغ الخصم الفعلي بالريال.
 * - vat_amount: ضريبة القيمة المضافة.
 * - total: الإجمالي النهائي المستحق.
 * - estimated_cost: تكلفة تقديرية (مواد/تجارة) لحساب الربح التقديري.
 */
class InvoiceService
{
    public function __construct(
        protected ZatcaQrService $qr,
        protected StockService $stock,
        protected PeriodGuard $periodGuard,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    /**
     * إنشاء فاتورة بيع.
     *
     * @param  array  $data  يحتوي: items[] و payments[] و customer_id/vehicle_id/shift_id
     *                       و discount_type/discount_value.
     * @param  Company  $company  الشركة (لضريبتها وبياناتها).
     * @param  Branch  $branch  الفرع المصدر (لترقيم الفاتورة).
     * @param  User  $cashier  الكاشير (لحد الخصم والعمولات).
     */
    public function createSale(array $data, Company $company, Branch $branch, User $cashier): Invoice
    {
        // دعم الفواتير التاريخية (مفيد لتوليد بيانات سنوات سابقة)؛ افتراضيًا الآن.
        $issuedAt = isset($data['issued_at'])
            ? Carbon::parse($data['issued_at'])
            : now();

        // منع البيع داخل فترة محاسبية مقفلة.
        $this->periodGuard->assertOpen($company->id, $issuedAt);

        // كل الخطوات داخل معاملة واحدة: إما تنجح الفاتورة كاملة أو تُلغى كلها.
        return DB::transaction(function () use ($data, $company, $branch, $cashier, $issuedAt): Invoice {
            /** @var Collection<int, array<string, mixed>> $items */
            $items = collect($data['items'] ?? [])
                ->filter(fn (array $item): bool => (float) ($item['quantity'] ?? 0) > 0)
                ->values();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'أضف خدمة أو منتجاً واحداً على الأقل.']);
            }

            $subtotal = round($items->sum(
                fn (array $item): float => (float) $item['unit_price'] * (float) $item['quantity']
            ), 2);

            $discountType = $data['discount_type'] ?? null;
            $discountValue = (float) ($data['discount_value'] ?? 0);
            $discountAmount = $this->discountAmount($subtotal, $discountType, $discountValue);

            $this->guardDiscountLimit($cashier, $subtotal, $discountAmount);

            $net = round($subtotal - $discountAmount, 2);
            $vatRate = (float) $company->vat_rate;
            $vatAmount = round($net * $vatRate / 100, 2);
            $total = round($net + $vatAmount, 2);

            $estimatedCost = round($items->sum(
                fn (array $item): float => (float) ($item['cost'] ?? 0) * (float) $item['quantity']
            ), 2);

            $payments = collect($data['payments'] ?? [])
                ->filter(fn (array $payment): bool => (float) ($payment['amount'] ?? 0) > 0)
                ->values();

            $tendered = round($payments->sum(fn (array $payment): float => (float) $payment['amount']), 2);
            $change = max(0, round($tendered - $total, 2));
            $applied = min($tendered, $total);

            $status = $applied <= 0 ? 'unpaid' : ($applied + 0.01 >= $total ? 'paid' : 'partial');

            $invoice = Invoice::create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'number' => $this->nextNumber($branch, '', $issuedAt->year),
                'type' => 'sale',
                'customer_id' => $data['customer_id'] ?? null,
                'vehicle_id' => $data['vehicle_id'] ?? null,
                'shift_id' => $data['shift_id'] ?? null,
                'booking_id' => $data['booking_id'] ?? null,
                'status' => $status,
                'subtotal' => $subtotal,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $discountAmount,
                'vat_rate' => $vatRate,
                'vat_amount' => $vatAmount,
                'total' => $total,
                'paid_amount' => $applied,
                'change_amount' => $change,
                'estimated_cost' => $estimatedCost,
                'estimated_profit' => round($net - $estimatedCost, 2),
                'cashier_id' => $cashier->id,
                'issued_at' => $issuedAt,
                'notes' => $data['notes'] ?? null,
            ]);

            $invoice->forceFill([
                'qr_payload' => $this->qr->payload($company, $total, $vatAmount, $issuedAt),
            ])->save();

            $this->createItems($invoice, $branch, $items, $cashier);
            $this->activateSubscriptions($invoice, $items, $branch, $issuedAt);
            $this->applyPayments($invoice, $branch, $payments, $total, $issuedAt);
            $this->applySubscriptions($invoice, $items, $branch, $issuedAt);
            $this->applyRetailStock($invoice, $branch, $items, $cashier, $issuedAt);
            $this->recordCommissions($invoice, $items);
            $this->awardLoyalty($invoice, $net);
            $this->markBookingCompleted($invoice, $data['booking_id'] ?? null);

            return $invoice->refresh();
        });
    }

    /**
     * إلغاء فاتورة مرحّلة عبر إنشاء إشعار دائن (Credit Note).
     *
     * لا يوجد حذف بعد الترحيل. الإلغاء يعكس الأثر:
     * - إنشاء فاتورة عكسية مرتبطة بالأصل.
     * - إلغاء العمولات المعلّقة.
     * - إعادة زيارات الاشتراك المستهلكة.
     * - إرجاع منتجات التجزئة للمخزون.
     * - تسجيل حركة استرداد نقدي على الوردية.
     */
    public function cancel(Invoice $invoice, string $reason, User $user): Invoice
    {
        if ($invoice->type === 'credit_note') {
            throw ValidationException::withMessages(['invoice' => 'لا يمكن إلغاء إشعار دائن.']);
        }

        if ($invoice->isCancelled()) {
            throw ValidationException::withMessages(['invoice' => 'الفاتورة ملغاة مسبقاً.']);
        }

        $this->periodGuard->assertOpen($invoice->company_id, $invoice->issued_at ?? now());

        return DB::transaction(function () use ($invoice, $reason, $user): Invoice {
            $invoice->load(['items', 'payments', 'branch.company']);

            $credit = Invoice::create([
                'company_id' => $invoice->company_id,
                'branch_id' => $invoice->branch_id,
                'number' => $this->nextNumber($invoice->branch, 'CN-', ($invoice->issued_at ?? now())->year),
                'type' => 'credit_note',
                'customer_id' => $invoice->customer_id,
                'vehicle_id' => $invoice->vehicle_id,
                'shift_id' => $invoice->shift_id,
                'parent_invoice_id' => $invoice->id,
                'status' => 'paid',
                'subtotal' => $invoice->subtotal,
                'discount_type' => $invoice->discount_type,
                'discount_value' => $invoice->discount_value,
                'discount_amount' => $invoice->discount_amount,
                'vat_rate' => $invoice->vat_rate,
                'vat_amount' => $invoice->vat_amount,
                'total' => $invoice->total,
                'paid_amount' => $invoice->total,
                'cashier_id' => $user->id,
                'issued_at' => $invoice->issued_at ?? now(),
                'notes' => $reason,
            ]);

            $invoice->forceFill([
                'status' => 'cancelled',
                'cancel_reason' => $reason,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
            ])->save();

            Commission::query()
                ->whereIn('invoice_item_id', $invoice->items->pluck('id'))
                ->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            foreach ($invoice->items as $line) {
                if ($line->is_covered_by_subscription && $line->subscription_id) {
                    $subscription = CustomerSubscription::find($line->subscription_id);
                    if ($subscription) {
                        $subscription->visits_used = max(0, $subscription->visits_used - (int) $line->quantity);
                        if ($subscription->status === 'exhausted') {
                            $subscription->status = 'active';
                        }
                        $subscription->save();
                    }

                    SubscriptionUsage::query()
                        ->where('customer_subscription_id', $line->subscription_id)
                        ->where('invoice_id', $invoice->id)
                        ->delete();
                }

                if ($line->kind === 'product' && $line->item_id) {
                    $item = Item::find($line->item_id);
                    if ($item) {
                        $this->stock->receive(
                            $invoice->branch,
                            $item,
                            (float) $line->quantity,
                            'sale_return',
                            (float) $line->cost_snapshot,
                            $invoice,
                            $user,
                            ['notes' => 'إرجاع منتج بسبب إلغاء الفاتورة '.$invoice->number, 'occurred_at' => $invoice->issued_at ?? now()],
                        );
                    }
                }
            }

            $cashPaid = (float) $invoice->payments->where('method', 'cash')->sum('amount');

            if ($cashPaid > 0 && $invoice->shift_id) {
                CashMovement::create([
                    'company_id' => $invoice->company_id,
                    'shift_id' => $invoice->shift_id,
                    'branch_id' => $invoice->branch_id,
                    'type' => 'refund',
                    'amount' => $cashPaid,
                    'reference_type' => Invoice::class,
                    'reference_id' => $invoice->id,
                    'notes' => 'استرداد نقدي لإلغاء الفاتورة '.$invoice->number,
                    'created_by' => $user->id,
                    'occurred_at' => $invoice->issued_at ?? now(),
                ]);
            }

            return $credit;
        });
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     */
    protected function createItems(Invoice $invoice, Branch $branch, Collection $items, User $cashier): void
    {
        foreach ($items as $item) {
            $invoice->items()->create([
                'kind' => $item['kind'] ?? 'service',
                'service_id' => $item['service_id'] ?? null,
                'bundle_id' => $item['bundle_id'] ?? null,
                'plan_id' => $item['plan_id'] ?? null,
                'item_id' => $item['item_id'] ?? null,
                'name_snapshot' => $item['name_snapshot'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'subtotal' => round((float) $item['unit_price'] * (float) $item['quantity'], 2),
                'cost_snapshot' => $item['cost'] ?? 0,
                'is_covered_by_subscription' => (bool) ($item['is_covered_by_subscription'] ?? false),
                'subscription_id' => $item['subscription_id'] ?? null,
                'assigned_employee_id' => $item['assigned_employee_id'] ?? null,
            ]);
        }
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     */
    protected function activateSubscriptions(Invoice $invoice, Collection $items, Branch $branch, $at = null): void
    {
        foreach ($items as $item) {
            if (($item['kind'] ?? null) !== 'subscription_sale' || empty($item['plan_id']) || ! $invoice->customer_id) {
                continue;
            }

            $plan = SubscriptionPlan::query()->find($item['plan_id']);

            if (! $plan) {
                continue;
            }

            CustomerSubscription::create([
                'company_id' => $invoice->company_id,
                'plan_id' => $plan->id,
                'customer_id' => $invoice->customer_id,
                'vehicle_id' => $invoice->vehicle_id,
                'branch_id' => $branch->id,
                'sale_invoice_id' => $invoice->id,
                'visits_total' => $plan->visits_count,
                'visits_used' => 0,
                'starts_at' => ($at ?? now())->toDateString(),
                'expires_at' => ($at ?? now())->copy()->addDays($plan->validity_days)->toDateString(),
                'status' => 'active',
                'price_paid' => (float) ($item['unit_price'] ?? $plan->price),
            ]);
        }
    }

    protected function applyPayments(Invoice $invoice, Branch $branch, Collection $payments, float $total, $paidAt = null): void
    {
        $remaining = $total;

        foreach ($payments as $payment) {
            if ($remaining <= 0) {
                break;
            }

            $amount = round(min((float) $payment['amount'], $remaining), 2);
            $method = $payment['method'] ?? 'cash';

            if ($method === 'wallet') {
                $invoice->loadMissing('customer');
                $customer = $invoice->customer;

                if (! $customer || (float) $customer->wallet_balance < $amount) {
                    throw ValidationException::withMessages([
                        'payment' => 'رصيد محفظة العميل غير كافٍ.',
                    ]);
                }

                $customer->wallet_balance = round((float) $customer->wallet_balance - $amount, 2);
                $customer->save();

                WalletTransaction::create([
                    'company_id' => $invoice->company_id,
                    'customer_id' => $customer->id,
                    'type' => 'debit',
                    'amount' => $amount,
                    'balance_after' => $customer->wallet_balance,
                    'reference_type' => Invoice::class,
                    'reference_id' => $invoice->id,
                    'created_by' => $invoice->cashier_id,
                ]);
            }

            InvoicePayment::create([
                'invoice_id' => $invoice->id,
                'shift_id' => $invoice->shift_id,
                'method' => $method,
                'amount' => $amount,
                'reference_number' => $payment['reference_number'] ?? null,
                'paid_at' => $paidAt ?? now(),
            ]);

            $remaining = round($remaining - $amount, 2);
        }
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     */
    protected function applySubscriptions(Invoice $invoice, Collection $items, Branch $branch, $at = null): void
    {
        foreach ($items as $item) {
            if (! ($item['is_covered_by_subscription'] ?? false) || empty($item['subscription_id'])) {
                continue;
            }

            $subscription = CustomerSubscription::query()
                ->lockForUpdate()
                ->find($item['subscription_id']);

            if (! $subscription || ! $subscription->isUsable()) {
                throw ValidationException::withMessages([
                    'subscription' => 'الاشتراك غير صالح أو مستنفد.',
                ]);
            }

            $visits = max(1, (int) $item['quantity']);
            $subscription->visits_used += $visits;

            if ($subscription->visits_used >= $subscription->visits_total) {
                $subscription->status = 'exhausted';
            }

            $subscription->save();

            SubscriptionUsage::create([
                'company_id' => $invoice->company_id,
                'customer_subscription_id' => $subscription->id,
                'invoice_id' => $invoice->id,
                'branch_id' => $branch->id,
                'used_at' => $at ?? now(),
            ]);
        }
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     */
    protected function applyRetailStock(Invoice $invoice, Branch $branch, Collection $items, User $cashier, $at = null): void
    {
        foreach ($items as $item) {
            if (($item['kind'] ?? null) !== 'product' || empty($item['item_id'])) {
                continue;
            }

            $product = Item::find($item['item_id']);

            if (! $product) {
                continue;
            }

            $this->stock->issue(
                $branch,
                $product,
                (float) $item['quantity'],
                'sale',
                $invoice,
                $cashier,
                [
                    'unit_cost' => (float) ($item['cost'] ?? $product->cost_price),
                    'occurred_at' => $at ?? now(),
                ],
            );
        }
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $items
     */
    protected function recordCommissions(Invoice $invoice, Collection $items): void
    {
        $invoice->load('items');

        foreach ($invoice->items as $line) {
            if (! $line->assigned_employee_id || ! $line->service_id) {
                continue;
            }

            $rule = CommissionRule::query()
                ->where('is_active', true)
                ->where(function ($query) use ($line): void {
                    $query->where('service_id', $line->service_id)->orWhereNull('service_id');
                })
                ->orderByRaw('service_id IS NULL')
                ->first();

            if (! $rule) {
                continue;
            }

            Commission::create([
                'company_id' => $invoice->company_id,
                'employee_id' => $line->assigned_employee_id,
                'invoice_item_id' => $line->id,
                'amount' => $rule->amountFor((float) $line->subtotal),
                'status' => 'pending',
            ]);
        }
    }

    protected function awardLoyalty(Invoice $invoice, float $net): void
    {
        if (! $invoice->customer_id) {
            return;
        }

        $rate = (float) config('lamaa.loyalty.points_per_currency', 0.1);
        $points = (int) floor($net * $rate);

        if ($points <= 0) {
            return;
        }

        $customer = $invoice->customer;
        if (! $customer) {
            return;
        }

        $customer->loyalty_points += $points;
        $customer->save();

        LoyaltyTransaction::create([
            'company_id' => $invoice->company_id,
            'customer_id' => $customer->id,
            'type' => 'earn',
            'points' => $points,
            'balance_after' => $customer->loyalty_points,
            'reference_type' => Invoice::class,
            'reference_id' => $invoice->id,
        ]);
    }

    protected function markBookingCompleted(Invoice $invoice, ?int $bookingId): void
    {
        if (! $bookingId) {
            return;
        }

        $booking = Booking::find($bookingId);

        $booking?->forceFill([
            'status' => 'completed',
            'invoice_id' => $invoice->id,
        ])->save();
    }

    protected function discountAmount(float $subtotal, ?string $type, float $value): float
    {
        if (! $type || $value <= 0) {
            return 0.0;
        }

        $amount = $type === 'percent'
            ? round($subtotal * $value / 100, 2)
            : $value;

        return round(min($amount, $subtotal), 2);
    }

    /**
     * التحقق من "سقف الخصم الشخصي":
     * لا يجوز أن تتجاوز نسبة الخصم الحد المسجّل للمستخدم (max_discount_percent)،
     * وهذا يمنع الكاشير من إعطاء خصومات كبيرة دون صلاحية.
     */
    protected function guardDiscountLimit(User $cashier, float $subtotal, float $discountAmount): void
    {
        if ($discountAmount <= 0 || $subtotal <= 0) {
            return;
        }

        $percent = $discountAmount / $subtotal * 100;
        $max = (float) $cashier->max_discount_percent;

        if ($percent > $max + 0.0001) {
            throw ValidationException::withMessages([
                'discount' => 'نسبة الخصم ('.round($percent, 1).'%) تتجاوز الحد المسموح لك ('.$max.'%).',
            ]);
        }
    }

    /**
     * توليد رقم الفاتورة التسلسلي للفرع:
     * [بادئة الفرع]-[السنة]-[تسلسل 5 أرقام]  مثال: MLZ-2026-00007
     * ويُدعم بادئة إضافية للإشعارات الدائنة مثل CN-MLZ-2026-00001.
     */
    protected function nextNumber(Branch $branch, string $suffix = '', ?int $year = null): string
    {
        $year ??= now()->year;
        $prefix = $branch->invoice_prefix ?: 'INV';
        $pattern = ($suffix !== '' ? $suffix : '').$prefix.'-'.$year.'-%';

        $last = Invoice::query()
            ->where('branch_id', $branch->id)
            ->where('number', 'like', $pattern)
            ->orderByDesc('id')
            ->first();

        $next = 1;

        if ($last) {
            $parts = explode('-', $last->number);
            $next = ((int) end($parts)) + 1;
        }

        return sprintf('%s%s-%s-%05d', $suffix, $prefix, $year, $next);
    }
}

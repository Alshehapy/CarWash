<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\CustomerSubscription;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Item;
use App\Models\User;
use App\Notifications\SystemAlert;
use App\Support\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Spatie\Permission\PermissionRegistrar;

/**
 * مهمة يومية مجدولة (lamaa:daily-checks) لكل شركة:
 * - إنهاء الاشتراكات المنتهية.
 * - تنبيهات الاشتراكات القريبة، المخزون المنخفض، وانتهاء الإقامات.
 * - توليد المصروفات الدورية.
 * يُسجّل الإشعارات لمديري الشركة عبر قناة database.
 */
class DailyChecks extends Command
{
    protected $signature = 'lamaa:daily-checks';

    protected $description = 'انهيار الاشتراكات المنتهية وتوليد تنبيهات المخزون والإقامة والاشتراكات';

    public function handle(): int
    {
        $companies = Company::query()->where('status', '!=', 'suspended')->get();

        foreach ($companies as $company) {
            app(TenantContext::class)->set($company->id);
            app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);

            $this->expireSubscriptions($company);
            $this->notifyExpiringSubscriptions($company);
            $this->notifyLowStock($company);
            $this->notifyIqamaExpiry($company);
            $this->generateRecurringExpenses($company);
        }

        app(TenantContext::class)->forget();

        $this->info('Daily checks completed.');

        return self::SUCCESS;
    }

    protected function expireSubscriptions(Company $company): void
    {
        CustomerSubscription::query()
            ->where('status', 'active')
            ->whereDate('expires_at', '<', now()->toDateString())
            ->update(['status' => 'expired']);
    }

    protected function notifyExpiringSubscriptions(Company $company): void
    {
        $expiring = CustomerSubscription::query()
            ->where('status', 'active')
            ->whereBetween('expires_at', [now()->toDateString(), now()->addDays(7)->toDateString()])
            ->count();

        if ($expiring > 0) {
            $this->notify($company, 'اشتراكات قاربت الانتهاء', "يوجد {$expiring} اشتراك ينتهي خلال 7 أيام.", 'ticket', route('company.subscriptions.index', ['company' => $company->slug], false));
        }
    }

    protected function notifyLowStock(Company $company): void
    {
        $low = Item::query()
            ->whereIn('item_class', ['main', 'simple'])
            ->whereHas('stockBalances', fn ($query) => $query->whereColumn('quantity', '<=', 'items.min_stock'))
            ->count();

        if ($low > 0) {
            $this->notify($company, 'تنبيه مخزون', "يوجد {$low} صنف وصل للحد الأدنى ويحتاج إعادة طلب.", 'alert-triangle', route('company.inventory.index', ['company' => $company->slug], false));
        }
    }

    protected function notifyIqamaExpiry(Company $company): void
    {
        $soon = Employee::query()
            ->where('is_active', true)
            ->whereNotNull('iqama_expiry')
            ->whereBetween('iqama_expiry', [now()->toDateString(), now()->addDays(30)->toDateString()])
            ->count();

        if ($soon > 0) {
            $this->notify($company, 'تنبيه إقامات', "يوجد {$soon} موظف تنتهي إقامته خلال 30 يوماً.", 'id-card', route('company.employees.index', ['company' => $company->slug], false));
        }
    }

    protected function generateRecurringExpenses(Company $company): void
    {
        $templates = Expense::query()
            ->where('is_recurring', true)
            ->whereIn('recurrence', ['monthly', 'yearly'])
            ->get();

        foreach ($templates as $template) {
            if ($template->recurrence === 'yearly' && (int) $template->expense_date->month !== (int) now()->month) {
                continue;
            }

            $exists = Expense::query()
                ->where('description', $template->description)
                ->whereYear('expense_date', now()->year)
                ->whereMonth('expense_date', now()->month)
                ->exists();

            if ($exists) {
                continue;
            }

            Expense::create([
                'company_id' => $company->id,
                'branch_id' => $template->branch_id,
                'category_id' => $template->category_id,
                'expense_date' => now()->toDateString(),
                'voucher_no' => 'EXP-'.now()->year.'-'.str_pad((string) (Expense::query()->count() + 1), 5, '0', STR_PAD_LEFT),
                'description' => $template->description,
                'amount' => $template->amount,
                'paid_amount' => 0,
                'status' => 'unpaid',
                'is_recurring' => true,
                'recurrence' => $template->recurrence,
                'created_by' => null,
            ]);
        }
    }

    protected function notify(Company $company, string $title, string $body, string $icon, string $url): void
    {
        $recipients = User::query()
            ->where('company_id', $company->id)
            ->where('is_active', true)
            ->get()
            ->filter(fn (User $user) => $user->hasAnyRole(['owner', 'branch_manager']));

        foreach ($recipients as $user) {
            $alreadySent = DatabaseNotification::query()
                ->where('notifiable_type', $user::class)
                ->where('notifiable_id', $user->id)
                ->where('created_at', '>=', Carbon::today())
                ->where('data->title', $title)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            $user->notify(new SystemAlert($title, $body, $icon, $url));
        }
    }
}

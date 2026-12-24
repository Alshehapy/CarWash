<?php

namespace App\Console\Commands;

use App\Models\Company;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * تدقيق عزل البيانات بين الشركات والفروع.
 *
 * يفحص العلاقات المتقاطعة التي قد تكشف تسريبًا أو تداخلًا:
 * - فاتورة تتبع فرع شركة أخرى.
 * - رصيد/حركة مخزون في فرع شركة أخرى.
 * - مستخدم مرتبط بفرع شركة أخرى.
 * - اشتراك عميل من شركة أخرى.
 * - عمولة موظف من شركة أخرى.
 * - ...
 * يجب أن تكون كل النتائج صفرًا.
 */
class AuditTenancy extends Command
{
    protected $signature = 'lamaa:audit-tenancy';

    protected $description = 'فحص عزل بيانات الشركات والفروع وإظهار أي تداخل';

    public function handle(): int
    {
        $companies = Company::query()->orderBy('id')->get();

        $this->info('عدد الشركات: '.$companies->count());

        $this->newLine();
        $this->table(
            ['#', 'الشركة', 'الفروع', 'المستخدمون', 'العملاء', 'الفواتير', 'المخزون', 'الورديات', 'المصروفات'],
            $companies->map(fn (Company $c) => [
                $c->id,
                $c->name_ar,
                DB::table('branches')->where('company_id', $c->id)->count(),
                DB::table('users')->where('company_id', $c->id)->count(),
                DB::table('customers')->where('company_id', $c->id)->count(),
                DB::table('invoices')->where('company_id', $c->id)->count(),
                DB::table('stock_balances')->where('company_id', $c->id)->count(),
                DB::table('shifts')->where('company_id', $c->id)->count(),
                DB::table('expenses')->where('company_id', $c->id)->count(),
            ])->all()
        );

        $checks = [
            'فواتير في فرع شركة أخرى' => 'select count(*) as total from invoices i join branches b on b.id=i.branch_id where i.company_id <> b.company_id',
            'أرصدة مخزون في فرع شركة أخرى' => 'select count(*) as total from stock_balances s join branches b on b.id=s.branch_id where s.company_id <> b.company_id',
            'حركات مخزون في فرع شركة أخرى' => 'select count(*) as total from stock_movements m join branches b on b.id=m.branch_id where m.company_id <> b.company_id',
            'فواتير شراء في فرع شركة أخرى' => 'select count(*) as total from purchase_invoices p join branches b on b.id=p.branch_id where p.company_id <> b.company_id',
            'مصروفات على فرع شركة أخرى' => 'select count(*) as total from expenses e join branches b on b.id=e.branch_id where e.branch_id is not null and e.company_id <> b.company_id',
            'حجوزات في فرع شركة أخرى' => 'select count(*) as total from bookings bk join branches b on b.id=bk.branch_id where bk.company_id <> b.company_id',
            'نقل بين شركات مختلفة' => 'select count(*) as total from stock_transfers t join branches f on f.id=t.from_branch_id join branches d on d.id=t.to_branch_id where f.company_id <> d.company_id',
            'مستخدم مرتبط بفرع شركة أخرى' => 'select count(*) as total from branch_user bu join users u on u.id=bu.user_id join branches b on b.id=bu.branch_id where u.company_id <> b.company_id',
            'اشتراك عميل من شركة أخرى' => 'select count(*) as total from customer_subscriptions cs join customers c on c.id=cs.customer_id where cs.company_id <> c.company_id',
            'عمولة موظف من شركة أخرى' => 'select count(*) as total from commissions co join employees e on e.id=co.employee_id where co.company_id <> e.company_id',
            'استخدام اشتراك لفاتورة شركة أخرى' => 'select count(*) as total from subscription_usages su join invoices i on i.id=su.invoice_id where su.company_id <> i.company_id',
        ];

        $rows = [];
        $failures = 0;

        foreach ($checks as $label => $sql) {
            $count = (int) DB::selectOne($sql)->total;
            $rows[] = [$label, $count, $count === 0 ? 'سليم' : 'تداخل'];
            $failures += $count;
        }

        $this->newLine();
        $this->table(['فحص العزل', 'العدد', 'النتيجة'], $rows);

        $this->newLine();
        $this->info('تفصيل الفروع:');
        foreach ($companies as $company) {
            $branches = DB::table('branches')->where('company_id', $company->id)->get();
            $this->line(' • '.$company->name_ar);
            foreach ($branches as $branch) {
                $invoices = DB::table('invoices')->where('branch_id', $branch->id)->count();
                $stock = DB::table('stock_balances')->where('branch_id', $branch->id)->count();
                $this->line("    - {$branch->name} ({$branch->type}): فواتير={$invoices} أرصدة={$stock}");
            }
        }

        if ($failures > 0) {
            $this->error('يوجد تداخل في البيانات! راجع الجدول أعلاه.');

            return self::FAILURE;
        }

        $this->info('عزل البيانات سليم: لا يوجد أي تداخل بين الشركات أو الفروع.');

        return self::SUCCESS;
    }
}

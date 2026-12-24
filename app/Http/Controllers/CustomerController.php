<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Customer;
use App\Models\LoyaltyTransaction;
use App\Models\Vehicle;
use App\Models\VehicleClass;
use App\Models\WalletTransaction;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * إدارة العملاء: القائمة، ملف العميل، تعديل المحفظة، نقاط الولاء، وإضافة سيارة.
 * كل العمليات محمية بصلاحيات customers.* / vehicles.*.
 */
class CustomerController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $query = Customer::query()
            ->withCount(['vehicles', 'invoices'])
            ->with(['vehicles', 'subscriptions']);

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('vehicles', fn ($v) => $v->where('plate_number', 'like', "%{$search}%"));
            });
        }

        $customers = $query->latest()->paginate(20)->withQueryString();

        return view('company.customers.index', compact('customers'));
    }

    public function show(Request $request, Company $company, Customer $customer): View
    {
        $customer->load(['vehicles.vehicleClass', 'subscriptions.plan', 'walletTransactions', 'loyaltyTransactions']);

        $invoices = $customer->invoices()->latest('issued_at')->limit(15)->get();
        $classes = VehicleClass::query()->orderBy('sort_order')->get();

        return view('company.customers.show', compact('customer', 'invoices', 'classes'));
    }

    public function adjustWallet(Request $request, Company $company, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:credit,debit'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $customer, $company, $request): void {
            $locked = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $amount = (float) $data['amount'];

            if ($data['type'] === 'debit' && (float) $locked->wallet_balance < $amount) {
                throw ValidationException::withMessages(['amount' => 'رصيد المحفظة غير كافٍ.']);
            }

            $locked->wallet_balance = round((float) $locked->wallet_balance + ($data['type'] === 'credit' ? $amount : -$amount), 2);
            $locked->save();

            WalletTransaction::create([
                'company_id' => $company->id,
                'customer_id' => $locked->id,
                'type' => $data['type'],
                'amount' => $amount,
                'balance_after' => $locked->wallet_balance,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            app(AuditLogger::class)->log('wallet_'.$data['type'], 'customers', 'تعديل محفظة '.$locked->name, $locked);
        });

        return back()->with('status', 'تم تحديث رصيد المحفظة.');
    }

    public function adjustLoyalty(Request $request, Company $company, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:earn,redeem'],
            'points' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($data, $customer, $company): void {
            $locked = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $points = (int) $data['points'];

            if ($data['type'] === 'redeem' && $locked->loyalty_points < $points) {
                throw ValidationException::withMessages(['points' => 'نقاط الولاء غير كافية.']);
            }

            $locked->loyalty_points += $data['type'] === 'earn' ? $points : -$points;
            $locked->save();

            LoyaltyTransaction::create([
                'company_id' => $company->id,
                'customer_id' => $locked->id,
                'type' => $data['type'],
                'points' => $data['type'] === 'earn' ? $points : -$points,
                'balance_after' => $locked->loyalty_points,
            ]);
        });

        return back()->with('status', 'تم تحديث نقاط الولاء.');
    }

    public function storeVehicle(Request $request, Company $company, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'plate_number' => ['required', 'string', 'max:20'],
            'vehicle_class_id' => ['nullable', 'integer', 'exists:vehicle_classes,id'],
            'make' => ['nullable', 'string', 'max:50'],
            'model' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:30'],
        ]);

        $vehicle = Vehicle::create($data + ['company_id' => $company->id, 'customer_id' => $customer->id]);

        app(AuditLogger::class)->log('vehicle_created', 'customers', 'إضافة سيارة '.$vehicle->plate_number, $vehicle);

        return back()->with('status', 'تمت إضافة السيارة.');
    }
}

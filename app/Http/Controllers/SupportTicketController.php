<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\SupportTicket;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * دعم الشركة: عرض تذاكرها وإرسال تذكرة جديدة لفريق المنصة.
 */
class SupportTicketController extends Controller
{
    public function index(Request $request, Company $company): View
    {
        $tickets = SupportTicket::query()->with('user')->latest()->paginate(20);

        return view('company.support.index', compact('tickets'));
    }

    public function create(Request $request, Company $company): View
    {
        return view('company.support.create');
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
            'priority' => ['required', 'in:low,normal,high'],
        ]);

        $ticket = SupportTicket::create([
            'company_id' => $company->id,
            'user_id' => $request->user()->id,
            'subject' => $data['subject'],
            'message' => $data['message'],
            'priority' => $data['priority'],
            'status' => 'open',
        ]);

        app(AuditLogger::class)->log('support_created', 'support', 'تذكرة دعم: '.$ticket->subject, $ticket);

        return redirect()->route('company.support.index', ['company' => $company->slug])->with('status', 'تم إرسال التذكرة لفريق الدعم.');
    }
}

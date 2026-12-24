<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * دعم المنصة: عرض تذاكر الشركات والرد عليها وتغيير حالتها.
 */
class SupportController extends Controller
{
    public function index(Request $request): View
    {
        $query = SupportTicket::query()->with(['company', 'user'])->latest();

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        $tickets = $query->paginate(20)->withQueryString();

        $stats = [
            'open' => SupportTicket::query()->where('status', 'open')->count(),
            'replied' => SupportTicket::query()->where('status', 'replied')->count(),
            'closed' => SupportTicket::query()->where('status', 'closed')->count(),
        ];

        return view('platform.support.index', compact('tickets', 'stats'));
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $data = $request->validate([
            'admin_reply' => ['required', 'string', 'max:2000'],
            'status' => ['required', 'in:open,replied,closed'],
        ]);

        $ticket->update([
            'admin_reply' => $data['admin_reply'],
            'status' => $data['status'],
            'replied_at' => now(),
        ]);

        return back()->with('status', 'تم حفظ الرد.');
    }
}

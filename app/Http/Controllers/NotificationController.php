<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * مركز الإشعارات: عرض الإشعارات، تعليم إشعار كمقروء، وتعليم الكل كمقروء.
 * يعتمد على جدول notifications المدمج في Laravel.
 */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()->notifications()->latest()->paginate(25);

        return view('company.notifications.index', compact('notifications'));
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $record = $request->user()->notifications()->findOrFail($notification);
        $record->markAsRead();

        return $record->data['url']
            ? redirect($record->data['url'])
            : back();
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'تم تعليم كل الإشعارات كمقروءة.');
    }
}

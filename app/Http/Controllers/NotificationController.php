<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', ['notifications' => $request->user()->notifications()->latest()->paginate(20)]);
    }
    public function read(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();
        $data = $item->data;
        if (isset($data['appointment_id'])) { return redirect()->route('appointments.show', $data['appointment_id']); }
        if (isset($data['invoice_id'])) { return redirect()->route('billing.show', $data['invoice_id']); }
        if (isset($data['prescription_id'])) { return redirect()->route('prescriptions.show', $data['prescription_id']); }
        return redirect()->route('pharmacy.index');
    }
}

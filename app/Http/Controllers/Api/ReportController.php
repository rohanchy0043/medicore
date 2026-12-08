<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    private function dates(Request $request): array
    {
        $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        return [Carbon::parse($data['from'] ?? now()->startOfMonth())->startOfDay(), Carbon::parse($data['to'] ?? today())->endOfDay()];
    }
    public function revenue(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403); [$from, $to] = $this->dates($request);
        $payments = Payment::with('invoice.patient')->whereBetween('paid_at', [$from, $to])->orderBy('paid_at')->get();
        $netTotal = $payments->sum(fn ($payment) => $payment->type === 'refund' ? -(float) $payment->amount : (float) $payment->amount);
        return response()->json(['data' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'net_total' => (float) $netTotal, 'payments' => $payments]]);
    }
    public function appointments(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403); [$from, $to] = $this->dates($request);
        $rows = Appointment::with('patient', 'doctor.user')->whereBetween('starts_at', [$from, $to])->orderBy('starts_at')->get();
        return response()->json(['data' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'total' => $rows->count(), 'appointments' => $rows]]);
    }
    public function patients(Request $request): JsonResponse
    {
        abort_unless($request->user()->hasRole('super_admin'), 403); [$from, $to] = $this->dates($request);
        $rows = Patient::whereBetween('created_at', [$from, $to])->orderBy('created_at')->get();
        return response()->json(['data' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'total' => $rows->count(), 'patients' => $rows]]);
    }
}

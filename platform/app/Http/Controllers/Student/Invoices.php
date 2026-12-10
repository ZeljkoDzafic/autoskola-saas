<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Domain\Billing\Installments\InstallmentPlanService;
use App\Domain\Billing\Plans\EntitlementService;
use App\Domain\Billing\Plans\FeatureNotInPlan;
use App\Domain\Payments\OnlinePayments;
use App\Domain\Payments\PaymentGateway;
use App\Domain\Payments\PaymentRejected;
use App\Domain\Payments\PaymentsDisabled;
use App\Models\Invoice;
use App\Models\Student;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Racuni polaznika i online placanje (T-27). Povratak sa stranice banke ne mijenja stanje; jedini izvor istine je potpisani callback. */
final class Invoices
{
    public function index(Request $request, PaymentGateway $gateway, EntitlementService $plans, InstallmentPlanService $installments): View
    {
        $student = $this->student($request);
        $invoices = Invoice::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)
            ->where('invoice_status', '!=', 'draft')->orderByDesc('issued_on')->limit(50)->get();
        $online = $gateway->isUsable() && $plans->hasFeature($student->organization_id, 'online_payments');
        $rows = $invoices->map(function (Invoice $invoice) use ($installments, $student): array {
            $paid = InstallmentPlanService::money($invoice->payments()->where('organization_id', $student->organization_id)->where('payment_status', 'paid')->sum('amount'));

            return ['invoice' => $invoice, 'paid' => $paid, 'remaining' => bcsub(InstallmentPlanService::money($invoice->amount), $paid, 2), 'installments' => $installments->status($invoice)];
        });

        return view('student.invoices', ['rows' => $rows, 'online' => $online]);
    }

    public function pay(Request $request, string $invoice, OnlinePayments $payments, PaymentGateway $gateway): Response|RedirectResponse
    {
        $data = $request->validate(['installment' => ['nullable', 'boolean']]);
        $student = $this->student($request);
        $model = Invoice::query()->where('organization_id', $student->organization_id)->where('student_id', $student->id)->findOrFail($invoice);

        try {
            $intent = $payments->start($student, $model, (bool) ($data['installment'] ?? false));
            $checkout = $gateway->checkout($intent, [
                'name' => $student->full_name, 'email' => $student->email, 'locale' => $student->locale,
                'success_url' => route('student.invoices.return', ['result' => 'uspjeh']), 'cancel_url' => route('student.invoices.return', ['result' => 'otkazano']),
                'callback_url' => route('payments.monri.callback', ['organization' => $student->organization_id]),
            ]);
        } catch (PaymentsDisabled|PaymentRejected|FeatureNotInPlan $e) {
            return redirect()->route('student.invoices.index')->withErrors(['payment' => __('payonline.errors.'.($e instanceof PaymentRejected ? $e->reason : 'unavailable'))], 'default');
        }

        $request->attributes->set('csp_form_action', 'https://'.parse_url($checkout['action'], PHP_URL_HOST));

        return response()->view('student.pay-redirect', ['checkout' => $checkout, 'intent' => $intent])->header('Cache-Control', 'private, no-store');
    }

    public function returned(string $result): Response
    {
        return response()->view('student.pay-return', ['success' => $result === 'uspjeh'])->header('Cache-Control', 'private, no-store');
    }

    private function student(Request $request): Student
    {
        return Student::query()->where('organization_id', app(TenantContext::class)->id())->where('user_id', $request->user()?->id)->firstOrFail();
    }
}

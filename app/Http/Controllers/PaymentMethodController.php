<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;
use App\Http\Requests\StorePaymentMethodRequest;
use App\Http\Requests\UpdatePaymentMethodRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentMethodController extends Controller
{
    public function index()
    {
        $paymentMethods = Auth::user()->paymentMethods;
        return view('profile.banks-and-cards', compact('paymentMethods'));
    }

    public function create()
    {
        return view('profile.banks-and-cards');
    }

    public function store(StorePaymentMethodRequest $request)
    {
        $data = $request->validated();
        $user = Auth::user();
        $data['user_id'] = $user->id;
        $data['is_default'] = $request->boolean('is_default');
        $role = strtolower(trim((string) $user->role));

        // Handle card type fields
        if ($data['type'] === 'card' && isset($data['card_number'])) {
            if (in_array($role, ['seller', 'admin'], true) && ($data['card_type'] ?? null) === 'gcash') {
                $data['payout_account_number'] = $data['card_number'];
            }

            // Extract last 4 digits before masking
            $cleaned = str_replace(' ', '', $data['card_number']);
            $data['card_last_four'] = substr($cleaned, -4);
            // Mask the card number
            $data['card_number'] = $this->maskCardNumber($data['card_number']);
        }

        // If this is set as default, unset other defaults
        if ($data['is_default']) {
            $user->paymentMethods()->update(['is_default' => false]);
        }

        PaymentMethod::create($data);

        $redirect = $request->routeIs('admin.financial.bank-cards.store')
            ? redirect()->to(route('admin.financial.bank-cards', [], false))
            : $this->paymentMethodsRedirect();

        return $redirect->with('success', 'Payment method added successfully!');
    }

    public function show(PaymentMethod $paymentMethod)
    {
        $this->authorize('view', $paymentMethod);
        return response()->json($paymentMethod);
    }

    public function edit(PaymentMethod $paymentMethod)
    {
        $this->authorize('update', $paymentMethod);
        return view('profile.banks-and-cards', compact('paymentMethod'));
    }

    public function update(UpdatePaymentMethodRequest $request, PaymentMethod $paymentMethod)
    {
        $this->authorize('update', $paymentMethod);

        $data = $request->validated();
        $user = Auth::user();
        $role = strtolower(trim((string) $user->role));

        // Handle card type fields
        if ($data['type'] === 'card' && isset($data['card_number'])) {
            if (
                in_array($role, ['seller', 'admin'], true)
                && ($data['card_type'] ?? null) === 'gcash'
                && ! preg_match('/^\*{4}\s+\*{4}\s+\*{4}\s+\d{4}$/', trim($data['card_number']))
            ) {
                $data['payout_account_number'] = $data['card_number'];
            }

            // Extract last 4 digits before masking
            $cleaned = str_replace(' ', '', $data['card_number']);
            $data['card_last_four'] = substr($cleaned, -4);
            // Mask the card number
            $data['card_number'] = $this->maskCardNumber($data['card_number']);
        }

        // If this is set as default, unset other defaults
        if ($data['is_default']) {
            $user->paymentMethods()->where('id', '!=', $paymentMethod->id)->update(['is_default' => false]);
        }

        $paymentMethod->update($data);

        return $this->paymentMethodsRedirect()->with('success', 'Payment method updated successfully!');
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        $this->authorize('delete', $paymentMethod);
        $user = Auth::user();
        $label = $paymentMethod->type === 'card'
            ? match ($paymentMethod->card_type) {
                'gcash' => 'GCash',
                'maya' => 'Maya',
                'bdo' => 'BDO',
                default => 'Card',
            }
            : ($paymentMethod->bank_name ?: 'Bank account');
        $lastFour = $paymentMethod->type === 'card'
            ? ($paymentMethod->card_last_four ?: substr((string) $paymentMethod->card_number, -4))
            : substr((string) $paymentMethod->account_number, -4);

        $paymentMethod->delete();

        $message = blank($lastFour)
            ? "{$label} payment method was deleted."
            : "{$label} ending in {$lastFour} was deleted.";

        return $this->paymentMethodsRedirect()->with('success', $message);
    }

    public function setDefault(PaymentMethod $paymentMethod)
    {
        $this->authorize('update', $paymentMethod);
        $user = Auth::user();

        // Unset all defaults first
        $user->paymentMethods()->update(['is_default' => false]);

        // Set this one as default
        $paymentMethod->update(['is_default' => true]);

        return $this->paymentMethodsRedirect()->with('success', 'Default payment method updated!');
    }

    private function paymentMethodsRedirect(): RedirectResponse
    {
        return match (strtolower(trim((string) Auth::user()->role))) {
            'seller' => redirect()->to(route('seller.bank_accounts', [], false)),
            'admin' => redirect()->to(route('admin.financial.bank-cards', [], false)),
            default => redirect()->to(route('profile.banks', [], false)),
        };
    }

    private function maskCardNumber($cardNumber)
    {
        // Remove spaces and mask the number
        $cleaned = str_replace(' ', '', $cardNumber);
        return '**** **** **** ' . substr($cleaned, -4);
    }
}

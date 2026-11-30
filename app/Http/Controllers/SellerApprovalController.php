<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class SellerApprovalController extends Controller
{
    /**
     * Show the seller approval request page
     */
    public function show()
    {
        $user = Auth::user();

        // Ensure user is a seller
        if ($user->role !== 'seller') {
            return redirect()->route('home')->with('error', 'Only sellers can access this page.');
        }

        return view('seller.approval-request', ['user' => $user]);
    }

    /**
     * Store the seller approval request
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        // Ensure user is a seller
        if ($user->role !== 'seller') {
            return redirect()->route('home')->with('error', 'Only sellers can access this page.');
        }

        if ($user->seller_status === 'approved') {
            return redirect()->route('seller.dashboard');
        }

        if ($user->seller_status === 'pending' && $user->seller_request_date) {
            return redirect()->route('seller.approval.show')
                ->with('warning', 'Your seller application is already waiting for admin approval.');
        }

        // Validate the request
        $validated = $request->validate([
            'shop_name' => 'required|string|max:100',
            'business_type' => 'required|string|max:100',
            'shop_description' => 'required|string|max:1000',
            'permit_letter' => [
                $user->permit_letter_path ? 'nullable' : 'required',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:5120',
            ],
        ]);

        if ($request->hasFile('permit_letter')) {
            if ($user->permit_letter_path) {
                Storage::disk('public')->delete($user->permit_letter_path);
            }

            $validated['permit_letter_path'] = $request->file('permit_letter')
                ->store('seller-permit-letters', 'public');
        }

        // Update the user with seller approval request data
        $user->update([
            'shop_name' => $validated['shop_name'],
            'business_type' => $validated['business_type'],
            'shop_description' => $validated['shop_description'],
            'permit_letter_path' => $validated['permit_letter_path'] ?? $user->permit_letter_path,
            'seller_status' => 'pending',
            'seller_rejection_reason' => null,
            'seller_request_date' => now(),
            'is_approved' => false,
        ]);

        return redirect()->route('seller.approval.show')
            ->with('success', 'Your seller application has been submitted and is waiting for admin approval.');
    }
}

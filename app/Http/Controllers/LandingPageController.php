<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LandingPageController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $topProducts = Product::query()
            ->with(['category', 'seller'])
            ->withSum('orderItems as sold_quantity', 'quantity')
            ->where('stock', '>', 0)
            ->where(function ($query) {
                $query->whereNull('seller_id')
                    ->orWhereHas('seller', function ($sellerQuery) {
                        $sellerQuery->whereNotNull('email_verified_at');
                    });
            })
            ->where(function ($query) {
                $query->where('is_arindo', false)
                    ->orWhereNull('is_arindo');
            })
            ->orderByDesc('sold_quantity')
            ->orderByDesc('created_at')
            ->take(6)
            ->get();

        return view('landing.index', compact('topProducts'));
    }
}

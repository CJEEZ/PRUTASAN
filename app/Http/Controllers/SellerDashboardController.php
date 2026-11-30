<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Order;
use App\Models\User;
use App\Models\Withdrawal;
use App\Models\Product;
use App\Models\Inquiry;
use App\Models\DriverApplication;
use App\Models\Shipment;
use App\Services\SellerWithdrawalBalance;
use App\Services\SalesReportCsv;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SellerDashboardController extends Controller
{
    /**
     * Show seller income breakdown and payout history.
     */
    public function myIncome(Request $request)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'seller') {
            abort(403);
        }
        $sellerId = $user->id;

        // Total sales
        $totalSales = \App\Models\OrderItem::whereHas('product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })->sum('subtotal');

        // Sales analytics data
        $now = Carbon::now();

        // Monthly sales for the last 12 months
        $monthlySales = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = $now->copy()->subMonths($i);
            $monthTotal = \App\Models\OrderItem::whereHas('product', function ($q) use ($sellerId) {
                $q->where('seller_id', $sellerId);
            })->whereHas('order', function ($query) use ($month) {
                $query->whereYear('created_at', $month->year)
                      ->whereMonth('created_at', $month->month);
            })->sum('subtotal');

            $monthlySales[] = [
                'month' => $month->format('M Y'),
                'amount' => $monthTotal,
                'orders' => \App\Models\Order::whereHas('items.product', function ($q) use ($sellerId) {
                    $q->where('seller_id', $sellerId);
                })->whereYear('created_at', $month->year)
                  ->whereMonth('created_at', $month->month)
                  ->distinct()->count(),
            ];
        }

        // Weekly sales for the last 8 weeks
        $weeklySales = [];
        for ($i = 7; $i >= 0; $i--) {
            $weekStart = $now->copy()->subWeeks($i)->startOfWeek();
            $weekEnd = $weekStart->copy()->endOfWeek();

            $weekTotal = \App\Models\OrderItem::whereHas('product', function ($q) use ($sellerId) {
                $q->where('seller_id', $sellerId);
            })->whereHas('order', function ($query) use ($weekStart, $weekEnd) {
                $query->whereBetween('created_at', [$weekStart, $weekEnd]);
            })->sum('subtotal');

            $weeklySales[] = [
                'week' => 'Week ' . $weekStart->format('W'),
                'amount' => $weekTotal,
                'period' => $weekStart->format('M d') . ' - ' . $weekEnd->format('M d'),
            ];
        }

        // Top selling products
        $topProducts = \App\Models\OrderItem::select('product_id', \DB::raw('SUM(quantity) as total_quantity'), \DB::raw('SUM(subtotal) as total_revenue'))
            ->whereHas('product', function ($q) use ($sellerId) {
                $q->where('seller_id', $sellerId);
            })
            ->with('product')
            ->groupBy('product_id')
            ->orderBy('total_revenue', 'desc')
            ->take(10)
            ->get();

        // Sales by category
        $salesByCategory = \App\Models\OrderItem::select('products.category_id', \DB::raw('SUM(order_items.subtotal) as total_revenue'), \DB::raw('SUM(order_items.quantity) as total_quantity'))
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->where('products.seller_id', $sellerId)
            ->with('product.category')
            ->groupBy('products.category_id')
            ->orderBy('total_revenue', 'desc')
            ->get()
            ->map(function ($item) {
                return [
                    'category' => $item->product->category->name ?? 'Unknown',
                    'revenue' => $item->total_revenue,
                    'quantity' => $item->total_quantity,
                ];
            });

        // Recent sales (last 30 days)
        $recentSales = \App\Models\Order::whereHas('items.product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })
        ->with(['items.product', 'user', 'shipment'])
        ->where('created_at', '>=', $now->copy()->subDays(30))
        ->orderBy('created_at', 'desc')
        ->take(20)
        ->get();

        // Performance metrics
        $thisMonth = $now->copy()->startOfMonth();
        $lastMonth = $now->copy()->subMonth()->startOfMonth();

        $thisMonthRevenue = \App\Models\OrderItem::whereHas('product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })->whereHas('order', function ($query) use ($thisMonth) {
            $query->where('created_at', '>=', $thisMonth);
        })->sum('subtotal');

        $lastMonthRevenue = \App\Models\OrderItem::whereHas('product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })->whereHas('order', function ($query) use ($lastMonth, $thisMonth) {
            $query->where('created_at', '>=', $lastMonth)
                  ->where('created_at', '<', $thisMonth);
        })->sum('subtotal');

        $revenueGrowth = $lastMonthRevenue > 0 ? (($thisMonthRevenue - $lastMonthRevenue) / $lastMonthRevenue) * 100 : 0;

        // Average order value
        $totalOrders = \App\Models\Order::whereHas('items.product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })->count();

        $averageOrderValue = $totalOrders > 0 ? $totalSales / $totalOrders : 0;

        $payouts = Withdrawal::where('seller_id', $sellerId)->latest()->take(10)->get();
        $withdrawableBalance = app(SellerWithdrawalBalance::class)->availableInCents($sellerId) / 100;
        $payoutPaymentMethods = $user->paymentMethods()
            ->availableForSellerWithdrawal()
            ->latest()
            ->get();

        // Get seller record for bank account info
        $seller = $user->seller ?? $user;
        $payoutHistory = $payouts;

        return view('seller.income', compact(
            'seller',
            'totalSales',
            'payouts',
            'payoutHistory',
            'withdrawableBalance',
            'payoutPaymentMethods',
            'monthlySales',
            'weeklySales',
            'topProducts',
            'salesByCategory',
            'recentSales',
            'thisMonthRevenue',
            'lastMonthRevenue',
            'revenueGrowth',
            'averageOrderValue',
            'totalOrders'
        ));
    }
    /**
     * Show edit product form for seller.
     */
    public function editProduct($id)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'seller') {
            abort(403);
        }
        $product = \App\Models\Product::where('seller_id', $user->id)->findOrFail($id);
        $categories = \App\Models\Category::all();
        return view('seller.product_edit', compact('product', 'categories'));
    }

    /**
     * Update product for seller.
     */
    public function updateProduct(Request $request, $id)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'seller') {
            abort(403);
        }
        $product = \App\Models\Product::where('seller_id', $user->id)->findOrFail($id);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => $product->is_arindo
                ? ['sometimes', 'integer', 'min:0']
                : ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'category_id' => ['required', 'exists:categories,id'],
            'unit' => ['required', 'string'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'is_arindo' => ['nullable', 'boolean'],
            'loan_amount' => ['nullable', 'numeric', 'min:0'],
            'term_years' => ['nullable', 'integer', 'min:1'],
            'expiration_date' => ['nullable', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'map_location' => ['nullable', 'string', 'max:255'],
            'crop_yield_description' => ['nullable', 'string'],
            'land_photo_urls' => ['nullable', 'string'],
            'land_photo_uploads' => ['nullable', 'array', 'max:10'],
            'land_photo_uploads.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'soil_report_url' => ['nullable', 'url'],
            'soil_report_file' => ['nullable', 'file', 'mimes:pdf,jpeg,jpg,png', 'max:10240'],
            'legal_document_url' => ['nullable', 'url'],
            'legal_document_file' => ['nullable', 'file', 'mimes:pdf,jpeg,jpg,png,webp', 'max:10240'],
        ]);
        $landPhotoUrls = collect(explode("\n", $data['land_photo_urls'] ?? ''))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();
        if ($request->boolean('is_arindo')) {
            foreach ($request->file('land_photo_uploads', []) as $photo) {
                $path = $photo->store('arindo/land-photos', 'public');
                $landPhotoUrls->push(Storage::disk('public')->url($path));
            }
        }

        $data['land_photo_urls'] = $landPhotoUrls->all();
        unset($data['land_photo_uploads'], $data['soil_report_file'], $data['legal_document_file']);
        if ($request->boolean('is_arindo') && $request->hasFile('soil_report_file')) {
            $path = $request->file('soil_report_file')->store('arindo/soil-reports', 'public');
            $data['soil_report_url'] = Storage::disk('public')->url($path);
        }
        if ($request->boolean('is_arindo') && $request->hasFile('legal_document_file')) {
            $this->deleteStoredPublicFile($product->legal_document_url);
            $path = $request->file('legal_document_file')->store('arindo/legal-documents', 'public');
            $data['legal_document_url'] = Storage::disk('public')->url($path);
        }
        unset($data['image']);
        if ($request->hasFile('image')) {
            $this->deleteStoredPublicFile($product->image_url);
            $path = $request->file('image')->store('products', 'public');
            $data['image_url'] = asset('storage/' . $path);
        }
        $data['is_arindo'] = $request->has('is_arindo');
        if ($data['is_arindo'] && $product->arindo_status !== 'available_for_arindo') {
            $data['arindo_status'] = 'pending_verification';
        }
        $product->update($data);
        return redirect()->route('seller.products')->with('success', 'Product updated successfully!');
    }

    /**
     * Delete product for seller.
     */
    public function deleteProduct($id)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'seller') {
            abort(403);
        }
        $product = \App\Models\Product::where('seller_id', $user->id)->findOrFail($id);
        $this->deleteStoredPublicFile($product->image_url);
        $this->deleteStoredPublicFile($product->legal_document_url);
        $product->delete();
        return redirect()->route('seller.products')->with('success', 'Product deleted successfully!');
    }

    private function deleteStoredPublicFile(?string $fileUrl): void
    {
        if (!$fileUrl) {
            return;
        }

        $path = parse_url($fileUrl, PHP_URL_PATH);
        if (!$path || !Str::startsWith($path, '/storage/')) {
            return;
        }

        Storage::disk('public')->delete(Str::after($path, '/storage/'));
    }
    /**
     * Display seller dashboard with sales summary and inventory.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        // Only users with role "seller" may access this dashboard
        if (! $user || ($user->role !== 'seller')) {
            abort(403);
        }

        // Sales summary only for this seller
        $sellerId = $user->id;

        // Seller's products
        $inventory = Product::where('seller_id', $sellerId)
            ->select('id', 'name', 'stock', 'price')
            ->orderBy('name')
            ->get();

        $communicationTickets = Inquiry::where(function ($query) use ($user) {
            $query->where('user_id', $user->id)
                ->orWhere('email', $user->email)
                ->orWhere('target_role', 'seller');
        })->latest()->take(4)->get();

        // Total revenue for seller: sum of order_item.subtotal where product.seller_id = seller
        $totalSales = \App\Models\OrderItem::whereHas('product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })->sum('subtotal');

        // Count distinct orders that include seller's products
        $ordersCount = \App\Models\Order::whereHas('items.product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })->distinct()->count();

        $pendingOrdersCount = \App\Models\Order::whereHas('items.product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })->whereIn('status', ['pending', 'processing'])->distinct()->count();

        $lowStockItems = Product::where('seller_id', $sellerId)
            ->where('stock', '<=', 5)
            ->count();

        $totalRevenueLast30Days = \App\Models\OrderItem::whereHas('product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })->whereHas('order', function ($query) {
            $query->where('created_at', '>=', Carbon::now()->subDays(30));
        })->sum('subtotal');

        $startMonth = Carbon::now()->startOfMonth()->subMonths(5);
        $monthlySales = [];
        for ($i = 0; $i < 6; $i++) {
            $month = $startMonth->copy()->addMonths($i);
            $monthTotal = \App\Models\OrderItem::whereHas('product', function ($q) use ($sellerId) {
                $q->where('seller_id', $sellerId);
            })->whereHas('order', function ($query) use ($month) {
                $query->whereYear('created_at', $month->year)
                      ->whereMonth('created_at', $month->month);
            })->sum('subtotal');

            $monthlySales[] = [
                'label' => $month->format('M'),
                'amount' => $monthTotal,
            ];
        }

        $payoutPaymentMethods = $user->paymentMethods()
            ->availableForSellerWithdrawal()
            ->latest()
            ->get();
        $payoutAccountLinked = $payoutPaymentMethods->isNotEmpty();
        $withdrawableBalance = app(SellerWithdrawalBalance::class)->availableInCents($sellerId) / 100;
        $withdrawalRequests = Withdrawal::where('seller_id', $sellerId)->latest()->take(5)->get();

        // Recent orders that include this seller's products
        $recentOrders = \App\Models\Order::whereHas('items.product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })->with('shipment')->orderBy('created_at', 'desc')->take(5)->get();

        // Additional seller center features data
        $totalProducts = Product::where('seller_id', $sellerId)->count();
        $categoriesCount = Product::where('seller_id', $sellerId)
            ->distinct('category_id')
            ->count('category_id');
        $lowStockProducts = Product::where('seller_id', $sellerId)
            ->where('stock', '<=', 5)
            ->count();
        $outOfStockProducts = Product::where('seller_id', $sellerId)
            ->where('stock', '=', 0)
            ->count();

        // Top performing products (by revenue)
        $topProducts = \App\Models\OrderItem::whereHas('product', function ($q) use ($sellerId) {
                $q->where('seller_id', $sellerId);
            })
            ->select('product_id', \DB::raw('SUM(quantity) as total_quantity'), \DB::raw('SUM(subtotal) as total_revenue'))
            ->with('product')
            ->groupBy('product_id')
            ->orderByDesc('total_revenue')
            ->take(3)
            ->get();

        // Recent activities (orders and product updates)
        $recentActivities = collect();

        // Recent orders
        $recentOrderActivities = \App\Models\Order::whereHas('items.product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })
        ->select('id', 'created_at', 'status')
        ->with('shipment')
        ->orderBy('created_at', 'desc')
        ->take(3)
        ->get()
        ->map(function ($order) {
            return [
                'type' => 'order',
                'title' => 'New Order #' . $order->id,
                'description' => 'Order status: ' . ucfirst(str_replace('_', ' ', $order->sellerVisibleStatus())),
                'time' => $order->created_at,
                'icon' => '📦'
            ];
        });

        $recentActivities = $recentActivities->merge($recentOrderActivities);

        // Recent product additions
        $recentProductActivities = Product::where('seller_id', $sellerId)
            ->select('id', 'name', 'created_at')
            ->orderBy('created_at', 'desc')
            ->take(2)
            ->get()
            ->map(function ($product) {
                return [
                    'type' => 'product',
                    'title' => 'New Product Added',
                    'description' => $product->name,
                    'time' => $product->created_at,
                    'icon' => '🛍️'
                ];
            });

        $recentActivities = $recentActivities->merge($recentProductActivities)->sortByDesc('time')->take(5);

        // Get seller record for bank account info
        $seller = $user->seller ?? $user;
        $paymentMethods = $user->paymentMethods()->latest()->get();
        $driverApplications = DriverApplication::with('user')->latest()->take(6)->get();

        // Render user-facing seller dashboard
        return view('seller.dashboard', compact(
            'seller',
            'totalSales',
            'ordersCount',
            'recentOrders',
            'inventory',
            'pendingOrdersCount',
            'lowStockItems',
            'totalRevenueLast30Days',
            'monthlySales',
            'payoutAccountLinked',
            'payoutPaymentMethods',
            'withdrawableBalance',
            'withdrawalRequests',
            'totalProducts',
            'categoriesCount',
            'lowStockProducts',
            'outOfStockProducts',
            'topProducts',
            'recentActivities',
            'communicationTickets',
            'paymentMethods',
            'driverApplications'
        ));
    }

    public function salesReport(Request $request)
    {
        $seller = Auth::user();
        abort_unless($seller && $seller->role === 'seller', 403);

        $dates = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before_or_equal:today'],
        ]);

        $startDate = Carbon::createFromFormat('Y-m-d', $dates['start_date'])->startOfDay();
        $endDate = Carbon::createFromFormat('Y-m-d', $dates['end_date'])->endOfDay();

        $salesReport = app(SalesReportCsv::class);
        $items = $salesReport->query($startDate, $endDate, (int) $seller->id);

        $filename = \sprintf(
            'seller-sales-%s-to-%s.csv',
            $dates['start_date'],
            $dates['end_date']
        );

        return $salesReport->download($items, $filename);
    }

    /**
     * Show seller orders listing (only orders containing this seller's products)
     */
    public function orders(Request $request)
    {
        $user = Auth::user();

        if (! $user || $user->role !== 'seller') {
            abort(403);
        }

        $sellerId = $user->id;

        $orders = \App\Models\Order::whereHas('items.product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })->with(['shipment.driver.latestDriverApplication'])->orderBy('created_at', 'desc')->paginate(20);

        return view('seller.orders', compact('orders'));
    }

    /**
     * Show seller order detail (only orders containing this seller's products)
     */
    public function orderDetail($id)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'seller') {
            abort(403);
        }
        $sellerId = $user->id;
        $order = \App\Models\Order::whereHas('items.product', function ($q) use ($sellerId) {
            $q->where('seller_id', $sellerId);
        })->with(['items.product', 'shipment.driver.latestDriverApplication'])->findOrFail($id);
        return view('seller.order_detail', compact('order'));
    }

    public function updateOrderStatus(Request $request, $id)
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'seller', 403);

        $order = Order::whereHas('items.product', function ($query) use ($user) {
            $query->where('seller_id', $user->id);
        })->with('shipment.driver.latestDriverApplication')->findOrFail($id);

        if (! $order->canSellerUpdateStatus()) {
            return back()->with('error', 'This order is closed and can no longer be updated.');
        }

        $statusRule = $order->isFarmPickup()
            ? 'in:pending,preparing,ready_for_pickup,delivered,cancelled'
            : 'in:pending,preparing,ready_for_pickup,shipped,in_transit,out_for_delivery,delivered,cancelled';
        $data = $request->validate([
            'status' => ['required', $statusRule],
            'tracking_number' => ['nullable', 'string', 'max:255'],
            'carrier' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($order, $data): void {
            $order->update(['status' => $data['status']]);

            $shipmentStatuses = ['ready_for_pickup', 'shipped', 'in_transit', 'out_for_delivery', 'delivered'];
            if (! $order->isFarmPickup() && ($order->shipment || in_array($data['status'], $shipmentStatuses, true) || filled($data['tracking_number'] ?? null))) {
                $shipment = $order->shipment ?? new Shipment(['order_id' => $order->id]);

                if (filled($data['tracking_number'] ?? null)) {
                    $shipment->tracking_number = $data['tracking_number'];
                }

                $riderVehicleType = $order->shipment?->driver?->latestDriverApplication?->vehicle_type_label;
                if (filled($data['carrier'] ?? null)) {
                    $shipment->carrier = $data['carrier'];
                } elseif (filled($riderVehicleType)) {
                    $shipment->carrier = $riderVehicleType;
                }

                $shipment->status = $data['status'];
                if (
                    $data['status'] === 'delivered'
                    && $shipment->driver_id !== null
                    && $shipment->driver_commission_amount !== null
                    && $shipment->driver_commission_earned_at === null
                ) {
                    $shipment->driver_commission_earned_at = now();
                }
                if (in_array($data['status'], $shipmentStatuses, true) && ! $shipment->shipped_at) {
                    $shipment->shipped_at = now();
                }

                $shipment->save();
            }
        });

        $statusLabel = match ($data['status']) {
            'ready_for_pickup' => $order->isFarmPickup() ? 'Ready for Farm Pickup' : 'Ready to Ship',
            'shipped' => 'Shipped',
            'in_transit' => 'In Transit',
            'out_for_delivery' => 'Out for Delivery',
            'delivered' => $order->isFarmPickup() ? 'Picked Up by Customer' : 'Delivered',
            'preparing' => 'Preparing',
            'cancelled' => 'Cancelled',
            default => 'Pending',
        };
        \App\Models\Notification::create([
            'user_id' => $order->user_id,
            'type' => 'order_update',
            'title' => 'Order status updated',
            'message' => 'Your order ' . $order->order_number . ' is now ' . $statusLabel . '.',
            'order_id' => $order->id,
        ]);

        return back()->with('success', 'Order status updated to ' . $statusLabel . '. The customer has been notified.');
    }

    public function withdraw(Request $request)
    {
        $user = Auth::user();

        if (! $user || $user->role !== 'seller') {
            abort(403);
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'decimal:0,2'],
            'payment_method_id' => [
                'required',
                'integer',
                Rule::exists('payment_methods', 'id')->where(function ($query) use ($user) {
                    $query->where('user_id', $user->id)
                        ->whereNull('deleted_at')
                        ->where(function ($query) {
                            $query->where('type', 'bank')
                                ->orWhere(function ($query) {
                                    $query->where('type', 'card')
                                        ->where('card_type', 'gcash');
                                });
                        });
                }),
            ],
        ]);

        DB::transaction(function () use ($user, $validated): void {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $amountInCents = (int) round((float) $validated['amount'] * 100);
            $availableInCents = app(SellerWithdrawalBalance::class)->availableInCents($user->id);

            if ($amountInCents > $availableInCents) {
                throw ValidationException::withMessages([
                    'amount' => 'The requested amount exceeds your available withdrawal balance.',
                ]);
            }

            $paymentMethod = $user->paymentMethods()
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->findOrFail($validated['payment_method_id']);

            if ($paymentMethod->type === 'bank') {
                $destination = [
                    'bank_name' => $paymentMethod->bank_name,
                    'account_name' => $paymentMethod->account_name,
                    'account_number' => $paymentMethod->account_number,
                ];
                $complete = ! blank($destination['bank_name'])
                    && ! blank($destination['account_name'])
                    && ! blank($destination['account_number']);
            } elseif ($paymentMethod->type === 'card' && $paymentMethod->card_type === 'gcash') {
                $destination = [
                    'bank_name' => 'GCash',
                    'account_name' => $paymentMethod->card_holder_name,
                    'account_number' => $paymentMethod->payout_account_number,
                ];
                $complete = ! blank($destination['account_name'])
                    && ! blank($destination['account_number']);
            } else {
                $complete = false;
                $destination = [];
            }

            if (! $complete) {
                throw ValidationException::withMessages([
                    'payment_method_id' => 'Select a bank or GCash account with complete payout details. Older GCash accounts must be re-added to enable withdrawals.',
                ]);
            }

            Withdrawal::create([
                'seller_id' => $user->id,
                'payment_method_id' => $paymentMethod->id,
                'amount' => number_format($amountInCents / 100, 2, '.', ''),
                'bank_name' => $destination['bank_name'],
                'account_name' => $destination['account_name'],
                'account_number' => $destination['account_number'],
                'status' => 'pending',
            ]);
        });

        return redirect()->route('seller.dashboard')->with('success', 'Withdrawal request submitted for admin review.');
    }

    /**
     * Show the Start Selling dashboard inside the user profile.
     * If the user is already a seller show quick stats and link to full seller dashboard.
     */
    public function start(Request $request)
    {
        $user = Auth::user();
        // Basic info for non-sellers: show welcome CTA
        if (! $user || $user->role !== 'seller') {
            return view('seller.start_dashboard', ['user' => $user]);
        }
        // For existing sellers redirect to the main seller dashboard (user-facing)
        return redirect()->route('seller.dashboard');
    }

    /**
     * Show seller onboarding page.
     */
    public function onboarding(Request $request)
    {
        $user = Auth::user();

        // Only authenticated users can access onboarding
        if (! $user) {
            return redirect()->route('register')->with('error', 'Please log in to become a seller.');
        }

        // If already a seller, redirect to dashboard
        if ($user->role === 'seller') {
            return redirect()->route('seller.dashboard');
        }

        // Show onboarding page for non-sellers
        return view('seller.onboarding', ['user' => $user]);
    }

    /**
     * Process seller onboarding - convert user to seller role.
     */
    public function processOnboarding(Request $request)
    {
        $user = Auth::user();

        // Only authenticated users can process onboarding
        if (! $user) {
            return redirect()->route('login');
        }

        // If already a seller, redirect to dashboard
        if ($user->role === 'seller') {
            return redirect()->route('seller.dashboard');
        }

        // Update user role to seller
        $user->update(['role' => 'seller']);

        // Redirect to seller approval page
        return redirect()->route('seller.approval.show')->with('success', 'You are now a seller! Please complete your seller profile.');
    }

    /**
     * Show seller product listing.
     */
    public function products(Request $request)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'seller') {
            abort(403);
        }
        $sellerId = $user->id;
        $products = \App\Models\Product::where('seller_id', $sellerId)->orderBy('name')->paginate(20);
        return view('seller.products', compact('products'));
    }

    /**
     * Show add product form for seller.
     */
    public function addProduct()
    {
        return $this->showProductForm(false);
    }

    public function addArindoProduct()
    {
        return $this->showProductForm(true);
    }

    private function showProductForm(bool $isArindo)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'seller') {
            abort(403);
        }
        $categories = \App\Models\Category::all();
        return view('seller.product_add', compact('categories', 'isArindo'));
    }

    /**
     * Show seller Arindo property listings.
     */
    public function arindoProperties()
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'seller') {
            abort(403);
        }

        $sellerId = $user->id;
        $properties = Product::where('seller_id', $sellerId)
            ->where('is_arindo', true)
            ->orderByDesc('created_at')
            ->get();

        $summary = [
            'total' => $properties->count(),
            'pending' => $properties->where('arindo_status', 'pending_verification')->count(),
            'active' => $properties->where('arindo_status', 'available_for_arindo')->count(),
            'pawned' => $properties->where('arindo_status', 'pawned')->count(),
        ];

        return view('seller.arindo_properties', compact('properties', 'summary'));
    }

    /**
     * Store new product for seller.
     */
    public function storeProduct(Request $request)
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'seller') {
            abort(403);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'category_id' => ['required', 'exists:categories,id'],
            'unit' => ['required', 'string'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        if ($request->has('is_arindo')) {
            $data = array_merge($data, $request->validate([
                'is_arindo' => ['required', 'accepted'],
                'loan_amount' => ['nullable', 'numeric', 'min:0'],
                'term_years' => ['nullable', 'integer', 'min:1'],
                'expiration_date' => ['nullable', 'date'],
                'location' => ['nullable', 'string', 'max:255'],
                'postal_code' => ['nullable', 'string', 'max:20'],
                'map_location' => ['nullable', 'string', 'max:255'],
                'crop_yield_description' => ['nullable', 'string'],
                'land_photo_urls' => ['nullable', 'string'],
                'land_photo_uploads' => ['nullable', 'array', 'max:10'],
                'land_photo_uploads.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
                'soil_report_url' => ['nullable', 'url'],
                'soil_report_file' => ['nullable', 'file', 'mimes:pdf,jpeg,jpg,png', 'max:10240'],
                'legal_document_url' => ['nullable', 'url'],
                'legal_document_file' => ['nullable', 'file', 'mimes:pdf,jpeg,jpg,png,webp', 'max:10240'],
            ]));
        }
        $landPhotoUrls = collect(explode("\n", $data['land_photo_urls'] ?? ''))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();
        if ($request->boolean('is_arindo')) {
            foreach ($request->file('land_photo_uploads', []) as $photo) {
                $path = $photo->store('arindo/land-photos', 'public');
                $landPhotoUrls->push(Storage::disk('public')->url($path));
            }
        }

        $data['land_photo_urls'] = $landPhotoUrls->all();
        unset($data['land_photo_uploads'], $data['soil_report_file'], $data['legal_document_file']);
        if ($request->boolean('is_arindo') && $request->hasFile('soil_report_file')) {
            $path = $request->file('soil_report_file')->store('arindo/soil-reports', 'public');
            $data['soil_report_url'] = Storage::disk('public')->url($path);
        }
        if ($request->boolean('is_arindo') && $request->hasFile('legal_document_file')) {
            $path = $request->file('legal_document_file')->store('arindo/legal-documents', 'public');
            $data['legal_document_url'] = Storage::disk('public')->url($path);
        }
        unset($data['image']);
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $data['image_url'] = asset('storage/' . $path);
        }
        $data['seller_id'] = $user->id;
        $data['is_arindo'] = $request->has('is_arindo');
        $data['arindo_status'] = $data['is_arindo'] ? 'pending_verification' : 'available';
        \App\Models\Product::create($data);
        return redirect()->route('seller.products')->with('success', 'Product added successfully!');
    }
}

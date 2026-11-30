<?php

namespace App\Http\Controllers;

use App\Events\RiderLocationUpdated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\Shipment;
use App\Models\Notification;
use App\Models\Order;
use App\Services\GeocodingService;
use App\Services\RiderCommissionRate;
use Illuminate\Validation\ValidationException;

class DriverController extends Controller
{
    private const CLAIMABLE_SHIPMENT_STATUSES = [
        'ready_for_pickup',
        'shipped',
        'in_transit',
        'out_for_delivery',
    ];

    public function dashboard(GeocodingService $geocoding, RiderCommissionRate $riderCommissionRate)
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'driver', 403);

        $application = $user->driverApplications()->latest()->first();

        $driverName = $user->name;
        $driverAvailable = (bool) $user->driver_available;
        $completedStatuses = ['delivered', 'completed'];
        $performanceMetrics = [
            'completed' => $this->shipmentsFor($user)->whereIn('status', $completedStatuses)->count(),
            'active' => $this->shipmentsFor($user)->whereIn('status', ['shipped', 'ready_for_pickup', 'in_transit', 'out_for_delivery'])->count(),
            'completedThisMonth' => $this->shipmentsFor($user)
                ->whereIn('status', $completedStatuses)
                ->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
        ];
        $completedCommissions = $this->shipmentsFor($user)
            ->whereIn('status', $completedStatuses)
            ->whereNotNull('driver_commission_amount');
        $driverPayoutMetrics = [
            'completed' => (clone $completedCommissions)->count(),
            'today' => (clone $completedCommissions)
                ->whereDate('driver_commission_earned_at', today())
                ->sum('driver_commission_amount'),
            'week' => (clone $completedCommissions)
                ->whereBetween('driver_commission_earned_at', [now()->startOfWeek(), now()->endOfWeek()])
                ->sum('driver_commission_amount'),
            'pending' => (clone $completedCommissions)
                ->whereNull('driver_commission_paid_at')
                ->sum('driver_commission_amount'),
            'earned' => (clone $completedCommissions)->sum('driver_commission_amount'),
        ];
        $activeDeliveries = $this->shipmentsFor($user)->whereIn('status', ['ready_for_pickup', 'shipped', 'in_transit', 'out_for_delivery'])->get();
        foreach ($activeDeliveries as $delivery) {
            if ($delivery->status !== 'ready_for_pickup') {
                $geocoding->populateOrderCoordinates($delivery->order);
            }
        }
        $availableDeliveries = Shipment::query()
            ->whereNull('driver_id')
            ->whereIn('status', self::CLAIMABLE_SHIPMENT_STATUSES)
            ->whereHas('order', function ($query): void {
                $query->whereIn('status', self::CLAIMABLE_SHIPMENT_STATUSES)
                    ->where('shipping_method', Order::SHIPPING_METHOD_IN_HOUSE_RIDER);
            })
            ->with('order.items.product')
            ->oldest()
            ->get();

        $currentRiderCommissionRate = $riderCommissionRate->percentage();

        return view('driver.dashboard', compact('application', 'driverName', 'driverAvailable', 'activeDeliveries', 'availableDeliveries', 'performanceMetrics', 'driverPayoutMetrics', 'currentRiderCommissionRate'));
    }

    public function claim(Shipment $shipment)
    {
        $user = $this->approvedDriver();

        $claimedShipment = DB::transaction(function () use ($shipment, $user): ?Shipment {
            $lockedShipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
            $order = Order::query()->lockForUpdate()->findOrFail($lockedShipment->order_id);

            if (
                $lockedShipment->driver_id !== null
                || ! in_array($lockedShipment->status, self::CLAIMABLE_SHIPMENT_STATUSES, true)
                || $order->status !== $lockedShipment->status
                || $order->shipping_method !== Order::SHIPPING_METHOD_IN_HOUSE_RIDER
            ) {
                return null;
            }

            $lockedShipment->update(['driver_id' => $user->id]);

            return $lockedShipment->fresh(['order.items.product']);
        });

        if ($claimedShipment === null) {
            return back()->with('error', 'This delivery is no longer available.');
        }

        $this->notifyDeliveryParties(
            $claimedShipment,
            'Rider assigned',
            'Rider ' . $user->name . ' accepted order ' . $claimedShipment->order->order_number . '. The seller will continue to manage delivery status updates.'
        );

        return back()->with('success', 'Delivery accepted. The seller will continue to manage delivery status updates.');
    }

    public function updateDelivery(
        Request $request,
        Shipment $shipment,
        RiderCommissionRate $riderCommissionRate
    )
    {
        $user = $this->approvedDriver();
        abort_unless((int) $shipment->driver_id === (int) $user->id, 403);

        $data = $request->validate([
            'status' => ['required', 'in:in_transit,out_for_delivery,delivered'],
            'location' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $allowedNextStatuses = match ($shipment->status) {
            'in_transit' => ['in_transit', 'out_for_delivery', 'delivered'],
            'out_for_delivery' => ['out_for_delivery', 'delivered'],
            default => [],
        };

        if (! in_array($data['status'], $allowedNextStatuses, true)) {
            return back()->with('error', 'Delivery status cannot move backward or change after delivery.');
        }

        $shipment->load('order.items.product');
        $commissionSnapshot = null;
        $commissionError = null;
        try {
            $commissionSnapshot = $this->commissionSnapshot(
                $shipment,
                $riderCommissionRate
            );
        } catch (ValidationException $exception) {
            if ($data['status'] === 'delivered') {
                throw $exception;
            }
            $commissionError = $exception->errors()['location'][0] ?? 'The rider commission estimate could not be calculated yet.';
        }

        $shipment = DB::transaction(function () use ($shipment, $data, $user, $commissionSnapshot): Shipment {
            $lockedShipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
            abort_unless((int) $lockedShipment->driver_id === (int) $user->id, 403);
            $allowedLockedStatuses = match ($lockedShipment->status) {
                'in_transit' => ['in_transit', 'out_for_delivery', 'delivered'],
                'out_for_delivery' => ['out_for_delivery', 'delivered'],
                default => [],
            };
            if (! in_array($data['status'], $allowedLockedStatuses, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Delivery status cannot move backward or change after delivery.',
                ]);
            }

            $updates = ['status' => $data['status']];
            if ($lockedShipment->driver_commission_amount === null && $commissionSnapshot !== null) {
                $updates = array_merge($updates, $commissionSnapshot);
            }
            if ($data['status'] === 'delivered' && $lockedShipment->driver_commission_earned_at === null) {
                $updates['driver_commission_earned_at'] = now();
            }

            $lockedShipment->update($updates);
            $order = $lockedShipment->order;
            $this->trackingService()->updateOrderStatus(
                $order,
                $data['status'],
                $data['location'] ?? null,
                'Live update from rider ' . $user->name,
                (float) $data['latitude'],
                (float) $data['longitude']
            );

            return $lockedShipment->fresh(['order.items.product']);
        });
        $this->notifyDeliveryParties($shipment, 'Delivery update: ' . str_replace('_', ' ', $data['status']), 'Rider ' . $user->name . ' reported your order as ' . str_replace('_', ' ', $data['status']) . ($data['location'] ?? null ? ' near ' . $data['location'] : '') . '.');

        if ($commissionError !== null) {
            return back()->with('warning', 'Your tracking update was saved, but the rider commission is not calculated yet. It will be retried on your next update. ' . $commissionError);
        }

        return back()->with('success', 'Delivery status and location shared with the customer and seller.');
    }

    public function updateLocation(
        Request $request,
        Shipment $shipment,
        RiderCommissionRate $riderCommissionRate
    )
    {
        $user = $this->approvedDriver();
        abort_unless((int) $shipment->driver_id === (int) $user->id, 403);

        $activeStatuses = ['ready_for_pickup', 'shipped', 'in_transit', 'out_for_delivery'];
        if (! in_array($shipment->status, $activeStatuses, true)) {
            return response()->json(['message' => 'This delivery is not active.'], 422);
        }

        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $shipment->load('order');
        $commissionSnapshot = null;
        $commissionError = null;
        try {
            $commissionSnapshot = $this->commissionSnapshot(
                $shipment,
                $riderCommissionRate
            );
        } catch (ValidationException $exception) {
            $commissionError = $exception->errors()['location'][0] ?? 'The rider commission estimate could not be calculated yet.';
        }

        [$updatedAt, $shipment] = DB::transaction(function () use ($shipment, $data, $user, $commissionSnapshot, $activeStatuses): array {
            $lockedShipment = Shipment::query()->lockForUpdate()->findOrFail($shipment->id);
            abort_unless((int) $lockedShipment->driver_id === (int) $user->id, 403);
            if (! in_array($lockedShipment->status, $activeStatuses, true)) {
                throw ValidationException::withMessages([
                    'location' => 'This delivery is no longer active.',
                ]);
            }

            if ($lockedShipment->driver_commission_amount === null && $commissionSnapshot !== null) {
                $lockedShipment->update($commissionSnapshot);
            }

            $updatedAt = now();
            $order = $lockedShipment->order;
            $order->update([
                'driver_latitude' => $data['latitude'],
                'driver_longitude' => $data['longitude'],
                'driver_location_updated_at' => $updatedAt,
            ]);

            return [$updatedAt, $lockedShipment->fresh(['order'])];
        });

        event(new RiderLocationUpdated(
            $shipment->order,
            (float) $data['latitude'],
            (float) $data['longitude'],
            $shipment->status,
            $shipment->order->current_location,
            $updatedAt->toIso8601String()
        ));

        return response()->json([
            'updated_at' => $updatedAt->toIso8601String(),
            'commission_distance_km' => $shipment->driver_commission_distance_km,
            'commission_rate_per_km' => $shipment->driver_commission_rate_per_km,
            'commission_basis_amount' => $shipment->driver_commission_basis_amount,
            'commission_rate_percent' => $shipment->driver_commission_rate_percent,
            'commission_amount' => $shipment->driver_commission_amount,
            'commission_error' => $commissionError,
        ]);
    }

    public function analytics()
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'driver', 403);
        $shipments = $this->shipmentsFor($user)->get();
        return view('driver.section', ['section' => 'analytics', 'shipments' => $shipments, 'driverName' => $user->name]);
    }

    public function schedule()
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'driver', 403);
        $shipments = $this->shipmentsFor($user)->whereNotIn('status', ['delivered', 'completed', 'cancelled'])->orderBy('shipped_at')->get();
        return view('driver.section', ['section' => 'schedule', 'shipments' => $shipments, 'driverName' => $user->name]);
    }

    public function history()
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'driver', 403);
        $shipments = $this->shipmentsFor($user)
            ->with('order.items.product')
            ->whereIn('status', ['delivered', 'completed'])
            ->latest('updated_at')
            ->get();
        return view('driver.section', ['section' => 'history', 'shipments' => $shipments, 'driverName' => $user->name]);
    }

    public function income()
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'driver', 403);

        $shipments = $this->shipmentsFor($user)
            ->whereIn('status', ['delivered', 'completed'])
            ->latest('updated_at')
            ->get();
        $commissionedShipments = $shipments->whereNotNull('driver_commission_amount');
        $incomeSummary = [
            'deliveries' => $shipments->count(),
            'sales_volume' => $shipments->sum(fn (Shipment $shipment) => (float) ($shipment->order?->subtotal ?? 0)),
            'commission_earned' => $commissionedShipments->sum('driver_commission_amount'),
            'pending_payout' => $commissionedShipments->whereNull('driver_commission_paid_at')->sum('driver_commission_amount'),
            'paid_out' => $commissionedShipments->whereNotNull('driver_commission_paid_at')->sum('driver_commission_amount'),
            'earned_this_month' => $commissionedShipments
                ->filter(fn (Shipment $shipment) => $shipment->driver_commission_earned_at?->isCurrentMonth())
                ->sum('driver_commission_amount'),
        ];

        return view('driver.section', [
            'section' => 'income',
            'shipments' => $shipments,
            'driverName' => $user->name,
            'incomeSummary' => $incomeSummary,
        ]);
    }

    public function messages()
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'driver', 403);

        $messages = $user->notifications()->latest()->get();

        return view('driver.messages', compact('user', 'messages'));
    }

    public function profile()
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'driver', 403);

        $application = $user->driverApplications()->latest()->first();
        $driverStats = [
            'active' => $user->driverShipments()->whereIn('status', ['shipped', 'in_transit', 'out_for_delivery', 'to_receive'])->count(),
            'completed' => $user->driverShipments()->whereIn('status', ['delivered', 'completed'])->count(),
            'total' => $user->driverShipments()->count(),
        ];

        return view('driver.profile', compact('user', 'application', 'driverStats'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'driver', 403);

        $application = $user->driverApplications()->latest()->first();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone_number' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:male,female,other'],
            'shipping_address' => ['nullable', 'string', 'max:255'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:1024'],
            'license_serial_number' => [$application ? 'required' : 'nullable', 'string', 'max:100'],
            'vehicle_type' => [$application ? 'required' : 'nullable', 'in:two_wheeled,four_wheeled'],
            'license_photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
            'or_photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
            'cr_photo' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
        ]);

        $user->update($request->only('name', 'email', 'phone_number', 'date_of_birth', 'gender', 'shipping_address'));

        if ($request->hasFile('profile_photo')) {
            $photoPath = $request->file('profile_photo')->storeAs(
                'profile_photos',
                'driver_profile_' . $user->id . '_' . Str::random(12) . '.' . $request->file('profile_photo')->getClientOriginalExtension(),
                'public'
            );

            if ($user->profile_photo_path && Storage::disk('public')->exists($user->profile_photo_path)) {
                Storage::disk('public')->delete($user->profile_photo_path);
            }

            $user->update(['profile_photo_path' => $photoPath]);
        }

        if ($application) {
            $paths = [];
            foreach (['license_photo', 'or_photo', 'cr_photo'] as $field) {
                if (! $request->hasFile($field)) {
                    continue;
                }
                $paths[$field . '_path'] = $request->file($field)->storeAs(
                    'driver_documents/' . $user->id,
                    $field . '_' . Str::random(16) . '.' . $request->file($field)->getClientOriginalExtension(),
                    'public'
                );
                if ($application->{$field . '_path'}) {
                    Storage::disk('public')->delete($application->{$field . '_path'});
                }
            }
            $application->update(array_merge([
                'license_serial_number' => $validated['license_serial_number'],
                'vehicle_type' => $validated['vehicle_type'] ?? $application->vehicle_type,
            ], $paths));
        }

        return redirect()->route('driver.profile')->with('success', 'Driver profile updated successfully.');
    }

    public function availability(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'driver', 403);
        $user->update(['driver_available' => $request->boolean('available')]);
        return back();
    }

    private function shipmentsFor($user)
    {
        return Shipment::with('order')->where('driver_id', $user->id);
    }

    private function approvedDriver()
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'driver' && in_array(optional($user->driverApplications()->latest()->first())->status, ['approved', 'hired'], true), 403);
        return $user;
    }

    private function trackingService()
    {
        return app(\App\Services\TrackingService::class);
    }

    private function commissionSnapshot(Shipment $shipment, RiderCommissionRate $riderCommissionRate): ?array
    {
        if ($shipment->driver_commission_amount !== null) {
            return null;
        }

        $merchandiseSubtotal = (float) $shipment->order->subtotal;
        if (! is_finite($merchandiseSubtotal) || $merchandiseSubtotal < 0) {
            throw ValidationException::withMessages([
                'location' => 'The order merchandise subtotal is invalid, so rider commission cannot be calculated.',
            ]);
        }

        $rate = $riderCommissionRate->percentage();

        return [
            'driver_commission_basis_amount' => number_format($merchandiseSubtotal, 2, '.', ''),
            'driver_commission_rate_percent' => number_format($rate, 2, '.', ''),
            'driver_commission_distance_source' => 'order_subtotal_percentage',
            'driver_commission_amount' => $riderCommissionRate->commissionAmount($merchandiseSubtotal, $rate),
        ];
    }

    private function notifyDeliveryParties(Shipment $shipment, string $title, string $message): void
    {
        $recipients = collect([$shipment->order->user_id]);
        $sellerIds = $shipment->order->items->pluck('product.seller_id')->filter();

        foreach ($recipients->merge($sellerIds)->unique() as $userId) {
            Notification::create([
                'user_id' => $userId,
                'type' => 'order_update',
                'title' => $title,
                'message' => $message,
                'order_id' => $shipment->order_id,
            ]);
        }
    }

    public function submit(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && $user->role === 'driver', 403);

        $application = $user->driverApplications()->latest()->first();

        if ($application && $application->status === 'pending') {
            return back()->with('success', 'Your driver application is pending admin review. You cannot upload new documents yet.');
        }

        $validated = $request->validate([
            'license_serial_number' => ['required', 'string', 'max:100'],
            'vehicle_type' => ['required', 'in:two_wheeled,four_wheeled'],
            'license_photo' => [$application ? 'nullable' : 'required', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
            'or_photo' => [$application ? 'nullable' : 'required', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
            'cr_photo' => [$application ? 'nullable' : 'required', 'image', 'mimes:jpeg,jpg,png', 'max:5120'],
        ]);

        if ($application && in_array($application->status, ['approved', 'hired'], true)) {
            return back()->with('success', 'Your driver application has already been approved and hired.');
        }

        $paths = [];
        foreach (['license_photo', 'or_photo', 'cr_photo'] as $field) {
            if (! $request->hasFile($field)) {
                continue;
            }
            $file = $request->file($field);
            $paths[$field . '_path'] = $file->storeAs(
                'driver_documents/' . $user->id,
                $field . '_' . Str::random(16) . '.' . $file->getClientOriginalExtension(),
                'public'
            );
        }

        if ($application) {
            foreach (['license_photo_path', 'or_photo_path', 'cr_photo_path'] as $pathField) {
                if (isset($paths[$pathField]) && $application->{$pathField}) {
                    Storage::disk('public')->delete($application->{$pathField});
                }
            }
            $application->update(array_merge([
                'license_serial_number' => $validated['license_serial_number'],
                'vehicle_type' => $validated['vehicle_type'],
            ], $paths, [
                'status' => 'pending',
                'rejection_reason' => null,
                'reviewed_at' => null,
            ]));
        } else {
            $user->driverApplications()->create(array_merge([
                'license_serial_number' => $validated['license_serial_number'],
                'vehicle_type' => $validated['vehicle_type'],
            ], $paths));
        }

        return redirect()->route('driver.dashboard')->with('success', 'Application submitted. Admin will review your documents soon.');
    }
}

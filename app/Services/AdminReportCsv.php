<?php

namespace App\Services;

use App\Models\AdminCommissionWithdrawal;
use App\Models\DriverApplication;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use App\Models\Withdrawal;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportCsv
{
    private const REPORTS = [
        'orders' => [
            'group' => 'Commerce',
            'label' => 'Orders',
            'description' => 'Order totals, payment status, customer, and delivery destination.',
            'columns' => ['Order Number', 'Placed At', 'Customer', 'Email', 'Phone', 'Status', 'Shipping Method', 'Payment Method', 'Payment Status', 'Subtotal (PHP)', 'Shipping (PHP)', 'Total (PHP)', 'Address', 'Barangay', 'City', 'Province', 'Postal Code'],
            'manage' => [['label' => 'Manage orders', 'route' => 'admin.orders.index']],
        ],
        'products' => [
            'group' => 'Commerce',
            'label' => 'Products & Stock',
            'description' => 'Product listings, sellers, prices, and current stock levels.',
            'columns' => ['Product ID', 'Product', 'Category', 'Seller', 'Price (PHP)', 'Unit', 'Stock', 'Seasonal', 'Exotic', 'Arindo Status', 'Created At'],
            'manage' => [['label' => 'Manage products', 'route' => 'admin.products.index']],
        ],
        'users' => [
            'group' => 'Accounts & Operations',
            'label' => 'Users & Roles',
            'description' => 'Customer, seller, rider, and admin accounts, including deleted accounts.',
            'columns' => ['User ID', 'Name', 'Email', 'Phone', 'Role', 'Seller Status', 'Approved', 'Rider Available', 'Created At', 'Deleted At'],
            'manage' => [
                ['label' => 'Customers', 'route' => 'admin.customers.index'],
                ['label' => 'Sellers', 'route' => 'admin.sellers.index'],
                ['label' => 'Rider applications', 'route' => 'admin.drivers.index'],
            ],
        ],
        'driver_applications' => [
            'group' => 'Accounts & Operations',
            'label' => 'Rider Applications',
            'description' => 'Application status, applicant, and vehicle type; document files are not included.',
            'columns' => ['Application ID', 'Applicant', 'Email', 'Phone', 'Vehicle Type', 'Status', 'Reviewed At', 'Created At'],
            'manage' => [['label' => 'Review applications', 'route' => 'admin.drivers.index']],
        ],
        'rider_commissions' => [
            'group' => 'Financial',
            'label' => 'Rider Commissions',
            'description' => 'Earned commissions, calculation basis, and payout status.',
            'columns' => ['Shipment ID', 'Order Number', 'Rider', 'Shipment Status', 'Distance (km)', 'Distance Source', 'Commission Basis (PHP)', 'Rate per km (PHP)', 'Rate Percent', 'Commission (PHP)', 'Earned At', 'Paid At', 'Payment Reference'],
            'manage' => [['label' => 'Review commissions', 'route' => 'admin.financial.index', 'fragment' => 'driver-commissions']],
        ],
        'seller_withdrawals' => [
            'group' => 'Financial',
            'label' => 'Seller Withdrawals',
            'description' => 'Seller payout requests and processing information; account numbers are excluded.',
            'columns' => ['Withdrawal ID', 'Seller', 'Seller Email', 'Amount (PHP)', 'Bank', 'Account Name', 'Status', 'Reference', 'Processed At', 'Requested At'],
            'manage' => [['label' => 'Manage withdrawals', 'route' => 'admin.financial.index', 'fragment' => 'withdrawals']],
        ],
        'admin_withdrawals' => [
            'group' => 'Financial',
            'label' => 'Platform Commission Withdrawals',
            'description' => 'Admin commission withdrawals; account numbers are excluded.',
            'columns' => ['Withdrawal ID', 'Admin', 'Amount (PHP)', 'Bank', 'Account Name', 'Status', 'Reference', 'Processed At', 'Created At'],
            'manage' => [['label' => 'Manage platform withdrawals', 'route' => 'admin.financial.index']],
        ],
        'inquiries' => [
            'group' => 'Communications',
            'label' => 'Inquiries',
            'description' => 'Inquiry messages, sender details, priority, and status.',
            'columns' => ['Inquiry ID', 'Name', 'Email', 'Subject', 'Message', 'Category', 'Priority', 'Status', 'Read', 'Created At'],
            'manage' => [['label' => 'Manage inquiries', 'route' => 'admin.inquiries.index']],
        ],
    ];

    public static function reports(): array
    {
        return self::REPORTS;
    }

    public function download(
        string $dataset,
        Carbon $start,
        Carbon $end,
        string $startDate,
        string $endDate
    ): StreamedResponse {
        $report = self::REPORTS[$dataset];
        $query = $this->queryFor($dataset, $start, $end);
        $filename = sprintf('admin-%s-%s-to-%s.csv', $dataset, $startDate, $endDate);

        return response()->streamDownload(function () use ($query, $dataset, $report): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                throw new \RuntimeException('Unable to open the report output stream.');
            }

            try {
                if (fwrite($handle, "\xEF\xBB\xBF") === false || fputcsv($handle, $report['columns']) === false) {
                    throw new \RuntimeException('Unable to write the report header.');
                }

                $query->chunkById(500, function ($records) use ($handle, $dataset): void {
                    foreach ($records as $record) {
                        $row = array_map(fn (mixed $value): mixed => $this->safeCell($value), $this->rowFor($dataset, $record));
                        if (fputcsv($handle, $row) === false) {
                            throw new \RuntimeException('Unable to write the report row.');
                        }
                    }
                });
            } finally {
                fclose($handle);
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function queryFor(string $dataset, Carbon $start, Carbon $end): Builder
    {
        return match ($dataset) {
            'orders' => Order::query()
                ->with('user:id,name,email')
                ->whereBetween('created_at', [$start, $end])
                ->orderBy('id'),
            'products' => Product::query()
                ->with(['category:id,name', 'seller:id,name'])
                ->whereBetween('created_at', [$start, $end])
                ->orderBy('id'),
            'users' => User::query()
                ->withTrashed()
                ->whereBetween('created_at', [$start, $end])
                ->orderBy('id'),
            'driver_applications' => DriverApplication::query()
                ->with('user:id,name,email,phone_number')
                ->whereBetween('created_at', [$start, $end])
                ->orderBy('id'),
            'rider_commissions' => Shipment::query()
                ->with(['order:id,order_number', 'driver:id,name'])
                ->whereNotNull('driver_commission_amount')
                ->whereBetween('driver_commission_earned_at', [$start, $end])
                ->orderBy('id'),
            'seller_withdrawals' => Withdrawal::query()
                ->with('seller:id,name,email')
                ->whereBetween('created_at', [$start, $end])
                ->orderBy('id'),
            'admin_withdrawals' => AdminCommissionWithdrawal::query()
                ->with('admin:id,name')
                ->whereBetween('created_at', [$start, $end])
                ->orderBy('id'),
            'inquiries' => Inquiry::query()
                ->whereBetween('created_at', [$start, $end])
                ->orderBy('id'),
            default => throw new \InvalidArgumentException('Unsupported admin report dataset.'),
        };
    }

    public function rowFor(string $dataset, Model $record): array
    {
        return match ($dataset) {
            'orders' => [
                $record->order_number,
                $record->created_at?->copy()->setTimezone('Asia/Manila')->format('Y-m-d H:i:s'),
                $record->user?->name ?? $record->full_name,
                $record->user?->email,
                $record->phone,
                $record->status,
                $record->shipping_method,
                $record->payment_method,
                $record->payment_status,
                $record->subtotal,
                $record->shipping,
                $record->total,
                $record->street_address,
                $record->barangay,
                $record->city,
                $record->province,
                $record->postal_code,
            ],
            'products' => [
                $record->id,
                $record->name,
                $record->category?->name,
                $record->seller?->name,
                $record->price,
                $record->unit,
                $record->stock,
                $record->is_seasonal ? 'yes' : 'no',
                $record->is_exotic ? 'yes' : 'no',
                $record->arindo_status,
                $record->created_at?->format('Y-m-d H:i:s'),
            ],
            'users' => [
                $record->id,
                $record->name,
                $record->email,
                $record->phone_number,
                $record->role,
                $record->seller_status,
                $record->is_approved ? 'yes' : 'no',
                $record->driver_available ? 'yes' : 'no',
                $record->created_at?->copy()->setTimezone('Asia/Manila')->format('Y-m-d H:i:s'),
                $record->deleted_at?->format('Y-m-d H:i:s'),
            ],
            'driver_applications' => [
                $record->id,
                $record->user?->name,
                $record->user?->email,
                $record->user?->phone_number,
                $record->vehicle_type,
                $record->status,
                $record->reviewed_at?->format('Y-m-d H:i:s'),
                $record->created_at?->format('Y-m-d H:i:s'),
            ],
            'rider_commissions' => [
                $record->id,
                $record->order?->order_number,
                $record->driver?->name,
                $record->status,
                $record->driver_commission_distance_km,
                $record->driver_commission_distance_source,
                $record->driver_commission_basis_amount,
                $record->driver_commission_rate_per_km,
                $record->driver_commission_rate_percent,
                $record->driver_commission_amount,
                $record->driver_commission_earned_at?->format('Y-m-d H:i:s'),
                $record->driver_commission_paid_at?->format('Y-m-d H:i:s'),
                $record->driver_commission_payment_reference,
            ],
            'seller_withdrawals' => [
                $record->id,
                $record->seller?->name,
                $record->seller?->email,
                $record->amount,
                $record->bank_name,
                $record->account_name,
                $record->status,
                $record->reference,
                $record->processed_at?->format('Y-m-d H:i:s'),
                $record->created_at?->format('Y-m-d H:i:s'),
            ],
            'admin_withdrawals' => [
                $record->id,
                $record->admin?->name,
                $record->amount,
                $record->bank_name,
                $record->account_name,
                $record->status,
                $record->reference,
                $record->processed_at?->format('Y-m-d H:i:s'),
                $record->created_at?->format('Y-m-d H:i:s'),
            ],
            'inquiries' => [
                $record->id,
                $record->name,
                $record->email,
                $record->subject,
                $record->message,
                $record->category,
                $record->priority,
                $record->status,
                $record->is_read ? 'yes' : 'no',
                $record->created_at?->format('Y-m-d H:i:s'),
            ],
            default => throw new \InvalidArgumentException('Unsupported admin report dataset.'),
        };
    }

    private function safeCell(mixed $value): mixed
    {
        if (is_string($value) && preg_match('/^[=+\-@]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}

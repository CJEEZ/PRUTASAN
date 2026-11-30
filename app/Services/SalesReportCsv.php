<?php

namespace App\Services;

use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportCsv
{
    public function query(
        Carbon $startDate,
        Carbon $endDate,
        ?int $sellerId = null,
        bool $includeSeller = false
    ): Builder {
        $relations = [
            'order:id,order_number,status,payment_status,created_at',
            'product:id,name,unit,seller_id',
        ];

        if ($includeSeller) {
            $relations[] = 'product.seller:id,name';
        }

        return OrderItem::query()
            ->with($relations)
            ->whereHas('product', function (Builder $query) use ($sellerId): void {
                $query->whereNotNull('seller_id');

                if ($sellerId !== null) {
                    $query->where('seller_id', $sellerId);
                }
            })
            ->whereHas('order', function (Builder $query) use ($startDate, $endDate): void {
                $query->whereBetween('created_at', [$startDate, $endDate]);
            })
            ->orderBy('id');
    }

    public function download(Builder $items, string $filename, bool $includeSeller = false): StreamedResponse
    {
        return response()->streamDownload(function () use ($items, $includeSeller): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                throw new \RuntimeException('Unable to open the sales report output stream.');
            }

            try {
                if (fwrite($handle, "\xEF\xBB\xBF") === false) {
                    throw new \RuntimeException('Unable to write the sales report.');
                }

                $writeRow = static function (array $row) use ($handle): void {
                    if (fputcsv($handle, $row) === false) {
                        throw new \RuntimeException('Unable to write the sales report.');
                    }
                };
                $safeText = static function (?string $value): string {
                    $value ??= '';

                    return preg_match('/^[=+\-@]/', $value) === 1
                        ? "'".$value
                        : $value;
                };

                $header = ['Order Number', 'Order Date'];
                if ($includeSeller) {
                    $header[] = 'Seller';
                }

                array_push(
                    $header,
                    'Order Status',
                    'Payment Status',
                    'Product',
                    'Unit',
                    'Quantity',
                    'Unit Price (PHP)',
                    'Line Subtotal (PHP)',
                    'Product Tax (PHP)',
                    'Seller Commission (PHP)',
                    'Seller Net (PHP)'
                );
                $writeRow($header);

                $items->chunkById(500, function ($orderItems) use ($writeRow, $safeText, $includeSeller): void {
                    foreach ($orderItems as $item) {
                        $subtotalCents = (int) round((float) $item->subtotal * 100);
                        $taxCents = (int) round((float) ($item->tax_amount ?? 0) * 100);
                        $commissionCents = (int) round((float) ($item->commission_amount ?? 0) * 100);

                        $row = [
                            $safeText($item->order?->order_number),
                            $item->order?->created_at?->copy()->setTimezone('Asia/Manila')->format('Y-m-d H:i:s') ?? '',
                        ];
                        if ($includeSeller) {
                            $row[] = $safeText($item->product?->seller?->name);
                        }

                        array_push(
                            $row,
                            $safeText($item->order?->status),
                            $safeText($item->order?->payment_status),
                            $safeText($item->product?->name),
                            $safeText($item->product?->unit),
                            (int) $item->quantity,
                            number_format((float) $item->price, 2, '.', ''),
                            number_format($subtotalCents / 100, 2, '.', ''),
                            number_format($taxCents / 100, 2, '.', ''),
                            number_format($commissionCents / 100, 2, '.', ''),
                            number_format(($subtotalCents - $taxCents - $commissionCents) / 100, 2, '.', '')
                        );
                        $writeRow($row);
                    }
                });
            } finally {
                fclose($handle);
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

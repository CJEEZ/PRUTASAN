<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\CommissionRate;
use App\Services\RiderCommissionRate;
use App\Services\SalesTax;
use App\Services\ShippingFee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSettingsController extends Controller
{
    public function index(CommissionRate $commissionRate, RiderCommissionRate $riderCommissionRate, SalesTax $salesTax, ShippingFee $shippingFee): View
    {
        $settings = [
            'site_name' => config('app.name'),
            'site_url' => config('app.url'),
            'maintenance_mode' => config('app.maintenance_mode', false),
            'seller_commission' => $commissionRate->percentage(),
            'rider_commission_rate_percent' => $riderCommissionRate->percentage(),
            'customer_tax_rate' => $salesTax->percentage(),
            'tax_shipping' => $salesTax->shippingIsTaxable(),
            'shipping_fee' => $shippingFee->amount(),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request, CommissionRate $commissionRate, RiderCommissionRate $riderCommissionRate, SalesTax $salesTax, ShippingFee $shippingFee): RedirectResponse
    {
        $validated = $request->validate([
            'seller_commission' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'rider_commission_rate_percent' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'customer_tax_rate' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'],
            'shipping_fee' => ['sometimes', 'required', 'numeric', 'decimal:0,2', 'min:0', 'max:100000'],
            'tax_shipping' => ['sometimes', 'boolean'],
            'maintenance_mode' => 'nullable|boolean',
        ]);

        $commissionRate->savePercentage((float) $validated['seller_commission']);
        if (array_key_exists('rider_commission_rate_percent', $validated)) {
            $riderCommissionRate->savePercentage((float) $validated['rider_commission_rate_percent']);
        }
        if (array_key_exists('customer_tax_rate', $validated)) {
            $salesTax->savePercentage((float) $validated['customer_tax_rate']);
        }
        if (array_key_exists('shipping_fee', $validated)) {
            $shippingFee->saveAmount((float) $validated['shipping_fee']);
        }
        if (array_key_exists('tax_shipping', $validated)) {
            $salesTax->saveShippingTaxable((bool) $validated['tax_shipping']);
        }

        return back()->with('success', 'Commission, shipping fee, and checkout tax settings saved.');
    }

    public function clearCache(): RedirectResponse
    {
        $exitCode = Artisan::call('optimize:clear');

        if ($exitCode !== 0) {
            return back()->with('error', 'Cache clearing failed. Please check the application logs.');
        }

        return back()->with('success', 'Application cache cleared successfully.');
    }

    public function optimizeDatabase(): RedirectResponse
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            $connection->statement('PRAGMA optimize');
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $tables = $connection->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
            foreach ($tables as $table) {
                $tableName = array_values((array) $table)[0];
                $quotedTable = '`' . str_replace('`', '``', $tableName) . '`';
                $connection->statement("OPTIMIZE TABLE {$quotedTable}");
            }
        } else {
            return back()->with('error', "Database optimization is not supported for the {$driver} driver.");
        }

        return back()->with('success', 'Database optimization completed successfully.');
    }

    public function exportDatabase(): RedirectResponse|StreamedResponse
    {
        $driver = DB::connection()->getDriverName();
        if (! in_array($driver, ['sqlite', 'mysql', 'mariadb'], true)) {
            return back()->with('error', "Database export is not supported for the {$driver} driver.");
        }

        $filename = Str::slug((string) config('app.name', 'application')) . '-database-' . now()->format('Y-m-d-His') . '.sql';

        return response()->streamDownload(function () use ($driver): void {
            $connection = DB::connection();
            $pdo = $connection->getPdo();
            $quoteIdentifier = static fn (string $identifier): string => $driver === 'sqlite'
                ? '"' . str_replace('"', '""', $identifier) . '"'
                : '`' . str_replace('`', '``', $identifier) . '`';

            echo "-- Database export\n";
            echo $driver === 'sqlite' ? "PRAGMA foreign_keys=OFF;\n" : "SET FOREIGN_KEY_CHECKS=0;\n";

            if ($driver === 'sqlite') {
                $objects = $connection->select(
                    "SELECT type, name, tbl_name, sql FROM sqlite_master WHERE type IN ('table', 'view', 'index', 'trigger') AND name NOT LIKE 'sqlite_%' ORDER BY CASE type WHEN 'table' THEN 0 WHEN 'view' THEN 1 ELSE 2 END"
                );
                $tableNames = [];
                $deferredObjects = [];
                foreach ($objects as $object) {
                    if ($object->type === 'table' && $object->sql !== null) {
                        $tableNames[] = $object->name;
                        echo "\n{$object->sql};\n";
                    } elseif ($object->type === 'view' && $object->sql !== null) {
                        echo "\n{$object->sql};\n";
                    } elseif (in_array($object->type, ['index', 'trigger'], true) && $object->sql !== null) {
                        $deferredObjects[] = $object->sql;
                    }
                }
            } else {
                $tables = $connection->select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
                $tableNames = [];
                foreach ($tables as $table) {
                    $tableNames[] = array_values((array) $table)[0];
                }

                foreach ($tableNames as $tableName) {
                    $quotedTable = $quoteIdentifier($tableName);
                    $definition = $connection->select("SHOW CREATE TABLE {$quotedTable}")[0];
                    $createStatement = array_values((array) $definition)[1];
                    echo "\nDROP TABLE IF EXISTS {$quotedTable};\n{$createStatement};\n";
                }
            }

            foreach ($tableNames as $tableName) {
                $columns = Schema::getColumnListing($tableName);
                if ($columns === []) {
                    continue;
                }

                $quotedColumns = implode(', ', array_map($quoteIdentifier, $columns));
                $quotedTable = $quoteIdentifier($tableName);
                foreach ($connection->table($tableName)->cursor() as $row) {
                    $values = [];
                    foreach ($columns as $column) {
                        $value = $row->{$column};
                        $values[] = $value === null ? 'NULL' : $pdo->quote((string) $value);
                    }
                    echo 'INSERT INTO ' . $quotedTable . ' (' . $quotedColumns . ') VALUES (' . implode(', ', $values) . ");\n";
                }
            }

            if ($driver === 'sqlite') {
                foreach ($deferredObjects as $definition) {
                    echo "\n{$definition};\n";
                }
            }

            echo $driver === 'sqlite' ? "\nPRAGMA foreign_keys=ON;\n" : "\nSET FOREIGN_KEY_CHECKS=1;\n";
        }, $filename, ['Content-Type' => 'application/sql; charset=UTF-8']);
    }
}

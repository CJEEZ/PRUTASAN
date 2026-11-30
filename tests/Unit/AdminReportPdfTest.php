<?php

namespace Tests\Unit;

use App\Services\AdminReportCsv;
use Barryvdh\DomPDF\Facade\Pdf;
use Tests\TestCase;

class AdminReportPdfTest extends TestCase
{
    public function test_report_grouping_preserves_dataset_keys_for_export_links(): void
    {
        $grouped = collect(AdminReportCsv::reports())->groupBy('group', true);

        $this->assertArrayHasKey('orders', $grouped['Commerce']->all());
    }

    public function test_admin_report_template_renders_a_valid_pdf(): void
    {
        $report = AdminReportCsv::reports()['orders'];
        $row = array_fill(0, count($report['columns']), 'Sample value');

        $pdf = Pdf::loadView('admin.reports.pdf', [
            'report' => $report,
            'rows' => [$row],
            'startDate' => '2026-11-01',
            'endDate' => '2026-11-23',
            'generatedAt' => now(),
        ])
            ->setPaper('a4', 'landscape')
            ->output();

        $this->assertStringStartsWith('%PDF-', $pdf);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request): View
    {
        [$from, $to] = $this->range($request);

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'summary' => $this->reports->summary($from, $to),
            'series' => $this->reports->series($from, $to),
            'bestSellers' => $this->reports->bestSellers($from, $to),
            'categories' => $this->reports->categorySales($from, $to),
            'statuses' => $this->reports->ordersByStatus($from, $to),
            'methods' => $this->reports->paymentMethods($from, $to),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $series = $this->reports->series($from, $to);

        return response()->streamDownload(function () use ($series): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Period', 'Orders', 'Verified payments (NPR)'], escape: '');
            foreach ($series as $row) {
                fputcsv($output, [$row['key'], $row['orders'], money_input($row['revenue'])], escape: '');
            }
            fclose($output);
        }, 'sales-'.$from->format('Y-m-d').'-to-'.$to->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function range(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $to = isset($data['to']) ? CarbonImmutable::parse($data['to']) : CarbonImmutable::now();
        $from = isset($data['from']) ? CarbonImmutable::parse($data['from']) : $to->subDays(29);

        // Five years is plenty for a chart and keeps a mistyped year from building a huge series.
        return [$from->max($to->subYears(5))->startOfDay(), $to->endOfDay()];
    }
}

<?php

namespace App\Services;

use App\Models\OrderItem;
use RuntimeException;

class QcChart
{
    public function render(OrderItem $item): string
    {
        $order = $item->order;
        $details = $item->orderItemDetails;
        $sizes = $details->filter(function ($row) {
            return $row->qty > 0 || $row->blanks > 0;
        })->pluck('sizeDetails.size_name')->filter()->unique()->implode(', ');

        $rows = [
            [$order->organizationDetails->organization_name ?? '', $item->item_no],
            [$order->order_no, $item->subProduct ? $item->pattern_code : ''],
            [$item->display_name ?: $item->subProduct->product_name, $sizes],
            [$details->isEmpty() ? $item->qty : $details->sum('qty') + $details->sum('blanks'), $order->ex_factory_date ?: $item->ex_factory_date],
        ];

        // Coordinates in points from the bottom left of the supplied chart.
        $commands = '';
        foreach ($rows as $index => [$left, $right]) {
            $y = 752 - 17 * $index;
            $commands .= $this->cell($left, 105, $y, 219);
            $commands .= $this->cell($right, 432, $y, 141);
        }

        // The template reserves a fixed space in its uncompressed content stream.
        // Keep its byte length unchanged so PDF object offsets remain valid.
        $pdf = file_get_contents(resource_path('pdf/qc-chart.pdf'));
        $slot = '%QC_HEADER_BEGIN' . str_repeat(' ', 4096) . '%QC_HEADER_END';
        if (strlen($commands) > strlen($slot) || substr_count($pdf, $slot) !== 1) {
            throw new RuntimeException('Invalid QC chart header space.');
        }

        return str_replace($slot, str_pad($commands, strlen($slot)), $pdf);
    }

    private function cell($value, int $x, int $y, int $width): string
    {
        $text = iconv('UTF-8', 'Windows-1252//TRANSLIT', trim((string) $value));
        if ($text === '' || $text === false) {
            return '';
        }

        // Helvetica widths in thousandths of an em for printable ASCII.
        $metrics = [
            278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,
            556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,
            1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,
            667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,
            333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,
            556,556,333,500,278,556,500,722,500,500,500,334,260,334,584,
        ];
        $units = 0;
        foreach (str_split($text) as $char) {
            $units += $metrics[ord($char) - 32] ?? 1015;
        }
        $scale = min(100, $width * 100000 / (9 * $units));

        // Hex strings keep punctuation and parentheses literal in PDF text.
        return sprintf("BT /F1 9 Tf %.3F Tz %d %d Td <%s> Tj ET\n", $scale, $x, $y, bin2hex($text));
    }
}

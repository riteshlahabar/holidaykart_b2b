<?php

namespace Modules\Booking\Services\Voucher;

use Dompdf\Canvas;
use Dompdf\FontMetrics;

/** Prints "Page 2 of 4" in the footer. CSS in dompdf knows the page but not the number of pages. */
final class VoucherPageNumbers
{
    private const SIZE = 8.5;

    /** 16 mm, the page margin in voucher/styles.blade.php. */
    private const RIGHT = 45.35;

    private const BOTTOM = 38.4;

    private const COLOUR = [0.36, 0.45, 0.47];

    public function __invoke(int $page, int $pages, Canvas $canvas, FontMetrics $fonts): void
    {
        $font = $fonts->getFont('barlow');
        $text = "Page $page of $pages";
        $left = $canvas->get_width() - self::RIGHT - $fonts->getTextWidth($text, $font, self::SIZE);

        $canvas->text($left, $canvas->get_height() - self::BOTTOM, $text, $font, self::SIZE, self::COLOUR);
    }
}

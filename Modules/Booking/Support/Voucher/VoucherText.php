<?php

namespace Modules\Booking\Support\Voucher;

/** Turns text typed in admin into plain text. The voucher views still escape it. */
final class VoucherText
{
    private const LINE_ENDS = '~<br\s*/?>|</(?:p|div|li|tr|h[1-6])\s*>~i';

    private const TAGS = '~<!--.*?-->|</?[a-z][^>]*>~is';

    private const HIDDEN_WITH_CONTENT = '~<(script|style|iframe|svg|template|noscript)\b.*?(?:</\1\s*>|\z)~is';

    /** Emoji, dingbats and hidden characters, which the PDF fonts would print as empty boxes. Black and white stars stay. */
    private const UNPRINTABLE = '/[\x{1F000}-\x{1FAFF}\x{2600}-\x{2604}\x{2607}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE00}-\x{FE0F}\x{E000}-\x{F8FF}\x{20E3}]|(?!\n)\p{C}/u';

    /** The PDF does not shape Hindi letters. Without this the short "i" stands after its letter, on the wrong side. */
    private const HINDI_SHORT_I = '/([\x{0915}-\x{0939}\x{0958}-\x{095F}]\x{093C}?)\x{093F}/u';

    private const BULLET = '/^(?:[•·▪●►▸➤*]+|[-–—](?=\s))\s*/u';

    /** Keeps the line breaks. */
    public static function text(mixed $value): string
    {
        if (! is_scalar($value)) {
            return '';
        }

        $text = mb_scrub((string) $value, 'UTF-8');
        $text = preg_replace([self::HIDDEN_WITH_CONTENT, self::LINE_ENDS, self::TAGS], ['', "\n", ''], $text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r\n", "\r", "\t", "\u{2B50}"], ["\n", "\n", ' ', "\u{2605}"], $text);
        $text = preg_replace([self::UNPRINTABLE, '/[^\S\n]+/u', '/ ?\n ?/', '/\n{3,}/'], ['', ' ', "\n", "\n\n"], $text);

        return trim(preg_replace(self::HINDI_SHORT_I, "\u{093F}$1", $text));
    }

    public static function line(mixed $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', self::text($value)));
    }

    /**
     * Included and excluded services: a list, or one text with a service on each line.
     *
     * @return list<string>
     */
    public static function list(mixed $value): array
    {
        $lines = is_array($value) ? $value : explode("\n", self::text($value));
        $lines = array_map(fn (mixed $line): string => preg_replace(self::BULLET, '', self::line($line)), $lines);

        return array_values(array_filter($lines, fn (string $line): bool => $line !== ''));
    }
}

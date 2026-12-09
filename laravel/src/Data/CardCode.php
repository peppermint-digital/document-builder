<?php

namespace Peppermint\DocumentBuilder\Data;

use InvalidArgumentException;

/**
 * The machine-readable mark on a card.
 *
 * It lives in the package because both kinds of card need it and neither wants
 * to own it: a badge is scanned at check-in, a ticket at the door. Left to the
 * consumer it ends up next to the template, which is where it sat in Peppermint
 * Connect — close enough to the markup to be copied along with it.
 */
final class CardCode
{
    public const QR = 'qr';

    public const CODE128 = 'code128';

    public const CODE39 = 'code39';

    public const EAN13 = 'ean13';

    public const ARTEN = [self::QR, self::CODE128, self::CODE39, self::EAN13];

    /** The linear kinds — height is given, width follows from the content. */
    public const STRICHCODES = [self::CODE128, self::CODE39, self::EAN13];

    /**
     * @param  string  $value  What a scanner should read — usually an opaque token, not a name.
     * @param  string  $kind  One of self::ARTEN.
     * @param  float  $size  Edge length in millimetres. For CODE128 this is the height.
     * @param  string|null  $color  Foreground as `#RGB` or `#RRGGBB`. Too light to read on
     *                              white and the code prints black — see vordergrund().
     */
    public function __construct(
        public readonly string $value,
        public readonly string $kind = self::QR,
        public readonly float $size = 20.0,
        public readonly ?string $color = null,
    ) {
        if ($color !== null && preg_match('/^#([0-9A-Fa-f]{3}|[0-9A-Fa-f]{6})$/', $color) !== 1) {
            throw new InvalidArgumentException(sprintf('"%s" is not a colour. Use #RGB or #RRGGBB.', $color));
        }

        if (trim($value) === '') {
            throw new InvalidArgumentException('A code without a value would print an empty box.');
        }

        if (! in_array($kind, self::ARTEN, true)) {
            throw new InvalidArgumentException(sprintf(
                'Unknown code kind "%s". Known: %s.',
                $kind,
                implode(', ', self::ARTEN),
            ));
        }

        if ($size <= 0) {
            throw new InvalidArgumentException('A code needs a size greater than zero.');
        }
    }

    /** Whether this is a linear code rather than a square one. */
    public function istStrichcode(): bool
    {
        return in_array($this->kind, self::STRICHCODES, true);
    }

    /**
     * The colour the code is drawn in, as RGB.
     *
     * Black unless a colour is set that stands out from the white ground by at
     * least 4.5:1 — the threshold for readable text. A pale brand colour would
     * make a code that looks right and fails at the entrance.
     *
     * @return array{0: int, 1: int, 2: int}
     */
    public function vordergrund(): array
    {
        if ($this->color === null) {
            return [0, 0, 0];
        }

        $hex = ltrim($this->color, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        $rgb = [(int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2))];

        return (1.05 / (self::leuchtdichte($rgb) + 0.05)) >= 4.5 ? $rgb : [0, 0, 0];
    }

    /**
     * Relative luminance after WCAG 2.
     *
     * @param  array{0: int, 1: int, 2: int}  $rgb
     */
    private static function leuchtdichte(array $rgb): float
    {
        [$r, $g, $b] = array_map(function (int $kanal): float {
            $anteil = $kanal / 255;

            return $anteil <= 0.03928 ? $anteil / 12.92 : (($anteil + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /**
     * @param  array{value?: string, kind?: string, size?: float|int, color?: string|null}  $attributes
     */
    public static function fromArray(array $attributes): self
    {
        return new self(
            value: (string) ($attributes['value'] ?? ''),
            kind: (string) ($attributes['kind'] ?? self::QR),
            size: (float) ($attributes['size'] ?? 20.0),
            color: isset($attributes['color']) ? (string) $attributes['color'] : null,
        );
    }
}

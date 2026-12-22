<?php

namespace App\Support;

use Carbon\CarbonImmutable;

class Money
{
    public static function formatInr(int $paise, ?bool $showDecimals = null): string
    {
        $negative = $paise < 0;
        $abs = abs($paise);
        $rupees = intdiv($abs, 100);
        $rem = $abs % 100;
        $decimals = $showDecimals ?? ($rem > 0);

        $intStr = (string) $rupees;
        if (strlen($intStr) > 3) {
            $last3 = substr($intStr, -3);
            $rest = substr($intStr, 0, -3);
            $restFormatted = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $intFormatted = $restFormatted . ',' . $last3;
        } else {
            $intFormatted = $intStr;
        }

        $out = '₹' . $intFormatted . ($decimals ? '.' . str_pad((string) $rem, 2, '0', STR_PAD_LEFT) : '');
        return $negative ? '−' . $out : $out;
    }

    public static function formatIst($date, bool $withTime = false): string
    {
        if (!$date) {
            return '—';
        }
        $dt = CarbonImmutable::parse($date)->setTimezone(config('app.store_timezone', 'Asia/Kolkata'));
        return $withTime ? $dt->format('d M Y, h:i A') . ' IST' : $dt->format('d M Y');
    }

    public static function savingsPercent(int $pricePaise, ?int $mrpPaise): ?int
    {
        if (!$mrpPaise || $mrpPaise <= $pricePaise) {
            return null;
        }
        $pct = (int) round((($mrpPaise - $pricePaise) / $mrpPaise) * 100);
        return $pct > 0 ? $pct : null;
    }

    public static function validPincode(?string $pin): bool
    {
        return (bool) preg_match('/^[1-9][0-9]{5}$/', trim((string) $pin));
    }

    public static function validGstin(?string $gstin): bool
    {
        $g = strtoupper(trim((string) $gstin));
        if ($g === '') {
            return true;
        }
        return (bool) preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $g);
    }

    public static function safeUrl(?string $url, string $fallback = '/'): string
    {
        $u = trim((string) $url);
        if ($u === '') {
            return $fallback;
        }
        if (str_starts_with($u, '/') && !str_starts_with($u, '//')) {
            return $u;
        }
        $scheme = strtolower((string) parse_url($u, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $u : $fallback;
    }

    public static function redactPii(array $data): array
    {
        $out = [];
        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $out[$k] = self::redactPii($v);
            } elseif (preg_match('/secret|password|token|signature|gstin|phone|email|card|upi|address/i', (string) $k)) {
                $out[$k] = '[REDACTED]';
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}

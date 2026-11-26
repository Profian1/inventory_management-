<?php

if (! function_exists('money')) {
    /**
     * Format a numeric amount as Kenyan Shillings, e.g. money(1250) => "KSh 1,250.00".
     */
    function money($amount): string
    {
        return 'KSh ' . number_format((float) $amount, 2);
    }
}

if (! function_exists('normalise_phone')) {
    /**
     * Normalise a Kenyan phone number to international 254 format.
     * "0712..." or "0112..." becomes "254712..." / "254112...".
     */
    function normalise_phone(?string $phone): ?string
    {
        $phone = trim((string) $phone);

        if ($phone === '') {
            return null;
        }

        // Keep only digits (strip spaces, dashes, "+", etc.).
        $phone = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($phone, '0')) {
            // Leading "07..." or "01..." -> drop the 0 and add the country code.
            return '254' . substr($phone, 1);
        }

        if (! str_starts_with($phone, '254')) {
            // Assume a bare local number and add the country code.
            return '254' . $phone;
        }

        return $phone;
    }
}

if (! function_exists('whatsapp_link')) {
    /**
     * Build a wa.me link with a prefilled message (no API involved).
     */
    function whatsapp_link(?string $phone, string $message): string
    {
        return 'https://wa.me/' . normalise_phone($phone) . '?text=' . urlencode($message);
    }
}

<?php

if (! function_exists('fox_price')) {
    /**
     * Format price in Indian Rupee numbering (e.g., ₹3,499).
     */
    function fox_price(float|int|string $amount): string
    {
        $num = (float) $amount;
        $isNegative = $num < 0;
        $num = abs($num);
        $whole = (int) round($num);
        $str = (string) $whole;

        if (strlen($str) > 3) {
            $lastThree = substr($str, -3);
            $rest = substr($str, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $formatted = $rest . ',' . $lastThree;
        } else {
            $formatted = $str;
        }

        return ($isNegative ? '-' : '') . '₹' . $formatted;
    }
}

if (! function_exists('fox_emblem_svg')) {
    /**
     * Minimalist geometric FOX emblem SVG (no cartoon mascots).
     */
    function fox_emblem_svg(string $class = 'fox-emblem-svg', string $color = 'currentColor'): string
    {
        return '<svg class="' . esc($class, 'attr') . '" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">'
            . '<path d="M12 10L25 22L32 18L39 22L52 10L54 30L32 54L10 30L12 10Z" stroke="' . esc($color, 'attr') . '" stroke-width="2" stroke-linejoin="miter"/>'
            . '<path d="M10 30L24 34L32 54L40 34L54 30" stroke="' . esc($color, 'attr') . '" stroke-width="1.5"/>'
            . '<path d="M25 22L32 36L39 22" stroke="' . esc($color, 'attr') . '" stroke-width="1.5"/>'
            . '<polygon points="29,48 35,48 32,54" fill="' . esc($color, 'attr') . '"/>'
            . '</svg>';
    }
}

if (! function_exists('fox_json')) {
    /**
     * Standard JSON response with fresh CSRF hash.
     */
    function fox_json(bool $success, string $message = '', array $data = [], array $errors = [], int $statusCode = 200)
    {
        return service('response')
            ->setStatusCode($statusCode)
            ->setJSON([
                'success'   => $success,
                'message'   => $message,
                'data'      => $data,
                'errors'    => $errors,
                'csrf_hash' => csrf_hash(),
            ]);
    }
}

if (! function_exists('fox_setting')) {
    /**
     * Read a cached site setting from site_settings table.
     */
    function fox_setting(string $key, string $default = ''): string
    {
        static $cache = null;
        if ($cache === null) {
            $cache = [];
            try {
                $db = \Config\Database::connect();
                foreach ($db->table('site_settings')->get()->getResultArray() as $row) {
                    $cache[$row['setting_key']] = (string) $row['setting_value'];
                }
            } catch (\Throwable $e) {
                $cache = [];
            }
        }
        return $cache[$key] ?? $default;
    }
}

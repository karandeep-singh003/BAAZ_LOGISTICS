<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

if (! function_exists('lroute')) {
    /** Localised route: route('services.show') in English, route('l.services.show', locale) otherwise. */
    function lroute(string $name, mixed $parameters = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $parameters = is_array($parameters) ? $parameters : [$parameters];
        if ($locale === 'en' || ! Route::has('l.'.$name)) {
            return route($name, $parameters);
        }

        return route('l.'.$name, ['locale' => $locale] + $parameters);
    }
}

if (! function_exists('switch_locale_url')) {
    /** Same page in another language. */
    function switch_locale_url(string $locale): string
    {
        $route = request()->route();
        if (! $route || ! $route->getName()) {
            return $locale === 'en' ? url('/') : url('/'.$locale);
        }
        $name = preg_replace('/^l\./', '', $route->getName());
        $params = collect($route->parameters())->except('locale')
            ->map(fn ($p) => $p instanceof \Illuminate\Database\Eloquent\Model ? $p->getRouteKey() : $p)->all();

        try {
            return lroute($name, $params, $locale).(request()->getQueryString() ? '?'.request()->getQueryString() : '');
        } catch (Throwable) {
            return $locale === 'en' ? url('/') : url('/'.$locale);
        }
    }
}

if (! function_exists('setting')) {
    /** Site-wide numbers & switches managed in admin → Settings (cached 10 min). */
    function setting(string $key, mixed $default = null): mixed
    {
        $all = Cache::remember('settings.all', 600, fn () => Setting::pluck('value', 'key')->all());

        return $all[$key] ?? $default;
    }
}

if (! function_exists('inr')) {
    /** ₹ with Indian digit grouping: 12,34,567. */
    function inr(int|float|null $amount, bool $symbol = true): string
    {
        $amount = (float) $amount;
        $neg = $amount < 0;
        $n = (string) round(abs($amount));
        if (strlen($n) > 3) {
            $last3 = substr($n, -3);
            $rest = substr($n, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $n = $rest.','.$last3;
        }

        return ($neg ? '-' : '').($symbol ? '₹' : '').$n;
    }
}

if (! function_exists('inr_short')) {
    /** Compact rupees for dashboards: ₹4.2 L, ₹1.35 Cr, ₹85,000. */
    function inr_short(int|float|null $amount): string
    {
        $a = (float) $amount;
        if (abs($a) >= 1e7) {
            return '₹'.rtrim(rtrim(number_format($a / 1e7, 2), '0'), '.').' Cr';
        }
        if (abs($a) >= 1e5) {
            return '₹'.rtrim(rtrim(number_format($a / 1e5, 1), '0'), '.').' L';
        }

        return inr($a);
    }
}

if (! function_exists('safe_html')) {
    /**
     * Admin-written rich text (service, industry, legal pages): keep formatting tags, drop scripts,
     * event handlers, inline styles and javascript: links. Defence in depth if an admin account is ever misused.
     */
    function safe_html(?string $html): string
    {
        $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><blockquote><a><table><thead><tbody><tr><th><td><hr><span><small>';
        $clean = strip_tags((string) $html, $allowed);
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = preg_replace('/\s+style\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $clean);

        return preg_replace('/href\s*=\s*("|\')\s*(javascript|data|vbscript):[^"\']*\1/i', 'href="#"', $clean);
    }
}

if (! function_exists('tr')) {
    /** Translated attribute of a translatable model, falling back to English. */
    function tr(?\Illuminate\Database\Eloquent\Model $model, string $attribute): mixed
    {
        if (! $model) {
            return null;
        }

        return $model->getTranslation($attribute, app()->getLocale(), true);
    }
}

if (! function_exists('img')) {
    /** Responsive image URLs for images/baaz/{name}-{w}.webp produced by tools/web_images.py. */
    function img(?string $name, int $w = 1600): ?string
    {
        if (! $name) {
            return null;
        }
        if (str_starts_with($name, 'http') || str_starts_with($name, '/')) {
            return $name;
        }

        return asset("images/site/{$name}-{$w}.webp");
    }
}

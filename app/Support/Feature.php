<?php

namespace App\Support;

class Feature
{
    public static function enabled(string $key): bool
    {
        if (str_starts_with($key, 'reports.') && config('features.advanced_reports', false) === true) {
            return true;
        }

        return config("features.{$key}", false) === true;
    }

    public static function anyReportEnabled(): bool
    {
        if (config('features.advanced_reports', false) === true) {
            return true;
        }

        foreach (config('features.reports', []) as $enabled) {
            if ($enabled === true) {
                return true;
            }
        }

        return false;
    }
}

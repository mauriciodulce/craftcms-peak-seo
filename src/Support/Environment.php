<?php

namespace MauricioDulce\PeakSeo\Support;

/**
 * The settings that depend on the environment (local, staging or production).
 */
class Environment
{
    public static function isIndexable(): bool
    {
        $field = match (app()->environment()) {
            'local' => 'noindexLocal',
            'staging' => 'noindexStaging',
            'production' => 'noindexProduction',
            default => null,
        };

        return $field !== null && ! Globals::seo()->bool($field);
    }

    public static function hasTrackers(): bool
    {
        $field = match (app()->environment()) {
            'local' => 'trackersLocal',
            'staging' => 'trackersStaging',
            'production' => 'trackersProduction',
            default => null,
        };

        return $field !== null && Globals::seo()->bool($field);
    }
}

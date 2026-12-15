<?php

namespace App\Support;

final class SiteSection
{
    public static function current(): string
    {
        $routeName = request()->route()?->getName();

        if ($routeName === 'website.feature') {
            return 'feature-'.request()->route('slug');
        }

        return match ($routeName) {
            'home' => 'home',
            'website.features' => 'features',
            'website.solutions' => 'solutions',
            'website.pricing' => 'pricing',
            'website.schools' => 'schools',
            'website.about' => 'about',
            'website.help-center' => 'help',
            'website.contact' => 'contact',
            'website.demo' => 'demo',
            'website.status' => 'status',
            'platform.owner.home' => 'platform',
            default => 'page',
        };
    }
}

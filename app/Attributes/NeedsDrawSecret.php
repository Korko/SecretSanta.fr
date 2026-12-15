<?php

declare(strict_types=1);

namespace App\Attributes;

use Attribute;
use ReflectionClass;

// A queued job or notification that reads the draw's encrypted data: only these get the draw secret in their payload
// (see AppServiceProvider::bootJobs). Any other job runs without it
#[Attribute(Attribute::TARGET_CLASS)]
final class NeedsDrawSecret
{
    /** @var array<class-string, bool> */
    private static array $cache = [];

    /** @param object|string $class The job or notification, or its class name */
    public static function on(object|string $class): bool
    {
        $name = is_object($class) ? $class::class : $class;
        if (! class_exists($name)) {
            return false;
        }

        return self::$cache[$name] ??= (new ReflectionClass($name))->getAttributes(self::class) !== [];
    }
}

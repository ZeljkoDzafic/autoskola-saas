<?php

declare(strict_types=1);

namespace Tests\Feature\Support;

use App\Models\Location;
use Illuminate\Support\Facades\Event;
use Tests\DatabaseTestCase;

/**
 * Laravel 12 auto-discovers listeners in app/Listeners; an additional explicit
 * Event::listen() registration would run the same listener twice. This guards
 * against that (and against double observer registration on models).
 */
final class ListenerRegistrationTest extends DatabaseTestCase
{
    public function test_no_event_has_the_same_listener_registered_twice(): void
    {
        $duplicates = [];
        foreach (array_keys(Event::getRawListeners()) as $event) {
            $seen = [];
            foreach (Event::getRawListeners()[$event] as $listener) {
                if (! is_string($listener) && ! is_array($listener)) {
                    continue; // closures cannot be compared by identity
                }
                $key = is_array($listener) ? implode('@', array_map(fn ($part) => is_object($part) ? $part::class : (string) $part, $listener)) : $listener;
                if (isset($seen[$key])) {
                    $duplicates[] = $event.' => '.$key;
                }
                $seen[$key] = true;
            }
        }

        $this->assertSame([], $duplicates);
    }

    public function test_discovered_listeners_are_not_also_registered_explicitly(): void
    {
        $dir = app_path('Listeners');
        if (! is_dir($dir)) {
            $this->assertTrue(true);

            return;
        }
        $explicit = file_get_contents(app_path('Providers/AppServiceProvider.php'));
        foreach (glob($dir.'/*.php') as $file) {
            $class = basename($file, '.php');
            $this->assertStringNotContainsString($class.'::class', $explicit, "{$class} is auto-discovered; do not register it explicitly.");
        }
    }

    public function test_audit_observer_runs_once_per_write(): void
    {
        $event = 'eloquent.created: '.Location::class;
        $listeners = Event::getRawListeners()[$event] ?? [];
        $this->assertCount(1, $listeners);
    }
}

<?php

declare(strict_types=1);

/*
 * The job contract (OPS-06; openspec: background-jobs, "Every job limits its
 * attempts and running time", "Personal data is encrypted on the queue").
 * Every queued class under app/ names its queue and declares its tries,
 * backoff and timeout as attributes, so they can be read without running it.
 * Queued notifications are addressed to people, so they are always encrypted.
 */

use App\Support\Queue\QueueName;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;

/**
 * Every concrete class under app/ that implements ShouldQueue.
 *
 * @return list<class-string>
 */
function queuedClasses(): array
{
    $base = dirname(__DIR__, 2).'/app';
    $classes = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $class = 'App\\'.str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen($base) + 1));

        if (! class_exists($class)) {
            continue;
        }

        $reflection = new ReflectionClass($class);

        if (! $reflection->isAbstract() && $reflection->implementsInterface(ShouldQueue::class)) {
            $classes[] = $class;
        }
    }

    sort($classes);

    return $classes;
}

test('every queued class names its queue and declares tries, backoff and timeout', function () {
    $problems = [];
    $queues = array_map(fn (QueueName $queue) => $queue->value, QueueName::cases());

    foreach (queuedClasses() as $class) {
        $reflection = new ReflectionClass($class);
        $queue = $reflection->getAttributes(Queue::class)[0] ?? null;

        if ($queue === null || ! in_array($queue->newInstance()->queue, $queues, true)) {
            $problems[] = "{$class}: #[Queue] with a QueueName";
        }

        foreach ([Tries::class => '#[Tries]', Timeout::class => '#[Timeout]'] as $attribute => $label) {
            if ($reflection->getAttributes($attribute) === []) {
                $problems[] = "{$class}: {$label}";
            }
        }

        if ($reflection->getAttributes(Backoff::class) === [] && ! $reflection->hasMethod('backoff')) {
            $problems[] = "{$class}: #[Backoff] or a backoff() method";
        }
    }

    expect($problems)->toBe([], "Queued classes missing declarations:\n".implode("\n", $problems));
});

test('every queued notification is encrypted on the queue', function () {
    $unencrypted = array_values(array_filter(
        queuedClasses(),
        fn (string $class) => is_subclass_of($class, Notification::class) && ! is_subclass_of($class, ShouldBeEncrypted::class),
    ));

    expect($unencrypted)->toBe([]);
});

test('finds the queued classes it checks', function () {
    expect(queuedClasses())->not->toBeEmpty();
});

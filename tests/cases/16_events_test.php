<?php

/**
 * Case: Events
 *
 * Tests Dispatcher listen/dispatch/hasListeners/getListeners, payload,
 * event() helper, listener string class.
 */

use Mova\Events\Dispatcher;
use Mova\Events\Event;
use Mova\Tests\Runner;

$app = app_boot(false);

class OrderPlacedTestEvent extends Event
{
}

class TestEventListener
{
    public function __invoke(Event $event): string
    {
        return 'from-listener-class:' . implode(',', $event->payload());
    }
}

return [
    'Dispatcher::listen + dispatch callback' => function () {
        $dispatcher = new Dispatcher();
        $captured = [];
        $dispatcher->listen(OrderPlacedTestEvent::class, function (Event $e) use (&$captured) {
            $captured[] = $e->payload();
        });

        $event = new OrderPlacedTestEvent(['order_id' => 9]);
        $dispatcher->dispatch($event);

        Runner::assertCount(1, $captured);
        Runner::assertSame(['order_id' => 9], $captured[0]);
    },

    'dispatch collects listener results' => function () {
        $dispatcher = new Dispatcher();
        $dispatcher->listen(OrderPlacedTestEvent::class, fn ($e) => 'result-A');
        $dispatcher->listen(OrderPlacedTestEvent::class, fn ($e) => 'result-B');

        $results = $dispatcher->dispatch(new OrderPlacedTestEvent());
        Runner::assertSame(['result-A', 'result-B'], $results);
    },

    'dispatch event without listener -> empty no-op array' => function () {
        $dispatcher = new Dispatcher();
        Runner::assertSame([], $dispatcher->dispatch(new OrderPlacedTestEvent()));
    },

    'hasListeners()' => function () {
        $dispatcher = new Dispatcher();
        Runner::assertFalse($dispatcher->hasListeners(OrderPlacedTestEvent::class));
        $dispatcher->listen(OrderPlacedTestEvent::class, fn ($e) => null);
        Runner::assertTrue($dispatcher->hasListeners(OrderPlacedTestEvent::class));
    },

    'getListeners() returns registrations' => function () {
        $dispatcher = new Dispatcher();
        $dispatcher->listen(OrderPlacedTestEvent::class, fn ($e) => null);
        Runner::assertCount(1, $dispatcher->getListeners()[OrderPlacedTestEvent::class]);
    },

    'listener as string class is instantiated' => function () {
        $dispatcher = new Dispatcher();
        $dispatcher->listen(OrderPlacedTestEvent::class, TestEventListener::class);
        $results = $dispatcher->dispatch(new OrderPlacedTestEvent(['a', 'b']));
        Runner::assertSame(['from-listener-class:a,b'], $results);
    },

    'Event::payload + getName default = class name' => function () {
        $event = new OrderPlacedTestEvent(['x' => 1]);
        Runner::assertSame(['x' => 1], $event->payload());
        Runner::assertSame(OrderPlacedTestEvent::class, $event->getName());
    },

    'event() helper dispatches via container binding' => function () {
        app('events')->listen(OrderPlacedTestEvent::class, fn ($e) => 'helper-fired');
        $results = event(new OrderPlacedTestEvent());
        Runner::assertContains('helper-fired', $results);
    },

    'EventServiceProvider binds events dispatcher' => function () {
        Runner::assertInstanceOf(Dispatcher::class, app('events'));
    },
];

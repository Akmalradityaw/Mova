<?php

namespace Mova\Events;

class Dispatcher
{
    protected array $listeners = [];

    /**
     * Register listener for event.
     */
    public function listen(string $eventClass, callable|string $listener): void
    {
        $this->listeners[$eventClass][] = $listener;
    }

    /**
     * Dispatch event to all listeners.
     */
    public function dispatch(Event $event): array
    {
        $eventClass = $event->getName();
        $results = [];

        foreach ($this->listeners[$eventClass] ?? [] as $listener) {
            if (is_string($listener) && class_exists($listener)) {
                $listener = new $listener();
            }

            if (is_callable($listener)) {
                $results[] = $listener($event);
            }
        }

        return $results;
    }

    /**
     * Check if event has listeners.
     */
    public function hasListeners(string $eventClass): bool
    {
        return !empty($this->listeners[$eventClass]);
    }

    /**
     * Get all registered listeners.
     */
    public function getListeners(): array
    {
        return $this->listeners;
    }
}
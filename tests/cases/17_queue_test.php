<?php

/**
 * Case: Queue (Sync)
 *
 * Tests SyncQueue push/later immediate execution, Job payload,
 * queue() helper + Dispatcher.
 */

use Mova\Queue\Dispatcher as QueueDispatcher;
use Mova\Queue\Job;
use Mova\Queue\SyncQueue;
use Mova\Tests\Runner;

$app = app_boot(false);

class TestSyncJob extends Job
{
    public string $executed = '';
    public static array $executions = [];

    public function __construct(array $payload = [])
    {
        parent::__construct($payload);
    }

    public function handle(): void
    {
        static::$executions[] = $this->payload();
    }
}

return [
    'SyncQueue::push executes job immediately' => function () {
        TestSyncJob::$executions = [];
        $queue = new SyncQueue();
        $queue->push(new TestSyncJob(['task' => 'send-email']));
        Runner::assertCount(1, TestSyncJob::$executions);
        Runner::assertSame(['task' => 'send-email'], TestSyncJob::$executions[0]);
    },

    'SyncQueue::later executes immediately (delay ignored)' => function () {
        TestSyncJob::$executions = [];
        $queue = new SyncQueue();
        $queue->later(10, new TestSyncJob(['delayed' => true]));
        Runner::assertCount(1, TestSyncJob::$executions);
        Runner::assertSame(['delayed' => true], TestSyncJob::$executions[0]);
    },

    'Job::payload round-trip' => function () {
        $job = new Job(['a' => 1, 'b' => 2]);
        Runner::assertSame(['a' => 1, 'b' => 2], $job->payload());
    },

    'Dispatcher::dispatch calls queue push' => function () {
        TestSyncJob::$executions = [];
        $dispatcher = new QueueDispatcher(new SyncQueue());
        $dispatcher->dispatch(new TestSyncJob(['via-dispatcher' => true]));
        Runner::assertCount(1, TestSyncJob::$executions);
    },

    'Dispatcher::dispatchLater' => function () {
        TestSyncJob::$executions = [];
        $dispatcher = new QueueDispatcher(new SyncQueue());
        $dispatcher->dispatchLater(5, new TestSyncJob(['later' => 1]));
        Runner::assertCount(1, TestSyncJob::$executions);
    },

    'queue() helper returns Dispatcher' => function () {
        Runner::assertInstanceOf(QueueDispatcher::class, queue());
    },

    'QueueServiceProvider binds queue' => function () {
        Runner::assertInstanceOf(QueueDispatcher::class, app('queue'));
    },
];

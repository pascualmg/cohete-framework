<?php

namespace Cohete\Bus;

use Evenement\EventEmitter;
use React\EventLoop\LoopInterface;

class ReactMessageBus implements MessageBus
{
    private readonly EventEmitter $emitter;

    public function __construct(private readonly LoopInterface $loop)
    {
        $this->emitter = new EventEmitter();
    }

    public function publish(Message $message): void
    {
        $this->loop->futureTick(function () use ($message) {
            $this->emitter->emit(
                $message->name,
                [$message->payload]
            );
        });
    }

    public function subscribe(string $messageName, callable $listener): void
    {
        $this->emitter->on(
            $messageName,
            function ($payload) use ($listener) {
                $this->loop->futureTick(function () use ($listener, $payload) {
                    $listener($payload);
                });
            }
        );
    }
}

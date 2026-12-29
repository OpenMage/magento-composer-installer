<?php

namespace MagentoHackathon\Composer\Magento\Event;

use Composer\EventDispatcher\Event;

/**
 * Class EventManager
 * @package MagentoHackathon\Composer\Magento\Event
 * @author  Aydin Hassan <aydin@hotmail.co.uk>
 * @see EventManagerTest
 */
class EventManager
{
    private array $listeners = [];

    public function listen(string $event, callable $callback): void
    {
        if (!isset($this->listeners[$event])) {
            $this->listeners[$event] = [$callback];
        } else {
            $this->listeners[$event][] = $callback;
        }
    }

    public function dispatch(Event $event): void
    {
        if (!isset($this->listeners[$event->getName()])) {
            return;
        }

        foreach ($this->listeners[$event->getName()] as $listener) {
            call_user_func_array($listener, [$event]);
        }
    }
}

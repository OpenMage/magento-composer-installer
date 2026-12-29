<?php

declare(strict_types=1);

namespace MagentoHackathon\Composer\Magento\Event;

use Composer\EventDispatcher\Event;
use PHPUnit\Framework\TestCase;

/**
 * Class EventManagerTest
 * @author Aydin Hassan <aydin@hotmail.co.uk>
 */
final class EventManagerTest extends TestCase
{
    private \MagentoHackathon\Composer\Magento\Event\EventManager $eventManager;

    protected function setUp(): void
    {
        $this->eventManager = new EventManager();
    }

    public function testAddListener(): void
    {
        $calls = [];
        $this->eventManager->listen('some-event', function () use (&$calls): void {
            $calls[] = 'first';
        });
        $this->eventManager->listen('some-event', function () use (&$calls): void {
            $calls[] = 'second';
        });

        $this->eventManager->dispatch(new Event('some-event'));

        self::assertSame(['first', 'second'], $calls);
    }

    public function testDispatchReturnsNullIfNoListenersForEvent(): void
    {
        self::assertNull($this->eventManager->dispatch(new Event('no-listeners-for-me')));
    }

    public function testListenerIsCalledForAppropriateEvent(): void
    {
        $mockCallback = $this->getMockBuilder('stdClass')->addMethods(['callback'])->getMock();
        $mockCallback->expects(self::exactly(2))
            ->method('callback')
            ->willReturn(true);

        $this->eventManager->listen('some-event', [$mockCallback, 'callback']);
        $this->eventManager->listen('some-event', [$mockCallback, 'callback']);

        $this->eventManager->dispatch(new Event('some-event'));
    }
}

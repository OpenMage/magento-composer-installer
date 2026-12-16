<?php

namespace MagentoHackathon\Composer\Magento\Event;

use Composer\EventDispatcher\Event;
use PHPUnit\Framework\TestCase;

/**
 * Class EventManagerTest
 * @author Aydin Hassan <aydin@hotmail.co.uk>
 */
class EventManagerTest extends TestCase
{
    /**
     * @var EventManager
     */
    protected $eventManager;

    public function setUp(): void
    {
        $this->eventManager = new EventManager();
    }

    public function testListenThrowsExceptionIfArgument2NotCallable()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Second argument should be a callable. Got: "NULL"');
        $this->eventManager->listen('some-event', null);
    }

    public function testAddListener()
    {
        $calls = array();
        $this->eventManager->listen('some-event', function () use (&$calls) {
            $calls[] = 'first';
        });
        $this->eventManager->listen('some-event', function () use (&$calls) {
            $calls[] = 'second';
        });

        $this->eventManager->dispatch(new Event('some-event'));

        $this->assertSame(array('first', 'second'), $calls);
    }

    public function testDispatchReturnsNullIfNoListenersForEvent()
    {
        $this->assertNull($this->eventManager->dispatch(new Event('no-listeners-for-me')));
    }

    public function testListenerIsCalledForAppropriateEvent()
    {
        $mockCallback = $this->getMockBuilder('stdClass')->addMethods(array('callback'))->getMock();
        $mockCallback->expects($this->exactly(2))
            ->method('callback')
            ->will($this->returnValue(true));

        $this->eventManager->listen('some-event', array($mockCallback, 'callback'));
        $this->eventManager->listen('some-event', array($mockCallback, 'callback'));

        $this->eventManager->dispatch(new Event('some-event'));
    }
}

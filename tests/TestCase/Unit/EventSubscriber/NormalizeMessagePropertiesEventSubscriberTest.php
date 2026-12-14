<?php

declare(strict_types=1);

namespace MessageBusBundle\Tests\TestCase\Unit\EventSubscriber;

use Interop\Amqp\Impl\AmqpMessage;
use MessageBusBundle\Events\PrePublishEvent;
use MessageBusBundle\EventSubscriber\NormalizeMessagePropertiesEventSubscriber;
use PHPUnit\Framework\TestCase;

class NormalizeMessagePropertiesEventSubscriberTest extends TestCase
{
    private NormalizeMessagePropertiesEventSubscriber $subscriber;

    protected function setUp(): void
    {
        $this->subscriber = new NormalizeMessagePropertiesEventSubscriber();
    }

    public function testNormalizesDateTimeToTimestamp(): void
    {
        $dateTime = new \DateTime('2026-12-14 09:58:59', new \DateTimeZone('UTC'));
        $message = new AmqpMessage('', ['time' => $dateTime]);

        $this->subscriber->normalize(new PrePublishEvent($message));

        $this->assertSame($dateTime->getTimestamp(), $message->getProperty('time'));
    }

    public function testNormalizesDateTimeImmutableToTimestamp(): void
    {
        $dateTime = new \DateTimeImmutable('2026-12-14 09:58:59', new \DateTimeZone('UTC'));
        $message = new AmqpMessage('', ['time' => $dateTime]);

        $this->subscriber->normalize(new PrePublishEvent($message));

        $this->assertSame($dateTime->getTimestamp(), $message->getProperty('time'));
    }

    public function testNormalizesNestedDateTimeToTimestamp(): void
    {
        $dateTime = new \DateTime('2026-12-14 09:58:59', new \DateTimeZone('UTC'));
        $message = new AmqpMessage('', ['x-death' => [['time' => $dateTime, 'count' => 1]]]);

        $this->subscriber->normalize(new PrePublishEvent($message));

        $this->assertSame($dateTime->getTimestamp(), $message->getProperty('x-death')[0]['time']);
        $this->assertSame(1, $message->getProperty('x-death')[0]['count']);
    }

    public function testLeavesNonDateTimeValuesUntouched(): void
    {
        $message = new AmqpMessage('', ['foo' => 'bar', 'count' => 1]);

        $this->subscriber->normalize(new PrePublishEvent($message));

        $this->assertSame('bar', $message->getProperty('foo'));
        $this->assertSame(1, $message->getProperty('count'));
    }
}

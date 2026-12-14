<?php

declare(strict_types=1);

namespace MessageBusBundle\EventSubscriber;

use MessageBusBundle\Events;
use MessageBusBundle\Events\PrePublishEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class NormalizeMessagePropertiesEventSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            Events::PRODUCER__PRE_PUBLISH => 'normalize',
        ];
    }

    public function normalize(PrePublishEvent $event): void
    {
        $message = $event->getMessage();
        $properties = $this->normalizeValues($message->getProperties());

        foreach ($properties as $key => $value) {
            $message->setProperty($key, $value);
        }
    }

    private function normalizeValues(array $values): array
    {
        foreach ($values as $key => $value) {
            if ($value instanceof \DateTime || $value instanceof \DateTimeImmutable) {
                $values[$key] = $value->getTimestamp();
            } elseif (is_array($value)) {
                $values[$key] = $this->normalizeValues($value);
            }
        }

        return $values;
    }
}

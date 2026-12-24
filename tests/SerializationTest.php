<?php

declare(strict_types=1);

namespace Ramsey\Collection\Test;

use PHPUnit\Framework\TestCase;
use Ramsey\Collection\AbstractCollection;
use Ramsey\Collection\Collection;
use Ramsey\Collection\DoubleEndedQueue;
use Ramsey\Collection\Exception\InvalidArgumentException;
use Ramsey\Collection\Map\TypedMap;
use Ramsey\Collection\Queue;
use Ramsey\Collection\Set;

use function serialize;
use function unserialize;

class SerializationTest extends TestCase
{
    public function testCollectionRetainsTypeWhenEmpty(): void
    {
        $collection = unserialize(serialize(new Collection('string')));
        $this->assertInstanceOf(Collection::class, $collection);

        $this->assertSame('string', $collection->getType());
        $this->expectException(InvalidArgumentException::class);
        $collection->add(42);
    }

    public function testSetRetainsTypeAndUniqueness(): void
    {
        $set = unserialize(serialize(new Set('int', [42])));
        $this->assertInstanceOf(Set::class, $set);

        $this->assertSame('int', $set->getType());
        $set->add(42);
        $this->assertSame([42], $set->toArray());
    }

    public function testQueueRetainsTypeAndOrder(): void
    {
        $queue = unserialize(serialize(new Queue('int', [1, 2])));
        $this->assertInstanceOf(Queue::class, $queue);

        $this->assertSame('int', $queue->getType());
        $queue->add(3);
        $this->assertSame([1, 2, 3], $queue->toArray());
    }

    public function testDoubleEndedQueueRetainsTypeAtBothEnds(): void
    {
        $queue = unserialize(serialize(new DoubleEndedQueue('int', [2])));
        $this->assertInstanceOf(DoubleEndedQueue::class, $queue);

        $queue->addFirst(1);
        $queue->addLast(3);
        $this->assertSame([1, 2, 3], $queue->toArray());
    }

    public function testMapRetainsBothTypesAndUserKeys(): void
    {
        $data = ['data' => 1, 'keyType' => 2, 'valueType' => 3];
        $map = unserialize(serialize(new TypedMap('string', 'int', $data)));
        $this->assertInstanceOf(TypedMap::class, $map);

        $this->assertSame('string', $map->getKeyType());
        $this->assertSame('int', $map->getValueType());
        $this->assertSame($data, $map->toArray());
        $this->expectException(InvalidArgumentException::class);
        $map->put('invalid', 'text');
    }

    public function testLegacyCollectionKeepsItsItems(): void
    {
        $collection = unserialize('O:28:"Ramsey\Collection\Collection":1:{i:0;i:42;}');

        $this->assertInstanceOf(Collection::class, $collection);
        $this->assertSame([42], $collection->toArray());
        $this->assertSame([42], $collection->__serialize());
    }

    public function testLegacyMapKeepsItsKeys(): void
    {
        $map = unserialize('O:30:"Ramsey\Collection\Map\TypedMap":1:{s:4:"data";i:42;}');

        $this->assertInstanceOf(TypedMap::class, $map);
        $this->assertSame(['data' => 42], $map->toArray());
        $this->assertSame(['data' => 42], $map->__serialize());
    }

    public function testFixedTypeCollectionKeepsItsSerializationFormat(): void
    {
        $collection = new class ([42]) extends AbstractCollection {
            public function getType(): string
            {
                return 'int';
            }
        };

        $this->assertSame([42], $collection->__serialize());
    }

    public function testMixedCollectionPreservesNullAndUserKeys(): void
    {
        $data = ['data' => null, 'elementType' => 'int'];
        $collection = unserialize(serialize(new Collection('mixed', $data)));
        $this->assertInstanceOf(Collection::class, $collection);

        $this->assertSame('mixed', $collection->getType());
        $this->assertSame($data, $collection->toArray());
    }
}

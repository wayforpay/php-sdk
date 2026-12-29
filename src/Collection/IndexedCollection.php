<?php

declare(strict_types=1);

namespace WayForPay\SDK\Collection;

/**
 * Stores SDK domain objects in insertion order and exposes numeric indices without a collection dependency.
 *
 * @internal
 * @template T of object
 * @implements \ArrayAccess<int, T>
 * @implements \IteratorAggregate<int, T>
 */
abstract class IndexedCollection implements \ArrayAccess, \Countable, \IteratorAggregate
{
    /** @var array<int, T> */
    private array $items = [];

    public function __construct($array = null)
    {
        if ($array !== null) {
            $this->addAll($array);
        }
    }

    /** @return $this */
    public function add($item)
    {
        $this->assertItem($item);
        $this->items[] = $item;

        return $this;
    }

    public function addAll($items): void
    {
        if (!is_array($items) && !$items instanceof \Traversable) {
            throw new \InvalidArgumentException('The items must be an array or Traversable');
        }

        foreach ($items as $item) {
            $this->add($item);
        }
    }

    /** @return list<T> */
    public function values(): array
    {
        return array_values($this->items);
    }

    /** @return array<int, T> */
    public function toArray(): array
    {
        return $this->items;
    }

    public function count(): int
    {
        return count($this->items);
    }

    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    /** @return T */
    public function get($index)
    {
        return $this->offsetGet($index);
    }

    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists($this->normalizeIndex($offset), $this->items);
    }

    /** @return T */
    public function offsetGet(mixed $offset): mixed
    {
        if (!$this->offsetExists($offset)) {
            throw new \OutOfBoundsException('No element at position ' . $offset);
        }

        return $this->items[(int) $offset];
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        $index = $this->normalizeIndex($offset);
        $this->assertItem($value);
        $this->items[$index] = $value;
    }

    public function offsetUnset(mixed $offset): void
    {
        if (!$this->offsetExists($offset)) {
            throw new \InvalidArgumentException('The key ' . $offset . ' is not present in the collection');
        }

        unset($this->items[(int) $offset]);
    }

    /** @return array{items: array<int, T>} */
    public function __serialize(): array
    {
        return ['items' => $this->items];
    }

    /** @param array{items: array<int, T>} $data */
    public function __unserialize(array $data): void
    {
        if (!isset($data['items']) || !is_array($data['items'])) {
            throw new \InvalidArgumentException('Invalid serialized collection data');
        }

        foreach ($data['items'] as $index => $item) {
            if (!is_int($index) || $index < 0) {
                throw new \InvalidArgumentException('Invalid collection index in serialized data');
            }

            $this->assertItem($item);
        }

        $this->items = $data['items'];
    }

    /** @phpstan-assert T $item */
    abstract protected function assertItem(mixed $item): void;

    private function normalizeIndex(mixed $index): int
    {
        if (!is_numeric($index) || $index < 0) {
            throw new \InvalidArgumentException('The index must be a non-negative number');
        }

        return (int) $index;
    }
}

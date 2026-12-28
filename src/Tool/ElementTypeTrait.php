<?php

/**
 * This file is part of the ramsey/collection library
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @copyright Copyright (c) Ben Ramsey <ben@benramsey.com>
 * @license http://opensource.org/licenses/MIT MIT
 */

declare(strict_types=1);

namespace Ramsey\Collection\Tool;

use function is_array;
use function is_string;

/**
 * @internal
 *
 * @template T
 */
trait ElementTypeTrait
{
    private readonly string $elementType;

    public function getType(): string
    {
        return $this->elementType;
    }

    /** @return array<array-key, T|string|array<array-key, T>> */
    public function __serialize(): array
    {
        if (!isset($this->elementType)) {
            return parent::__serialize();
        }

        return ["\0elementType" => $this->elementType, 'data' => $this->data];
    }

    /** @param array<array-key, mixed> $data */
    public function __unserialize(array $data): void
    {
        // Older payloads contain only the items, without the declared type.
        if (is_string($data["\0elementType"] ?? null) && is_array($data['data'] ?? null)) {
            $this->elementType = $data["\0elementType"];
            $data = $data['data'];
        }

        /** @var array<array-key, T> $items */
        $items = $data;
        parent::__unserialize($items);
    }
}

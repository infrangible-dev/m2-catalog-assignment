<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Model;

/**
 * The changes of the products of a category.
 *
 * Only products that were assigned by a rule are removed. Products that were assigned by hand stay in the category.
 */
class Changes
{
    /** @var int[] products to add to the category */
    public readonly array $added;

    /** @var int[] products to remove from the category */
    public readonly array $removed;

    /** @var int[] products that are no longer remembered as assigned by a rule */
    public readonly array $forgotten;

    /**
     * @param int[] $currentIds products in the category
     * @param int[] $assignedIds products that were assigned by a rule before
     * @param int[] $matchingIds products that fulfill the conditions now
     */
    public function __construct(array $currentIds, array $assignedIds, array $matchingIds)
    {
        $this->added = array_values(array_diff($matchingIds, $currentIds));
        $this->forgotten = array_values(array_diff($assignedIds, $matchingIds));
        $this->removed = array_values(array_intersect($this->forgotten, $currentIds));
    }

    /**
     * Tells whether the category has to be saved.
     *
     * @return bool
     */
    public function hasProductChanges(): bool
    {
        return $this->added !== [] || $this->removed !== [];
    }
}

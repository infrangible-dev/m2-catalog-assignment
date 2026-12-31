<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Test\Unit\Model;

use Infrangible\CatalogAssignment\Model\Changes;
use PHPUnit\Framework\TestCase;

/**
 * Tests the changes of the products of a category.
 */
class ChangesTest extends TestCase
{
    /**
     * New products are added, and former ones are removed.
     *
     * @return void
     */
    public function testAddAndRemove(): void
    {
        $changes = new Changes([1, 2], [1, 2], [2, 3]);

        $this->assertSame([3], $changes->added);
        $this->assertSame([1], $changes->removed);
        $this->assertSame([1], $changes->forgotten);
        $this->assertTrue($changes->hasProductChanges());
    }

    /**
     * Products that were assigned by hand stay in the category, whether they fulfill the conditions or not.
     *
     * @return void
     */
    public function testManualProducts(): void
    {
        $changes = new Changes([1, 2], [], [2]);

        $this->assertSame([], $changes->added);
        $this->assertSame([], $changes->removed);
        $this->assertFalse($changes->hasProductChanges());
    }

    /**
     * Products that were already removed by hand are only forgotten.
     *
     * @return void
     */
    public function testRemovedByHand(): void
    {
        $changes = new Changes([], [1], []);

        $this->assertSame([], $changes->removed);
        $this->assertSame([1], $changes->forgotten);
        $this->assertFalse($changes->hasProductChanges());
    }
}

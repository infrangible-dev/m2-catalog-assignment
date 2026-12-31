<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogAssignment\Model\Condition;
use Infrangible\CatalogAssignment\Model\ConditionChecker;
use Infrangible\CatalogAssignment\Model\Config\Source\Custom;
use Infrangible\Core\Model\ValueMatcher;
use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests checking the conditions with products.
 */
class ConditionCheckerTest extends TestCase
{
    /**
     * A special price has to be lower than the price and valid today.
     *
     * @return void
     */
    public function testSpecialPrice(): void
    {
        $this->assertTrue($this->isMatching(Custom::SPECIAL_PRICE, ['price' => '10.00', 'special_price' => '8.00']));
        $this->assertFalse($this->isMatching(Custom::SPECIAL_PRICE, ['price' => '10.00', 'special_price' => '12.00']));
        $this->assertFalse($this->isMatching(Custom::SPECIAL_PRICE, ['price' => '10.00']));
        $this->assertFalse(
            $this->isMatching(Custom::SPECIAL_PRICE, ['price' => '10.00', 'special_price' => '8.00'], false)
        );
    }

    /**
     * The special price of a bundle is a percentage.
     *
     * @return void
     */
    public function testBundle(): void
    {
        $this->assertTrue($this->isMatching(Custom::SPECIAL_PRICE, ['special_price' => '80'], true, 'bundle'));
    }

    /**
     * A new product needs at least one of the two dates.
     *
     * @return void
     */
    public function testNew(): void
    {
        $this->assertFalse($this->isMatching(Custom::NEW_PRODUCT, []));
        $this->assertTrue($this->isMatching(Custom::NEW_PRODUCT, ['news_from_date' => '2026-01-01 00:00:00']));
        $this->assertFalse($this->isMatching(Custom::NEW_PRODUCT, ['news_to_date' => '2026-01-01 00:00:00'], false));
    }

    /**
     * The single values of a multiselect attribute are compared.
     *
     * @return void
     */
    public function testAttribute(): void
    {
        $attribute = $this->createStub(AbstractAttribute::class);
        $attribute->method('getAttributeCode')->willReturn('material');
        $attribute->method('getData')->willReturn('multiselect');
        $attribute->method('usesSource')->willReturn(true);

        $condition = $this->createStub(Condition::class);
        $condition->method('getOperator')->willReturn('==');
        $condition->method('getValue')->willReturn('12');

        $checker = $this->createChecker(true);

        $this->assertTrue(
            $checker->isAttributeMatching($this->createProduct(['material' => '5,12']), $condition, $attribute)
        );
        $this->assertFalse(
            $checker->isAttributeMatching($this->createProduct(['material' => '5,121']), $condition, $attribute)
        );
    }

    /**
     * Checks a special condition.
     *
     * @param string $customCondition
     * @param array $values
     * @param bool $isInInterval
     * @param string $typeId
     *
     * @phpstan-param array<string, string> $values
     *
     * @return bool
     */
    private function isMatching(
        string $customCondition,
        array $values,
        bool $isInInterval = true,
        string $typeId = 'simple'
    ): bool {
        return $this->createChecker($isInInterval)->isCustomMatching(
            $this->createProduct($values, $typeId),
            $customCondition,
            1
        );
    }

    /**
     * Creates the checker.
     *
     * @param bool $isInInterval
     *
     * @return ConditionChecker
     */
    private function createChecker(bool $isInInterval): ConditionChecker
    {
        $timezone = $this->createStub(TimezoneInterface::class);
        $timezone->method('isScopeDateInInterval')->willReturn($isInInterval);

        return new ConditionChecker(new ValueMatcher(), $timezone, new Variables());
    }

    /**
     * Creates a product.
     *
     * @param array $values
     * @param string $typeId
     *
     * @phpstan-param array<string, string> $values
     *
     * @return Product
     */
    private function createProduct(array $values, string $typeId = 'simple'): Product
    {
        $product = $this->createStub(Product::class);
        $product->method('getTypeId')->willReturn($typeId);
        $product->method('getData')->willReturnCallback(
            static fn (string $attributeCode): ?string => $values[ $attributeCode ] ?? null
        );

        return $product;
    }
}

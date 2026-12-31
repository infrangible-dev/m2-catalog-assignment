<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Store\Model\System\Store;

/**
 * The default values, and the store views by website and store.
 */
class StoreView implements OptionSourceInterface
{
    /**
     * @param Store $store
     */
    public function __construct(protected Store $store)
    {
    }

    /**
     * Returns the store views for a select field.
     *
     * @return array
     * @phpstan-return array<int, array<string, mixed>>
     */
    public function toOptionArray(): array
    {
        $options = [['value' => '0', 'label' => __('Default Values')]];

        foreach ($this->store->getStoreValuesForForm() as $option) {
            if (is_array($option)) {
                $options[] = $option;
            }
        }

        return $options;
    }
}

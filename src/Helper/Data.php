<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Helper;

use Infrangible\Core\Helper\Stores;

/**
 * Reads the settings.
 */
class Data
{
    /**
     * @param Stores $storeHelper
     */
    public function __construct(protected Stores $storeHelper)
    {
    }

    /**
     * Tells whether the products are assigned.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->storeHelper->getStoreConfigFlag('infrangible_catalogassignment/general/enabled');
    }
}

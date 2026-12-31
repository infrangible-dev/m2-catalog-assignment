<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Task\Cron;

use Infrangible\Task\Cron\Base;
use Infrangible\CatalogAssignment\Traits\Task;

/**
 * The cron job task_catalog_assignment, which assigns products to categories.
 */
class Assignment extends Base
{
    use Task;
}

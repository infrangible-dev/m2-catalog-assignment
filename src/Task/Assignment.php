<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Task;

use Exception;
use Infrangible\CatalogAssignment\Helper\Data;
use Infrangible\CatalogAssignment\Model\CategoryProducts;
use Infrangible\CatalogAssignment\Model\MatchingProducts;
use Infrangible\CatalogAssignment\Model\ResourceModel\AssignedProducts;
use Infrangible\CatalogAssignment\Model\ResourceModel\Rule\CollectionFactory;
use Infrangible\Core\Helper\Registry;
use Infrangible\SimpleMail\Model\MailFactory;
use Infrangible\Task\Helper\Data as TaskHelper;
use Infrangible\Task\Model\ResourceModel\RunFactory as RunResourceFactory;
use Infrangible\Task\Model\RunFactory;
use Infrangible\Task\Task\Base;
use InvalidArgumentException;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem\Driver\File;
use Psr\Log\LoggerInterface;

/**
 * Assigns products to categories by rules.
 *
 * Products that no longer fulfill the conditions are removed, if they were assigned by a rule before.
 */
class Assignment extends Base
{
    /** @var bool */
    private bool $emptyRun = true;

    /**
     * @param File $file
     * @param Registry $registryHelper
     * @param TaskHelper $helper
     * @param LoggerInterface $logging
     * @param DirectoryList $directoryList
     * @param RunFactory $runFactory
     * @param RunResourceFactory $runResourceFactory
     * @param MailFactory $mailFactory
     * @param Data $assignmentHelper
     * @param CollectionFactory $ruleCollectionFactory
     * @param MatchingProducts $matchingProducts
     * @param CategoryProducts $categoryProducts
     * @param AssignedProducts $assignedProducts
     */
    public function __construct(
        File $file,
        Registry $registryHelper,
        TaskHelper $helper,
        LoggerInterface $logging,
        DirectoryList $directoryList,
        RunFactory $runFactory,
        RunResourceFactory $runResourceFactory,
        MailFactory $mailFactory,
        protected Data $assignmentHelper,
        protected CollectionFactory $ruleCollectionFactory,
        protected MatchingProducts $matchingProducts,
        protected CategoryProducts $categoryProducts,
        protected AssignedProducts $assignedProducts
    ) {
        parent::__construct(
            $file,
            $registryHelper,
            $helper,
            $logging,
            $directoryList,
            $runFactory,
            $runResourceFactory,
            $mailFactory
        );
    }

    /**
     * Resets the result of a previous run.
     *
     * @return void
     */
    protected function prepare(): void
    {
        $this->emptyRun = true;
    }

    /**
     * Updates the categories of all rules, and the ones of former rules.
     *
     * @return bool false if a rule is incomplete or a category could not be changed
     */
    protected function runTask(): bool
    {
        // the test mode shows the changes before the assignment is enabled
        if (! $this->assignmentHelper->isEnabled() && ! $this->isTest()) {
            $this->logging->debug('The assignment of categories is disabled');

            return true;
        }

        $result = true;

        // the categories of former rules lose the products that were assigned by them
        $matchingIds = array_fill_keys($this->assignedProducts->getCategoryIds(), []);
        $skippedCategoryIds = [];

        $rules = $this->ruleCollectionFactory->create();

        $rules->addActiveFilter();

        foreach ($rules->getItems() as $rule) {
            try {
                $productIds = $this->matchingProducts->getProductIds($rule);
            } catch (InvalidArgumentException | LocalizedException $exception) {
                $this->logging->error(
                    sprintf(
                        'The categories of the rule: %s are not changed because: %s',
                        $rule->getName(),
                        $exception->getMessage()
                    )
                );

                $skippedCategoryIds += array_flip($rule->getCategoryIds());
                $result = false;

                continue;
            }

            $this->logging->info(sprintf('%d product(s) match the rule: %s', count($productIds), $rule->getName()));

            foreach ($rule->getCategoryIds() as $categoryId) {
                $matchingIds[ $categoryId ] = ($matchingIds[ $categoryId ] ?? []) + array_flip($productIds);
            }
        }

        foreach (array_diff_key($matchingIds, $skippedCategoryIds) as $categoryId => $productIds) {
            $result = $this->updateCategory($categoryId, array_keys($productIds)) && $result;
        }

        return $result;
    }

    /**
     * Does nothing after the run.
     *
     * @param bool $success
     *
     * @return void
     */
    protected function dismantle(bool $success): void // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock
    {
        // every category is finished on its own, there is nothing to clean up
    }

    /**
     * Tells whether nothing was changed.
     *
     * @return bool
     */
    public function isEmptyRun(): bool
    {
        return $this->emptyRun;
    }

    /**
     * Updates a category and writes the changes to the log.
     *
     * @param int $categoryId
     * @param int[] $productIds
     *
     * @return bool
     */
    private function updateCategory(int $categoryId, array $productIds): bool
    {
        try {
            $changes = $this->categoryProducts->update($categoryId, $productIds, $this->isTest());
        } catch (Exception $exception) {
            $this->logging->error(
                sprintf('Could not change the category with ID: %d because: %s', $categoryId, $exception->getMessage())
            );

            return false;
        }

        if ($changes === null) {
            $this->logging->warning(sprintf('The category with ID: %d does not exist', $categoryId));
        } elseif ($changes->hasProductChanges()) {
            $this->emptyRun = false;

            $this->logging->info(
                sprintf(
                    '%s %d product(s) to and %s %d product(s) from the category with ID: %d',
                    $this->isTest() ? 'Would add' : 'Added',
                    count($changes->added),
                    $this->isTest() ? 'remove' : 'removed',
                    count($changes->removed),
                    $categoryId
                )
            );
        }

        return true;
    }
}

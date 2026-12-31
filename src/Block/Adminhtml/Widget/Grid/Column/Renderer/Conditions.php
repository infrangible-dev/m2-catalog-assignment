<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Block\Adminhtml\Widget\Grid\Column\Renderer;

use FeWeDev\Base\Variables;
use Infrangible\CatalogAssignment\Model\Condition;
use Infrangible\CatalogAssignment\Model\Config\Source\Custom;
use Infrangible\CatalogAssignment\Model\Rule;
use Infrangible\Core\Helper\Attribute;
use Magento\Backend\Block\Context;
use Magento\Backend\Block\Widget\Grid\Column\Renderer\AbstractRenderer;
use Magento\Catalog\Model\Product;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;

/**
 * Shows the conditions of a rule with links to edit them.
 */
class Conditions extends AbstractRenderer
{
    /**
     * @param Context $context
     * @param Attribute $attributeHelper
     * @param Custom $customConditions
     * @param Variables $variables
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        protected Attribute $attributeHelper,
        protected Custom $customConditions,
        protected Variables $variables,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the conditions and a link to add one.
     *
     * @param DataObject $row
     *
     * @return string
     */
    public function render(DataObject $row): string
    {
        if (! $row instanceof Rule) {
            return '';
        }

        $links = array_map(
            fn (Condition $condition): string => sprintf(
                '<a href="%s">%s</a>',
                $this->_escaper->escapeUrl(
                    $this->getUrl('*/condition/edit', ['rule_id' => $row->getId(), 'id' => $condition->getId()])
                ),
                $this->_escaper->escapeHtml($this->getConditionText($condition))
            ),
            $row->getConditions()->getItems()
        );

        return sprintf(
            '<div style="float: right;">&raquo; <a href="%s">%s</a></div><div>%s</div>',
            $this->_escaper->escapeUrl($this->getUrl('*/condition/add', ['rule_id' => $row->getId()])),
            $this->_escaper->escapeHtml(__('Add')->render()),
            implode('<br />', $links)
        );
    }

    /**
     * Returns the text of a condition.
     *
     * @param Condition $condition
     *
     * @return string
     */
    private function getConditionText(Condition $condition): string
    {
        $customCondition = $condition->getCustomCondition();

        if ($customCondition !== '') {
            $label = $this->customConditions->toOptions()[ $customCondition ] ?? null;

            return $label === null ? $customCondition : $label->render();
        }

        $value = $condition->getValue();

        try {
            $attribute = $this->attributeHelper->getAttribute(Product::ENTITY, (string)$condition->getAttributeId());
            $label = $this->variables->stringValueOrDefault($attribute->getData('frontend_label'));

            if ($attribute->usesSource() && $value !== '') {
                $optionText = $attribute->getSource()->getOptionText($value);
                $value = is_scalar($optionText) && $optionText !== false ? (string)$optionText : $value;
            }
        } catch (LocalizedException) {
            $label = (string)$condition->getAttributeId();
        }

        return trim(sprintf('%s %s %s', $label, $condition->getOperator(), mb_strimwidth($value, 0, 60, '...')));
    }
}

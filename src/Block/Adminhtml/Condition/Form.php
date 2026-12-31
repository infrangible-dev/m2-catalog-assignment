<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAssignment\Block\Adminhtml\Condition;

use Infrangible\CatalogAssignment\Model\Config\Source\Custom;
use Magento\Framework\Exception\LocalizedException;

/**
 * Form of a condition.
 */
class Form extends \Infrangible\BackendWidget\Block\Form
{
    /**
     * Adds the fields.
     *
     * @param \Magento\Framework\Data\Form $form
     *
     * @return void
     * @throws LocalizedException
     */
    protected function prepareFields(\Magento\Framework\Data\Form $form): void
    {
        $fieldSet = $form->addFieldset('general', ['legend' => __('General')]);

        $this->addEavAttributeProductFieldWithUpdate(
            $fieldSet,
            'attribute_id',
            __('Attribute')->render(),
            ['value']
        );
        $this->addOperatorField($fieldSet, 'operator', __('Operator')->render());
        $this->addEavAttributeValueField($fieldSet, 'attribute_id', 'value', __('Value')->render());
        $this->addOptionsClassField(
            $fieldSet,
            'custom_condition',
            __('Special Condition')->render(),
            Custom::class,
            null
        );

        $form->getElement('value')?->setData('note', __('Separate several values with commas.'));
        $form->getElement('custom_condition')?->setData('note', __('Instead of an attribute.'));
    }
}

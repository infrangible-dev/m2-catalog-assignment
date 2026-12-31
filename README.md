# Infrangible Catalog Assignment

Assigns products to categories automatically: a sale category with all current special prices, a category for new
products or one for a brand. The rules run every night, so the categories follow the attributes of the products.

## Rules

The rules are managed under Infrangible Solutions > Category Assignment > Manage Rules. A rule has:

- **Categories**, one or several.
- **Values of Store View:** which values the conditions check, the default ones or those of a store view.
- **Assign Configurable Products of Variants:** if a variant fulfills the conditions, its configurable product is
  assigned as well.
- **Active:** turns the rule on or off.

The conditions are added in the list of the rules. A product has to fulfill all of them. For alternatives, create
several rules with the same category. A condition is either an attribute with an operator and a value, or one of:

- **Has a current special price:** lower than the price and valid today in the time zone of the store view.
- **Is currently set as new:** according to the dates "Set Product as New From/To".

## Behavior

- **Products assigned by hand stay.** Only products that a rule has assigned are removed when they no longer fulfill
  the conditions, or when the rule is deleted or deactivated.
- **Incomplete rules change nothing:** if a rule has no conditions, or one of its attributes was deleted, its categories
  stay as they are, and the log contains an error.
- A changed category is saved like in the admin area, so indexes, product addresses with category path and caches are
  updated.
- New products get the position 0 in the category.

## Configuration

Stores > Configuration > Infrangible Solutions > Category Assignment > Enabled. The assignment is disabled by default.

The cron job `task_catalog_assignment` runs every night at 2:30 in the time zone of the default configuration. The
schedule can be changed under Tasks > Category Assignment.

## Test run

The test mode shows the changes in the log without changing a category, also while the assignment is disabled:

```bash
bin/magento task:catalog_assignment --console --test
```

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

## Installation

```bash
composer require infrangible/m2-catalog-assignment
bin/magento module:enable Infrangible_CatalogAssignment
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible Catalog Assignment is licensed under the MIT License - see the LICENSE file for details.

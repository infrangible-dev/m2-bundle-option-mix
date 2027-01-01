# Infrangible Bundle Option Mix

Lets customers fill a bundle product freely: a crate of 12 bottles, a box of 6 cupcakes, a tea set of 5 to 10 kinds. The
customer enters a quantity for each choice, and the bundle can only be ordered with an allowed number of pieces.

## Setting up a bundle

1. Create a bundle product with an option of the input type **Checkbox** and add the products to choose from.
2. Enter the allowed number of pieces in the group **Mix and Match** of the bundle: **Minimum Pieces** and **Maximum
   Pieces**. The same number in both fields asks for exactly this number. An empty field means no limit.

Bundles without these values stay as they are.

## How it works

- Each choice of the checkbox options gets a quantity field on the product page. A line shows how many pieces are still
  missing or too many, and the price follows the quantities.
- The pieces of all checkbox options are added up. Options of other types do not count, for example a select of the
  packaging.
- The numbers apply to one bundle. Customers who order two crates with a different content add them one after the other.
- The number of pieces is also checked when the bundle is added to the cart, also with the APIs.
- The "From" price is the price of the cheapest allowed content, and the "To" price the one of the most expensive.
- Sorting and filtering by price in product lists use the same prices, including the tier prices of the choices.

## Limitations

- The product page part is built for the standard Magento frontend (Luma and Luma-based themes). For
  the Hyvä theme, there is a separate module, see above.
- The price range of the GraphQL API does not know the minimum.
- An option with only one choice needs no selection in Magento, so it gets no quantity field. Use at least two choices.
- Carts keep their content if the numbers of a bundle are changed later.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

For the Hyvä theme: [Infrangible Bundle Option Mix Hyvä](https://www.infrangible.dev/modules/bundle-option-mix-hyva).

## Installation

```bash
composer require infrangible/m2-bundle-option-mix
bin/magento module:enable Infrangible_BundleOptionMix
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile`.

## License

Infrangible Bundle Option Mix is licensed under the MIT License - see the LICENSE file for details.

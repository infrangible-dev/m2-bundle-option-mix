# Changelog

## 1.1.0

### Fixed

- The price index contains the price of the cheapest and the most expensive allowed content. Before, sorting and
  filtering by price, and modules that read the index, used the price of a single piece. The index is built again by the
  cron job after the update.

## 1.0.0

- First version.

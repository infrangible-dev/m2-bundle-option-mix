/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

/**
 * Tells other scripts that the prices of the bundle are ready.
 */
define(['jquery'], function ($) {
    'use strict';

    return function (priceBundle) {
        $.widget('mage.priceBundle', priceBundle, {
            _create: function () {
                this._super();
                this.element.trigger('infrangibleBundlePricesReady');
            }
        });

        return $.mage.priceBundle;
    };
});

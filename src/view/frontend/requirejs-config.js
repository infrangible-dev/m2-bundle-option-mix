/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

const config = {
    map: {
        '*': {
            bundleOptionMix: 'Infrangible_BundleOptionMix/js/mix'
        }
    },
    config: {
        mixins: {
            'Magento_Bundle/js/price-bundle': {
                'Infrangible_BundleOptionMix/js/price-bundle-mixin': true
            }
        }
    }
};

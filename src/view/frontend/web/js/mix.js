/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

/**
 * Adds a quantity field to each choice of the checkbox options of a bundle and shows how many pieces are missing.
 */
define([
    'jquery',
    'mage/translate'
], function ($, $t) {
    'use strict';

    // $.widget() returns the constructor, which is $.infrangible.bundleOptionMix
    return $.widget('infrangible.bundleOptionMix', {
        options: {
            minimum: 0,
            maximum: 0,
            // the quantities of an edited bundle by option ID and selection ID
            quantities: {},
            choiceSelector: 'input[type="checkbox"].bundle.option',
            messageSelector: '.bundle-mix-message',
            buttonSelector: '.action.tocart'
        },

        _create: function () {
            const self = this;

            this.element.addClass('bundle-mix');

            this.fields = this.element.find(this.options.choiceSelector).map(function () {
                const match = /^bundle_option\[(\d+)]\[(\d+)]$/.exec(this.name);

                return match ? self._createField($(this), match[1], match[2]) : null;
            }).get();

            // the prices can be ready before or after this script
            this.element.on('infrangibleBundlePricesReady', this._start.bind(this));
            this._start();
        },

        /**
         * Adds the quantity field to a choice.
         *
         * @param {jQuery} choice
         * @param {string} optionId
         * @param {string} selectionId
         * @return {Object}
         */
        _createField: function (choice, optionId, selectionId) {
            const field = {choice: choice, optionId: optionId, selectionId: selectionId},
                label = choice.siblings('label').first(),
                input = $('<input>', {
                    type: 'number',
                    min: 0,
                    step: 1,
                    name: 'bundle_option_qty[' + field.optionId + '][' + field.selectionId + ']',
                    'class': 'input-text bundle-mix-quantity',
                    'aria-label': $t('Quantity') + ': ' + label.text().trim().replace(/\s+/g, ' '),
                    disabled: choice.prop('disabled')
                });

            field.input = input.val(this._getStartQuantity(field));

            choice.parent().addClass('bundle-mix-row');
            choice.addClass('bundle-mix-choice').attr({tabindex: -1, 'aria-hidden': true}).after(
                $('<span>', {'class': 'bundle-mix-control'}).append(
                    this._createButton(field, -1, '−', $t('Decrease')),
                    input,
                    this._createButton(field, 1, '+', $t('Increase'))
                )
            );

            input.on('change', this._onChange.bind(this, field));

            // a click on the name of the choice adds the first piece or removes all
            choice.on('click', this._onChoiceClick.bind(this, field));

            return field;
        },

        /**
         * Creates a button that changes the quantity by one.
         *
         * @param {Object} field
         * @param {number} step
         * @param {string} text
         * @param {string} label
         * @return {jQuery}
         */
        _createButton: function (field, step, text, label) {
            return $('<button>', {
                type: 'button',
                'class': 'bundle-mix-button',
                'aria-label': label,
                disabled: field.choice.prop('disabled'),
                text: text
            }).on('click', function () {
                field.input.val(Math.max(0, this._getQuantity(field) + step)).trigger('change');
            }.bind(this));
        },

        /**
         * Returns the first quantity: the one of the edited bundle, or one piece of the preselected choices.
         *
         * @param {Object} field
         * @return {number}
         */
        _getStartQuantity: function (field) {
            const quantities = this.options.quantities[field.optionId] || {};

            if (!field.choice.prop('checked')) {
                return 0;
            }

            return parseInt(quantities[field.selectionId], 10) || 1;
        },

        /**
         * Returns the entered quantity.
         *
         * @param {Object} field
         * @return {number}
         */
        _getQuantity: function (field) {
            return Math.max(0, parseInt(field.input.val(), 10) || 0);
        },

        /**
         * Updates the page after a quantity was changed.
         *
         * @param {Object} field
         */
        _onChange: function (field) {
            field.input.val(this._getQuantity(field));

            this._updatePrice(field);
            this._updateMessage();
        },

        /**
         * Updates the quantity after a choice was clicked.
         *
         * @param {Object} field
         */
        _onChoiceClick: function (field) {
            field.input.val(field.choice.prop('checked') ? 1 : 0);

            this._onChange(field);
        },

        /**
         * Enters the default quantities of the preselected choices and updates the page.
         */
        _start: function () {
            const self = this;

            this.fields.forEach(function (field) {
                const selection = self._getSelection(field),
                    quantities = self.options.quantities[field.optionId] || {};

                if (selection && field.choice.prop('checked') && !quantities[field.selectionId]) {
                    field.input.val(parseInt(selection.qty, 10) || 1);
                }

                self._updatePrice(field);
            });

            this._updateMessage();
        },

        /**
         * Returns the price data of a choice, or undefined while the prices are not ready.
         *
         * @param {Object} field
         * @return {Object|undefined}
         */
        _getSelection: function (field) {
            const priceBundle = this.element.data('magePriceBundle'),
                option = priceBundle && priceBundle.options.optionConfig.options[field.optionId];

            return option ? option.selections[field.selectionId] : undefined;
        },

        /**
         * Passes the quantity of a choice to the price calculation of Magento.
         *
         * @param {Object} field
         */
        _updatePrice: function (field) {
            const quantity = this._getQuantity(field),
                selection = this._getSelection(field);

            field.choice.prop('checked', quantity > 0);

            if (selection) {
                selection.qty = quantity;
                field.choice.trigger('change');
            }
        },

        /**
         * Shows how many pieces are missing or too many.
         */
        _updateMessage: function () {
            const self = this,
                pieces = this.fields.reduce(function (sum, field) {
                    return sum + self._getQuantity(field);
                }, 0),
                text = this._getMessage(pieces);

            this.element.find(this.options.messageSelector).prop('hidden', text === '').text(text);
            this.element.find(this.options.buttonSelector).prop('disabled', text !== '');
        },

        /**
         * Returns the message for a number of pieces, or an empty text if it is allowed.
         *
         * @param {number} pieces
         * @return {string}
         */
        _getMessage: function (pieces) {
            const minimum = this.options.minimum,
                maximum = this.options.maximum;

            if (pieces < minimum) {
                return $t('Pieces still to select: %1').replace('%1', String(minimum - pieces));
            }

            if (maximum > 0 && pieces > maximum) {
                return $t('Pieces too many: %1').replace('%1', String(pieces - maximum));
            }

            return '';
        }
    });
});

/**
 * Copyright (c) 2026 Polkurier.pl
 * Licensed under the MIT License, see LICENSE.md
 */
/**
 * "Choose a pickup point" for one address of the multi-address checkout, beside each method that
 * delivers to a point, as in the one-page checkout. Each method keeps the point chosen for it;
 * the selected method's goes into a hidden field posted with the shipping methods. Opening the
 * map selects the method too.
 */
define([
    'jquery',
    'Polkurier_Shipping/js/model/points-map',
    'mage/translate',
    'Magento_Ui/js/modal/alert'
], function ($, pointsMap, $t, alert) {
    'use strict';

    return function (config, element) {
        const root = $(element),
            form = root.closest('form'),
            radios = form.find('input[name="shipping_method[' + config.addressId + ']"]'),
            input = root.find('input[type="hidden"]'),
            template = root.find('template[data-role="choice"]').prop('content'),
            prefix = config.carrierCode + '_',
            // The point chosen for each method: another method's choice doesn't undo it.
            chosen = {},
            labels = {};

        if (config.selected) {
            chosen[config.selected.method] = config.selected;
        }

        /**
         * @param {String} value a radio's value, e.g. "polkurier_DPD"
         * @returns {String|null} the method's code when it delivers to a point
         */
        function findPointMethod(value) {
            const code = value.indexOf(prefix) === 0 ? value.substring(prefix.length) : null;

            return code !== null && config.methods[code] ? code : null;
        }

        function findSelectedPointMethod() {
            return findPointMethod(radios.filter(':checked').val() || '');
        }

        function describe(code) {
            const point = chosen[code];

            return point ? '[' + point.id + '] ' + point.label : $t('No pickup point chosen');
        }

        function render() {
            const code = findSelectedPointMethod();

            Object.keys(labels).forEach(function (method) {
                labels[method].text(describe(method));
            });
            input.val(code !== null && chosen[code] ? chosen[code].id : '');
        }

        radios.each(function () {
            const radio = $(this),
                code = findPointMethod(this.value),
                choice = code !== null ? $(document.importNode(template, true)).children() : null;

            if (choice === null) {
                return;
            }
            labels[code] = choice.find('[data-role="point-label"]');
            choice.find('[data-role="choose-point"]').on('click', function () {
                radio.prop('checked', true).trigger('change');
                pointsMap.open(config, config.methods[code].providers, config.searchQuery, function (point) {
                    chosen[code] = {method: code, id: point.id, label: point.label};
                    render();
                });
            });
            // In a column of their own, side by side with the methods' names.
            $('label[for="' + this.id + '"]').after(choice).closest('.fieldset').addClass('has-pickup-points');
        });
        radios.on('change', render);
        form.on('submit', function (event) {
            const code = findSelectedPointMethod();

            if (code !== null && config.methods[code].required && !input.val()) {
                event.preventDefault();
                alert({content: $t('Choose a pickup point for the selected delivery method.')});
            }
        });
        render();
    };
});

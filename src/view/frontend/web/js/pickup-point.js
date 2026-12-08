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
            // The point chosen for each method: another method's choice doesn't undo it.
            chosen = {},
            labels = {};

        if (config.selected) {
            chosen[config.selected.method] = config.selected;
        }

        /**
         * @param {String} value a radio's value, e.g. "polkurier_DPD"
         * @returns {String|null} the method when it delivers to a point
         */
        function findPointMethod(value) {
            return config.methods[value] ? value : null;
        }

        function findSelectedPointMethod() {
            return findPointMethod(radios.filter(':checked').val() || '');
        }

        function describe(method) {
            const point = chosen[method];

            return point ? '[' + point.id + ']' + (point.label ? ' ' + point.label : '') : $t('No pickup point chosen');
        }

        function render() {
            const selected = findSelectedPointMethod();

            Object.keys(labels).forEach(function (method) {
                labels[method].text(describe(method));
            });
            input.val(selected !== null && chosen[selected] ? chosen[selected].id : '');
        }

        radios.each(function () {
            const radio = $(this),
                method = findPointMethod(this.value),
                choice = method !== null ? $(document.importNode(template, true)).children() : null;

            if (choice === null) {
                return;
            }
            labels[method] = choice.find('[data-role="point-label"]');
            choice.find('[data-role="choose-point"]').on('click', function () {
                radio.prop('checked', true).trigger('change');
                pointsMap.open({shippingMethod: method, searchQuery: config.searchQuery}, function (point) {
                    chosen[method] = {method: method, id: point.id, label: point.label};
                    render();
                });
            });
            // In a column of their own, side by side with the methods' names.
            $('label[for="' + this.id + '"]').after(choice).closest('.fieldset').addClass('has-pickup-points');
        });
        radios.on('change', render);
        form.on('submit', function (event) {
            const method = findSelectedPointMethod();

            if (method !== null && config.methods[method].required && !input.val()) {
                event.preventDefault();
                alert({content: $t('Choose a pickup point for the selected delivery method.')});
            }
        });
        render();
    };
});

define([], function () {
    'use strict';

    /**
     * Shared logic for the cart and checkout discount components.
     * Reads the breakdown and display settings sent by the server in the discount segment.
     *
     * @param {String} template
     * @returns {Function}
     */
    return function (template) {
        return function (Target) {
            return Target.extend({
                defaults: {
                    template: template
                },

                /**
                 * @returns {Object} {lines: Array, settings: Object}
                 */
                getPayload: function () {
                    var totals = typeof this.totals === 'function' ? this.totals() : null,
                        segments = totals && Array.isArray(totals.total_segments) ? totals.total_segments : [],
                        segment = segments.find(function (item) {
                            return item.code === 'discount';
                        }),
                        raw = segment && segment.extension_attributes ?
                            segment.extension_attributes.discount_breakdown : null,
                        payload = raw;

                    if (typeof raw === 'string') {
                        try {
                            payload = JSON.parse(raw);
                        } catch (e) {
                            payload = null;
                        }
                    }

                    if (!payload || typeof payload !== 'object' || Array.isArray(payload)) {
                        payload = {};
                    }

                    return {
                        lines: Array.isArray(payload.lines) ? payload.lines : [],
                        settings: payload
                    };
                },

                /**
                 * @returns {Array} [{label, description, amount, formatted}]
                 */
                getBreakdown: function () {
                    return this.getPayload().lines.map(function (line) {
                        var amount = parseFloat(line.amount) || 0;

                        return {
                            label: line.label || '',
                            description: line.description || '',
                            amount: amount,
                            formatted: this.getFormattedPrice(amount)
                        };
                    }, this);
                },

                /**
                 * @returns {Boolean}
                 */
                hasBreakdown: function () {
                    return this.getBreakdown().length > 0;
                },

                /**
                 * @returns {String}
                 */
                getBreakdownTitle: function () {
                    return this.getPayload().settings.title || '';
                },

                /**
                 * @returns {String}
                 */
                getTotalLabel: function () {
                    return this.getPayload().settings.total_label || '';
                },

                /**
                 * Configured color for a part of the block, or '' to keep the theme color.
                 *
                 * @param {String} key
                 * @returns {String}
                 */
                getColor: function (key) {
                    var colors = this.getPayload().settings.colors || {};

                    return colors[key] || '';
                },

                /**
                 * Style of a row: block background and divider color.
                 *
                 * @param {Boolean} withDivider
                 * @returns {Object}
                 */
                getRowStyle: function (withDivider) {
                    var style = {backgroundColor: this.getColor('background')};

                    if (withDivider) {
                        style.borderTopColor = this.getColor('divider');
                    }

                    return style;
                },

                /**
                 * Title of the single row shown when there is no breakdown.
                 *
                 * @returns {String}
                 */
                getTitle: function () {
                    var title = String(this._super() || '').trim(),
                        single = this.getPayload().settings.single_row_label || 'Descuento aplicado',
                        match = title.match(/^(?:discount|descuento)(?:\s*aplicado)?\s*(\(.*\))?$/i);

                    if (!title || match) {
                        return single + (match && match[1] ? ' ' + match[1] : '');
                    }

                    return title;
                }
            });
        };
    };
});

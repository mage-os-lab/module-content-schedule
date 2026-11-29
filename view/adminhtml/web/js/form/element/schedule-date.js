/**
 * Date field of "Publish at" / "Unpublish at": a typed value that is not a date is an error, not an empty date.
 *
 * The core date field turns a text it cannot read into an empty value, which empties the input and silently
 * clears the schedule on save. Here the text stays, the value is left as it was, and the field is in error,
 * which blocks the save until the text is corrected or removed.
 */
define([
    'moment',
    'mage/translate',
    'Magento_Ui/js/form/element/date'
], function (moment, $t, Date) {
    'use strict';

    return Date.extend({
        /**
         * Pass a readable (or empty) text to the core field; flag an unreadable one instead.
         *
         * @param {String} shiftedValue
         */
        onShiftedValueChange: function (shiftedValue) {
            var wasInvalid = this.typedInvalid;

            // Same parsing as the core field, so exactly the texts it would have emptied are flagged
            this.typedInvalid = !!shiftedValue && !moment(shiftedValue, this.pickerDateTimeFormat).isValid();

            if (!this.typedInvalid) {
                this._super(shiftedValue);
            }

            if (this.typedInvalid || wasInvalid) {
                this.validate();
            }
        },

        /**
         * An unreadable text is an error; otherwise the core validation.
         *
         * @returns {Object}
         */
        validate: function () {
            if (!this.typedInvalid || this.disabled() || !this.visible()) {
                return this._super();
            }

            this.error($t('Please enter a valid date.'));
            this.error.valueHasMutated();
            this.bubble('error', this.error(), this);

            if (this.source) {
                this.source.set('params.invalid', true);
            }

            return {
                valid: false,
                target: this
            };
        }
    });
});

/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 *
 * Runs a feed from the configuration page and shows how far it is.
 *
 * The run is posted in the background while a second request polls Feed\Progress, so the row shows
 * the product count climbing and the page keeps its state, instead of a spinner for as long as the
 * catalog takes.
 */
define([
    'jquery',
    'mage/translate'
], function ($, $t) {
    'use strict';

    var POLL_INTERVAL = 1000,
        // A run over a small catalogue is over before the eye registers it. Hold the finished bar
        // so the row itself says it succeeded, instead of only a message at the top of the page.
        HOLD_FINISHED = 2000;

    return function (config, element) {
        var $table = $(element),
            running = false;

        /**
         * @param {jQuery} $row
         * @param {Object|null} state
         */
        function showProgress($row, state) {
            var $box = $row.find('[data-role="mm-feed-progress"]'),
                total = state && state.total ? state.total : 0,
                written = state && state.written ? state.written : 0,
                percent = total > 0 ? Math.min(100, Math.round((written / total) * 100)) : 0;

            $box.show();
            $box.find('[data-role="mm-feed-progress-bar"]').css('width', percent + '%');
            $box.find('[data-role="mm-feed-progress-label"]').text(
                total > 0
                    ? $t('%1 of %2 product(s) written').replace('%1', written).replace('%2', total)
                    : $t('Collecting products...')
            );
        }

        /**
         * The text is set as text, never as markup: it comes from a response.
         *
         * @param {jQuery} $row
         * @param {String} text
         * @param {String} state
         */
        function showResult($row, text, state) {
            var $box = $row.find('[data-role="mm-feed-progress"]');

            $box.show().removeClass('done failed').addClass(state);
            $box.find('[data-role="mm-feed-progress-label"]').text(text);
        }

        /**
         * @param {jQuery} $row
         */
        function release($row) {
            running = false;
            $row.removeClass('running');
        }

        /**
         * @param {jQuery} $row
         */
        function poll($row) {
            var url = $row.data('progress-url');

            if (!running || !url) {
                return;
            }

            $.ajax({
                url: url,
                type: 'POST',
                dataType: 'json',
                showLoader: false,
                data: {form_key: config.formKey}
            }).always(function (response) {
                if (!running) {
                    return;
                }

                if (response && response.success && response.running) {
                    showProgress($row, response);
                }

                setTimeout(function () {
                    poll($row);
                }, POLL_INTERVAL);
            });
        }

        /**
         * @param {jQuery} $row
         * @param {String} url
         */
        function run($row, url) {
            if (running) {
                return;
            }

            running = true;
            $row.addClass('running');
            $row.find('[data-role="mm-feed-progress"]').removeClass('done failed');
            $row.find('.mm-feed-progress__track').show();
            $row.find('[data-role="mm-feed-progress-bar"]').css('width', '0');
            showProgress($row, null);
            poll($row);

            $.ajax({
                url: url,
                type: 'POST',
                dataType: 'json',
                showLoader: false,
                data: {form_key: config.formKey}
            }).done(function (response) {
                release($row);

                if (!response || !response.success) {
                    showResult(
                        $row,
                        response && response.error ? response.error : $t('Generating the feed failed.'),
                        'failed'
                    );

                    return;
                }

                $row.find('[data-role="mm-feed-progress-bar"]').css('width', '100%');
                showResult($row, '✓ ' + (response.message || $t('Finished')), 'done');
                setTimeout(function () {
                    $row.find('.mm-feed-progress__track').hide();
                }, HOLD_FINISHED);
            }).fail(function () {
                release($row);
                showResult($row, $t('Generating the feed failed.'), 'failed');
            });
        }

        $table.on('click', '[data-role="mm-feed-generate"]', function (event) {
            var $button = $(this);

            event.preventDefault();
            run($button.closest('[data-role="mm-feed-row"]'), $button.data('ajax-url'));
        });
    };
});

/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 *
 * "Generate Feeds" on the feed grid.
 *
 * The button used to navigate to an action that generated every feed before it answered, which
 * left the page on a spinner for as long as all catalogs together took. It now runs the store
 * views one after the other in the background and shows how far the current one is; the page is
 * reloaded at the end, so the grid lists the new runs.
 *
 * The result of every store view is carried over that reload in sessionStorage and shown as a page
 * message. A message in the server session got lost: the run releases the session, and the
 * progress polls write it back without what the run added.
 */
define([
    'jquery',
    'mage/translate'
], function ($, $t) {
    'use strict';

    var POLL_INTERVAL = 1000,
        RESULTS_KEY = 'mm-sooqr-feed-grid-results';

    /**
     * Show the results a run left for this page load, once.
     */
    function showStoredResults() {
        var results, $target;

        try {
            results = JSON.parse(window.sessionStorage.getItem(RESULTS_KEY) || '[]');
            window.sessionStorage.removeItem(RESULTS_KEY);
        } catch (e) {
            return;
        }

        if (!Array.isArray(results) || !results.length) {
            return;
        }

        $target = $('<div class="messages"></div>');
        results.forEach(function (result) {
            var type = result.type === 'error' ? 'error' : 'success';

            $target.append(
                $('<div class="message"></div>')
                    .addClass('message-' + type + ' ' + type)
                    .append($('<div></div>').attr('data-ui-id', 'messages-message-' + type).text(result.text))
            );
        });

        if ($('#messages').length) {
            $('#messages').first().prepend($target);
        } else {
            $('.page-main-actions').first().before($target);
        }
    }

    return function (config, element) {
        var $button = $(element),
            stores = config.stores || [],
            running = false,
            results = [],
            $status = null;

        showStoredResults();

        /**
         * The text is set as text, never as markup: part of it comes from a response.
         *
         * @param {String} text
         * @param {Number} percent
         */
        function show(text, percent) {
            if (!$status) {
                $status = $(
                    '<div class="mm-feed-grid-progress" data-role="mm-feed-grid-progress">' +
                    '<span data-role="mm-feed-progress-label"></span>' +
                    '<div class="mm-feed-progress__track">' +
                    '<div class="mm-feed-progress__bar" data-role="mm-feed-progress-bar"></div></div></div>'
                );
                $('.page-main-actions').first().after($status);
            }

            $status.find('[data-role="mm-feed-progress-label"]').text(text);
            $status.find('[data-role="mm-feed-progress-bar"]').css('width', percent + '%');
        }

        /**
         * @param {Object} store
         * @param {Number} index
         */
        function label(store, index) {
            return $t('Store view %1 of %2: %3')
                .replace('%1', index + 1)
                .replace('%2', stores.length)
                .replace('%3', store.name);
        }

        /**
         * @param {Object} store
         * @param {Number} index
         */
        function poll(store, index) {
            if (!running || running !== store.id) {
                return;
            }

            $.ajax({
                url: store.progressUrl,
                type: 'POST',
                dataType: 'json',
                showLoader: false,
                data: {form_key: window.FORM_KEY}
            }).always(function (response) {
                if (running !== store.id) {
                    return;
                }

                if (response && response.success && response.running && response.total > 0) {
                    show(
                        label(store, index) + ' - ' + $t('%1 of %2 product(s) written')
                            .replace('%1', response.written)
                            .replace('%2', response.total),
                        Math.min(100, Math.round((response.written / response.total) * 100))
                    );
                }

                setTimeout(function () {
                    poll(store, index);
                }, POLL_INTERVAL);
            });
        }

        /**
         * @param {Number} index
         */
        function run(index) {
            var store = stores[index];

            if (!store) {
                running = false;
                show($t('Refreshing...'), 100);
                try {
                    window.sessionStorage.setItem(RESULTS_KEY, JSON.stringify(results));
                } catch (e) {
                    // No storage: the grid still lists the runs.
                }
                window.location.reload();

                return;
            }

            running = store.id;
            show(label(store, index) + ' - ' + $t('Collecting products...'), 0);
            poll(store, index);

            // A store view that fails is reported with the others after the reload; the rest
            // still get their run.
            $.ajax({
                url: store.generateUrl,
                type: 'POST',
                dataType: 'json',
                showLoader: false,
                data: {form_key: window.FORM_KEY}
            }).done(function (response) {
                if (response && response.success) {
                    results.push({type: 'success', text: response.message || store.name});
                } else {
                    results.push({
                        type: 'error',
                        text: store.name + ': ' + ((response && response.error) || $t('Generating the feed failed.'))
                    });
                }
            }).fail(function () {
                results.push({type: 'error', text: store.name + ': ' + $t('Generating the feed failed.')});
            }).always(function () {
                run(index + 1);
            });
        }

        $button.on('click', function (event) {
            event.preventDefault();

            if (running !== false) {
                return;
            }

            if (!stores.length) {
                show($t('No stores found to generate feed'), 0);

                return;
            }

            $button.prop('disabled', true);
            run(0);
        });
    };
});

require([
    'jquery',
    'Magento_Ui/js/modal/modal',
    'loader'
], function ($, modal) {
    'use strict';

    const moduleName = 'sooqr';

    /**
     * Response data is text, never markup: log lines, test messages and version numbers come from the server as-is
     */
    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, (char) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        })[char]);
    }

    /**
     * The changelog is HTML written by Magmodules and fetched from version.magmodules.eu. Only the tags the
     * changelog format uses survive; other elements are reduced to their text, scripts and the like are dropped,
     * and no attribute gets through. A compromised version host then cannot run anything in the admin.
     */
    const CHANGELOG_TAGS = ['b', 'strong', 'i', 'em', 'u', 'br', 'p', 'ul', 'ol', 'li'],
        CHANGELOG_DROP = ['script', 'style', 'template', 'iframe', 'object', 'embed', 'svg', 'math'];

    function sanitizeChangelog(html) {
        const body = new DOMParser().parseFromString(String(html == null ? '' : html), 'text/html').body;

        const clean = (node) => {
            Array.from(node.childNodes).forEach((child) => {
                if (child.nodeType === Node.TEXT_NODE) {
                    return;
                }
                if (child.nodeType !== Node.ELEMENT_NODE || CHANGELOG_DROP.includes(child.localName)) {
                    child.remove();
                    return;
                }
                if (!CHANGELOG_TAGS.includes(child.localName)) {
                    child.replaceWith(document.createTextNode(child.textContent));
                    return;
                }
                Array.from(child.attributes).forEach((attribute) => child.removeAttribute(attribute.name));
                clean(child);
            });
        };
        clean(body);

        return body.innerHTML;
    }

    /**
     * The modals of this module by type. The modal widget moves its element out of the config form, and
     * every Magmodules module renders the same ids, so a modal is resolved once, inside this module's own
     * form, and read from here afterwards.
     */
    const modals = {};

    /**
     * Initialize modal
     */
    function initModal(type, options) {
        // Resolved once: the modal widget moves the element out of the form, so a second scoped lookup finds nothing.
        const $modal = $(`form[action*="section/sooqr_"] #mm-ui-result_${type}-modal`);
        if (!$modal.length) return;
        modals[type] = $modal;

        let defaultOptions = {
            modalClass: `mm-ui-modal ${moduleName}`,
            type: 'popup',
            responsive: true,
            innerScroll: true,
            title: options.title || '',
            buttons: [
                {
                    text: $.mage.__('Close window'),
                    class: 'mm-ui-modal-close',
                    click: function () {
                        this.closeModal();
                    }
                }
            ]
        };

        if (options.buttons) {
            let additionalButtons = {
                text: $.mage.__('download as .txt file'),
                class: 'mm-ui-button__download mm-ui-icon__download-alt',
                click: () => {
                    let elText = document.getElementById(`mm-ui-result_${options.buttons}`).innerText || '',
                        link = document.createElement('a');

                    link.setAttribute('download', `${options.buttons}-log.txt`);
                    link.setAttribute('href', 'data:text/plain;charset=utf-8,' + encodeURIComponent(elText));
                    link.click();
                }
            };

            defaultOptions.buttons.unshift(additionalButtons);
        }

        modal(defaultOptions, $modal);
        $modal.loader({texts: ''});
    }

    var successHandlers = {
        /**
         * Handle debug/error/test log responses
         */
        logs(response, $container, type) {
            const $target = $container.find('.result').empty();

            // Anything but the list of entries is shown as text: a "Log is empty" string, or the HTML
            // of a login page or an error page that came back instead of JSON, whose scripts
            // append() would run.
            if (!Array.isArray(response.result)) {
                $target.text(typeof response === 'string' ? response : '');
                return;
            }

            if (type === 'debug' || type === 'error') {
                $target.append(`<ul>${response.result.map((data) => this.tmpLogs(type, data)).join('')}</ul>`);
            }

            if (type === 'test') {
                $target.append(response.result.map((data) => this.tmpTest(type, data)).join(''));
            }
        },

        tmpLogs(type, data) {
            return `<li class="mm-ui-result_${type}-item">
                        <strong>${escapeHtml(data.date)}</strong>
                        <p>${escapeHtml(data.msg)}</p>
                    </li>`;
        },

        tmpTest(type, data) {
            let supportLinkHtml = '',
                resultMsg = data.result_code === 'failed' ? data.result_msg : '',
                resultText = data.result_code === 'success'
                    ? $.mage.__('Passed')
                    : $.mage.__('Failed'),
                svg = data.result_code === 'success'
                    ? `<svg xmlns="http://www.w3.org/2000/svg" width="27.5" height="27.5" viewBox="0 0 27.5 27.5">
                           <path d="M28.063,14.313A13.75,13.75,0,1,1,14.313.563,13.75,13.75,0,0,1,28.063,14.313Zm-15.34,7.281,10.2-10.2a.887.887,0,0,0,0-1.255L21.669,8.882a.887.887,0,0,0-1.255,0l-8.32,8.32L8.21,13.318a.887.887,0,0,0-1.255,0L5.7,14.572a.887.887,0,0,0,0,1.255l5.766,5.766a.887.887,0,0,0,1.255,0Z" transform="translate(-0.563 -0.563)" fill="#f5e077"/>
                       </svg>`
                    : `<svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" viewBox="0 0 30 30">
                           <path d="M18,3A15,15,0,1,0,33,18,15.005,15.005,0,0,0,18,3Zm1.5,22.5h-3v-3h3Zm0-6h-3v-9h3Z" transform="translate(-3 -3)" fill="#b41f1f"/>
                       </svg>`;

            if (data.support_link) {
                supportLinkHtml = `<a target="_blank" href="${escapeHtml(data.support_link)}"
                                      class="mm-ui-icon__help-rounded">
                                        ${$.mage.__('More information')}
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20.019" height="20.019" viewBox="0 0 20.019 20.019">
                                            <path d="M20.019,4.395V20.124a2.145,2.145,0,0,1-2.145,2.145H2.145A2.145,2.145,0,0,1,0,20.124V4.395A2.145,2.145,0,0,1,2.145,2.25H17.874A2.145,2.145,0,0,1,20.019,4.395Zm-3.932.715h-5a1.073,1.073,0,0,0-.758,1.831L11.754,8.37,3.017,17.107a.536.536,0,0,0,0,.758L4.4,19.252a.536.536,0,0,0,.758,0L13.9,10.515l1.429,1.429a1.073,1.073,0,0,0,1.831-.758v-5A1.072,1.072,0,0,0,16.086,5.11Z" transform="translate(0 -2.25)" fill="#55534f"/>
                                        </svg>
                                    </a>`;
            }

            return `<li class="mm-ui-result_${type}-item ${data.result_code}">
                        ${svg}
                        <div>
                            <strong>${resultText}</strong>
                            <div>
                                <p>${escapeHtml(data.test)}</p>
                                <p><em>${escapeHtml(resultMsg)}</em></p>
                            </div>
                            ${supportLinkHtml}
                        </div>
                    </li>`;
        },

        /**
         * Handle version check response
         */
        version(response, $container) {
            let resultText = $.mage.__('Great, you are using the latest version.'),
                resultClass = 'up',
                currentVersion = response.result.current_version.replace(/v|version/gi, ''),
                latestVersion = response.result.last_version.replace(/v|version/gi, '');

            if (this.isNewerVersion(latestVersion, currentVersion)) {
                resultClass = 'down';
                resultText = $.mage.__('There is a new version available <span>(%1)</span> see <button type="button" id="mm-ui-button_changelog">changelog</button>.')
                    .replace('%1', escapeHtml(latestVersion));
            }

            $container.html(
                `<strong class="mm-ui-version mm-ui-icon__thumbs-${resultClass}">
                    ${resultText}
                 </strong>`
            );
        },

        /**
         * Compare two semver strings, returns true if latest > current
         */
        isNewerVersion(latest, current) {
            let latestParts = latest.split('.').map(Number),
                currentParts = current.split('.').map(Number);

            for (let i = 0; i < Math.max(latestParts.length, currentParts.length); i++) {
                let l = latestParts[i] || 0,
                    c = currentParts[i] || 0;
                if (l > c) return true;
                if (l < c) return false;
            }

            return false;
        },

        /**
         * Handle changelog response
         */
        changelog(response, $container) {
            var listHTML = Object.keys(response).map((version) => {
                return `<li class="mm-ui-result_changelog-item">
                            <b>${escapeHtml(version)}</b>
                            <span class="mm-ui-divider">|</span>
                            <b>${escapeHtml(response[version].date)}</b>
                            <div>${sanitizeChangelog(response[version].changelog)}</div>
                        </li>`;
            });

            $container.find('.result').empty().append(listHTML.join(''));
        }
    };

    // Initialize modals on page load
    $(() => {
        initModal('debug',     {title: $.mage.__('Last 100 debug log records'), buttons: 'debug'});
        initModal('error',     {title: $.mage.__('Last 100 error log records'), buttons: 'error'});
        initModal('test',      {title: $.mage.__('Self-test')});
        initModal('changelog', {title: $.mage.__('Changelog')});
    });

    // Initialize loader on the version check block
    $('.mm-ui-result_version-wrapper').loader({texts: ''});

    /**
     * Ajax request event handler
     */
    // Scoped to this module's own config form: every Magmodules module binds the same id prefix on
    // document, so an unscoped handler also fires for the buttons of the other modules on the page.
    $(document).on('click', 'form[action*="section/sooqr_"] [id^=mm-ui-button]', function () {
        const action = this.id.split('_')[1],
            func = action === 'debug' ||
                   action === 'error' ||
                   action === 'test' ? 'logs' : action;
        let $modal,
            $result;

        if (action === 'version') {
            $modal = $(this).closest('form').find(`.mm-ui-result_${action}-wrapper`);
            $result = $modal.find(`#mm-ui-result_${action}`);
            $(this).fadeOut(300).addClass('mm-ui-disabled');
            $modal.loader('show');
        } else if (modals[action]) {
            $modal = modals[action];
            $result = $modal.find(`#mm-ui-result_${action}`);
            $modal.modal('openModal').loader('show');
        } else {
            // A button without a modal of its own, such as the help link: it does its own thing
            return;
        }

        $result.hide();

        fetch($modal.attr('data-mm-ui-endpoind-url'))
            .then((res) => res.clone().json().catch(() => res.text()))
            .then((data) => {
                successHandlers[func](data, $result, action);
            })
            .catch(() => {
                // A blocked request (an ad blocker) or a handler that throws still ends in a message
                const $target = $result.find('.result').length ? $result.find('.result') : $result;
                $target.empty().append(`<p>${escapeHtml($.mage.__(
                    "Failed to load data. Disable the ad blocker. If it didn't help, please contact us."
                ))}</p>`);
            })
            .finally(() => {
                // In finally rather than then(): a handler that throws otherwise leaves the spinner on screen
                $result.fadeIn();
                $modal.loader('hide');
            });
    });
});

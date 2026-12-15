#!/bin/bash
#
# Copyright Magmodules.eu. All rights reserved.
# See COPYING.txt for license details.
#
# Prepares a Magento shop for the Sooqr E2E suite. Run it from the Magento root, on the host or
# inside the container: bash /path/to/configure-sooqr.sh
# In a container it finds the Magento root itself when started from somewhere else.

set -e

if [ ! -f bin/magento ]; then
    for root in /data /var/www/html; do
        if [ -f "$root/bin/magento" ]; then
            cd "$root"
            break
        fi
    done
fi

if [ ! -f bin/magento ]; then
    echo "Run this from the Magento root (bin/magento not found in $(pwd))" >&2
    exit 1
fi

# The module and its feed
bin/magento config:set sooqr_general/general/enable 1
bin/magento config:set sooqr_data/general/enable 1

# The admin token request is refused while two-factor authentication is enabled
if grep -q Magento_TwoFactorAuth app/etc/config.php; then
    bin/magento module:disable Magento_TwoFactorAuth Magento_AdminAdobeImsTwoFactorAuth -f 2>/dev/null || true
fi

# The Adobe usage modal blocks the admin on first login. Its config path only exists while the
# module is enabled, so the disable comes first and the config:set may fail.
bin/magento module:disable Magento_AdminAnalytics -f 2>/dev/null || true
bin/magento config:set admin/usage/enabled 0 2>/dev/null || true

# Admin pages are opened by URL; a secret key would redirect them to the dashboard
bin/magento config:set admin/security/use_form_key 0
bin/magento config:set admin/captcha/enable 0
bin/magento config:set admin/security/admin_account_sharing 1
bin/magento config:set admin/security/session_lifetime 86400

# No mail transport on the box
bin/magento config:set system/smtp/disable 1

bin/magento cache:flush

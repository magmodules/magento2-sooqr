/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
import { test, expect, Page } from '@playwright/test';
import SooqrApi from 'Services/SooqrApi';
import { gotoSettled, settle } from 'Helpers/gotoSettled';
import { SKU } from 'Fixtures/test-data';

const api = new SooqrApi();
const ACCOUNT = 'SQ-123456-1';

/**
 * The storefront side: the snippet that loads Sooqr, and the links Sooqr's results use to put a
 * product in the cart, on the wishlist or in the comparison. Sooqr's own script is never loaded:
 * its hosts are answered with an empty response.
 */
test.describe('Search snippet', () => {
  test.beforeEach(async ({ context }) => {
    await context.route(/sooqr\.com|spotler/, (route) => route.fulfill({ status: 204, body: '' }));
  });

  test.afterAll(() => {
    api.setDefaultFeedConfig();
  });

  test('with the search switched off the storefront carries no snippet', async ({ page }) => {
    api.setDefaultFeedConfig({ 'sooqr_search/frontend/enable': '0' });

    await gotoSettled(page, '');

    expect(await page.content()).not.toContain('_wssq');
  });

  test('with the search switched on the snippet loads Sooqr for the configured account', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));
    api.setDefaultFeedConfig({
      'sooqr_search/frontend/enable': '1',
      'sooqr_general/credentials/account_id': ACCOUNT,
    });

    await gotoSettled(page, '');

    const calls = await page.evaluate(() => (window as unknown as { _wssq: unknown[][] })._wssq);
    expect(Array.isArray(calls), 'the snippet ran').toBe(true);
    const load = calls.find((call) => call[0] === '_load') as [string, { suggest: { account: string; fieldId: string[] } }];
    expect(load[1].suggest.account).toBe(ACCOUNT);
    expect(load[1].suggest.fieldId).toContain('search');
    expect(calls.some((call) => call[0] === 'suggest._setLocale' && /^[a-z]{2}_[A-Z]{2}$/.test(String(call[1])))).toBe(true);
    expect(errors, 'JS errors on the page').toEqual([]);
  });

  /**
   * The add-to-cart of the search results has a Luma and a Hyvä build, picked by the hyva_ layout
   * handle. The end-to-end image runs Luma only, so this pins the Luma side: the RequireJS component
   * is wired and the Hyvä loader stays out of the page. The Hyvä side is checked on a Hyvä store.
   */
  test('on Luma the add-to-cart of the results runs on RequireJS and the Hyvä build stays out', async ({ page }) => {
    api.setDefaultFeedConfig({
      'sooqr_search/frontend/enable': '1',
      'sooqr_search/frontend/add_to_cart': '1',
      'sooqr_search/frontend/add_to_cart_ajax': '1',
      'sooqr_general/credentials/account_id': ACCOUNT,
    });

    // The markup as served: Luma removes a text/x-magento-init script from the DOM once it ran it.
    const response = await page.goto('', { waitUntil: 'domcontentloaded' });
    const html = await response!.text();
    await settle(page);

    expect(html).toContain('Magmodules_Sooqr/js/add-to-cart');
    expect(html).not.toContain('data-sooqr-loader');
  });
});

test.describe('Custom loader', () => {
  test.afterAll(() => {
    api.setDefaultFeedConfig();
  });

  test('the custom loader requests the snippet of the account instead of the standard script', async ({ page, context }) => {
    const requested: string[] = [];
    await context.route(/sooqr\.com|spotler/, (route) => {
      requested.push(route.request().url());
      return route.fulfill({ status: 204, body: '' });
    });
    api.setDefaultFeedConfig({
      'sooqr_search/frontend/enable': '1',
      'sooqr_search/frontend/loader': 'custom',
      'sooqr_general/credentials/account_id': ACCOUNT,
    });

    await gotoSettled(page, '');

    await expect.poll(() => requested.join(' ')).toContain('static.spotlersearch.com/custom/123456/snippet.js');
    expect(requested.filter((url) => url.endsWith('/sooqr.js'))).toEqual([]);
  });
});

/**
 * The form key of the visitor's session, as the storefront hands it out: Magento's own script puts it
 * in a cookie on the first page.
 */
async function formKey(page: Page): Promise<string> {
  await gotoSettled(page, '');
  const cookie = (await page.context().cookies()).find((c) => c.name === 'form_key');
  expect(cookie, 'the storefront set a form key').toBeTruthy();

  return cookie!.value;
}

test.describe('Links from the search results', () => {
  test.afterAll(() => {
    api.setDefaultFeedConfig();
  });

  test('the add-to-cart link refuses while it is switched off', async ({ page }) => {
    api.setDefaultFeedConfig({ 'sooqr_search/frontend/enable': '1', 'sooqr_search/frontend/add_to_cart': '0' });
    const productId = api.productIds([SKU.SIMPLE])[SKU.SIMPLE];

    await gotoSettled(page, `sooqr/cart/add/?product=${productId}&qty=1`);

    await expect(page.locator('.message-error').first()).toContainText('Controller disabled in admin');
  });

  test('the add-to-cart link puts the product in the cart when it is switched on', async ({ page }) => {
    api.setDefaultFeedConfig({ 'sooqr_search/frontend/enable': '1', 'sooqr_search/frontend/add_to_cart': '1' });
    const productId = api.productIds([SKU.SIMPLE])[SKU.SIMPLE];
    const key = await formKey(page);

    const logged = api.countLogLines('sooqr-error.log');

    await gotoSettled(page, `sooqr/cart/add/?product=${productId}&qty=2&form_key=${key}`);
    // The link answers every failure with the same sentence; the reason is only in the log.
    expect(api.readLogLinesSince('sooqr-error.log', logged), 'the add-to-cart link logged an error').toEqual([]);
    await gotoSettled(page, 'checkout/cart/');

    await expect(page.locator('#shopping-cart-table .product-item-name').first()).toContainText('Joust Duffle Bag');
    await expect(page.locator('#shopping-cart-table input.qty').first()).toHaveValue('2');
  });

  /**
   * Another site that makes a visitor's browser open the link has no form key to send: the link does
   * nothing and the error log says which link was refused.
   */
  test('the add-to-cart link refuses a request without the form key and logs it', async ({ page }) => {
    api.setDefaultFeedConfig({ 'sooqr_search/frontend/enable': '1', 'sooqr_search/frontend/add_to_cart': '1' });
    const productId = api.productIds([SKU.SIMPLE])[SKU.SIMPLE];
    await formKey(page);
    const logged = api.countLogLines('sooqr-error.log');

    await gotoSettled(page, `sooqr/cart/add/?product=${productId}&qty=1`);

    expect(api.readLogLinesSince('sooqr-error.log', logged).join('\n')).toContain('cart link refused without a valid form key');
    await gotoSettled(page, 'checkout/cart/');
    await expect(page.locator('#shopping-cart-table')).toHaveCount(0);
  });

  test('with Require Form Key switched off the link acts without the key', async ({ page }) => {
    api.setDefaultFeedConfig({
      'sooqr_search/frontend/enable': '1',
      'sooqr_search/frontend/add_to_cart': '1',
      'sooqr_search/frontend/require_form_key': '0',
    });
    const productId = api.productIds([SKU.SIMPLE])[SKU.SIMPLE];
    await formKey(page);

    await gotoSettled(page, `sooqr/cart/add/?product=${productId}&qty=1`);
    await gotoSettled(page, 'checkout/cart/');

    await expect(page.locator('#shopping-cart-table .product-item-name').first()).toContainText('Joust Duffle Bag');
  });

  /**
   * Spotler renders its links without a key; the snippet puts it on when one is used. A link and a
   * form as Spotler's results carry them, put on the page and used the way a visitor would.
   */
  test('the snippet puts the form key on a result link and a result form when they are used', async ({ page }) => {
    await page.context().route(/sooqr\.com|spotler/, (route) => route.fulfill({ status: 204, body: '' }));
    api.setDefaultFeedConfig({
      'sooqr_search/frontend/enable': '1',
      'sooqr_search/frontend/add_to_cart': '1',
      'sooqr_search/frontend/add_to_compare': '1',
      'sooqr_general/credentials/account_id': ACCOUNT,
    });
    const productId = api.productIds([SKU.SIMPLE])[SKU.SIMPLE];
    await gotoSettled(page, '');

    await page.evaluate((id) => {
      const link = document.createElement('a');
      link.href = `sooqr/compare/add/?product=${id}`;
      link.textContent = 'Compare';
      link.id = 'e2e-result-compare';
      document.body.prepend(link);
    }, productId);
    await Promise.all([page.waitForURL(/./, { waitUntil: 'domcontentloaded' }), page.click('#e2e-result-compare')]);
    await gotoSettled(page, 'catalog/product_compare/');
    await expect(page.locator('#product-comparison .product-item-name').first()).toContainText('Joust Duffle Bag');

    await gotoSettled(page, '');
    await page.evaluate((id) => {
      const form = document.createElement('form');
      form.className = 'sqrAddToCart';
      form.method = 'get';
      form.action = 'sooqr/cart/add/';
      form.innerHTML = `<input type="hidden" name="product" value="${id}"><input type="hidden" name="qty" value="1">`
        + '<button type="submit" id="e2e-result-cart">Add</button>';
      document.body.prepend(form);
    }, productId);
    await Promise.all([page.waitForURL(/./, { waitUntil: 'domcontentloaded' }), page.click('#e2e-result-cart')]);
    await gotoSettled(page, 'checkout/cart/');
    await expect(page.locator('#shopping-cart-table .product-item-name').first()).toContainText('Joust Duffle Bag');
  });

  test('the wishlist link sends a visitor to the login page', async ({ page }) => {
    api.setDefaultFeedConfig({ 'sooqr_search/frontend/enable': '1', 'sooqr_search/frontend/add_to_wishlist': '1' });
    const productId = api.productIds([SKU.SIMPLE])[SKU.SIMPLE];
    const key = await formKey(page);

    await gotoSettled(page, `sooqr/wishlist/add/?product=${productId}&form_key=${key}`);

    expect(page.url()).toContain('customer/account/login');
  });

  test('the compare link adds the product to the comparison of a guest who has not posted anything yet', async ({ page }) => {
    api.setDefaultFeedConfig({ 'sooqr_search/frontend/enable': '1', 'sooqr_search/frontend/add_to_compare': '1' });
    const productId = api.productIds([SKU.SIMPLE])[SKU.SIMPLE];
    // Pages only: Magento keeps a comparison under a visitor record it creates on a POST, and this
    // visitor has not made one. Without the record the link used to drop the product silently.
    const key = await formKey(page);

    await gotoSettled(page, `sooqr/compare/add/?product=${productId}&form_key=${key}`);
    await gotoSettled(page, 'catalog/product_compare/');

    await expect(page.locator('#product-comparison .product-item-name').first()).toContainText('Joust Duffle Bag');
  });
});

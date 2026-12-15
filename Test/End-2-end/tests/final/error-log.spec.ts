/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import { test, expect } from '@playwright/test';
import SooqrApi from '../../support/services/SooqrApi';

const api = new SooqrApi();

/** Lines a spec provokes on purpose and asserts on; everything else in the module error log fails the run. */
const EXPECTED_ERRORS: RegExp[] = [
  // search.spec.ts opens the add-to-cart link without a form key on purpose, straight from the
  // address bar: no referer. A refusal from a link on a page would carry one and still fail here.
  /FormKey: cart link refused without a valid form key \(product \d+, referer \)/,
];

test.describe('Module error log', () => {
  test('sooqr-error.log gained nothing during the run', () => {
    const baseline = process.env.SOOQR_ERROR_LOG_BASELINE;
    expect(
      baseline,
      'SOOQR_ERROR_LOG_BASELINE is not set: global-setup records it when MAGENTO_CONTAINER is set'
    ).toBeDefined();

    const appended = api
      .readModuleLogSince('error', Number(baseline))
      .split('\n')
      .filter((line) => line.trim() !== '');
    const unexpected = appended.filter((line) => !EXPECTED_ERRORS.some((pattern) => pattern.test(line)));

    expect(
      unexpected,
      `sooqr-error.log gained ${unexpected.length} unexpected line(s) during the run:\n${unexpected.join('\n')}`
    ).toHaveLength(0);
  });
});

/**
 * Magento's own logs may grow during the run (other modules, deprecations in core), so only the
 * lines that point at this module count.
 */
const MAGENTO_LOGS: Array<{ file: 'system.log' | 'exception.log' | 'debug.log'; envVar: string }> = [
  { file: 'system.log', envVar: 'SOOQR_SYSTEM_LOG_BASELINE' },
  { file: 'exception.log', envVar: 'SOOQR_EXCEPTION_LOG_BASELINE' },
  { file: 'debug.log', envVar: 'SOOQR_DEBUG_LOG_BASELINE' },
];

const MODULE_MENTION = /sooqr|magmodules/i;
const DEPRECATION = /Deprecated Functionality|PHP Deprecated/i;
const MODULE_PATH = /Magmodules[\/\\]Sooqr|magmodules\/magento2-sooqr|sooqr/i;

/** Routine DEBUG chatter Magento writes about every module in developer mode (menu builder, DI). */
const ROUTINE_DEBUG = /main\.DEBUG: (Add of item with id|Remove of item with id|cache_invalidate)/;
/** A spec that POSTs with a wrong form key on purpose: Magento's CSRF validator logs every refusal. */
const PROVOKED = /Request validation failed for action "Magmodules\\Sooqr\\Controller\\[^"]+\\Interceptor"/;
/** What a problem looks like in any of the three logs. */
const PROBLEM = /\.(ERROR|CRITICAL|WARNING|ALERT|EMERGENCY): |Exception|Deprecated|Warning:|Notice:|Fatal/i;

function offending(lines: string[]): string[] {
  return lines.filter((line) => {
    if (ROUTINE_DEBUG.test(line) || PROVOKED.test(line)) {
      return false;
    }
    if (DEPRECATION.test(line) && MODULE_PATH.test(line)) {
      return true;
    }
    return MODULE_MENTION.test(line) && PROBLEM.test(line);
  });
}

test.describe('Magento logs', () => {
  for (const { file, envVar } of MAGENTO_LOGS) {
    test(`${file} gained no line that mentions the module during the run`, () => {
      const baseline = process.env[envVar];
      expect(baseline, `${envVar} is not set: global-setup records it when MAGENTO_CONTAINER is set`).toBeDefined();

      const appended = api
        .readMagentoLogSince(file, Number(baseline))
        .split('\n')
        .filter((line) => line.trim() !== '');
      const bad = offending(appended);
      const shown = bad.slice(0, 30);
      const more = bad.length > shown.length ? `\n... and ${bad.length - shown.length} more` : '';

      expect(
        bad,
        `${file} gained ${bad.length} line(s) mentioning the module (of ${appended.length} appended since line ${baseline}):\n${shown.join('\n')}${more}`
      ).toHaveLength(0);
    });
  }
});

/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import SooqrApi from 'Services/SooqrApi';

/**
 * Everything the four baseline specs need to know about this module, and the only file of the
 * baseline layer this module edits.
 *
 * The specs themselves (grids, admin routes, everything on, everything off) are identical in every
 * module on purpose: they are derived from the module's own XML and controllers, so they keep
 * working when someone adds a column, a route or a configuration field. What differs per module is
 * which configuration sections exist, which CLI commands there are, and what "the module has data
 * to show" means. For Sooqr that is a generated feed: an empty feed grid gives the grid baseline
 * nothing to filter.
 */

/**
 * The module's configuration sections, in the order the admin shows them.
 *
 * Spelled out as string literals, never as an imported constant: BaselineFixtureTest reads this
 * file as text and compares the list with etc/adminhtml/system.xml, and a constant reads to it as
 * an empty list - so the test passes while comparing nothing. Same for CLI_COMMANDS below.
 */
export const SECTIONS = ['sooqr_general', 'sooqr_data', 'sooqr_search'];

/** The first segment of every configuration path this module owns. */
export const CONFIG_PREFIXES = ['sooqr_general', 'sooqr_data', 'sooqr_search'];

/** Every console command the module registers. */
export const CLI_COMMANDS = ['sooqr:feed:create'];

/** Arguments a command cannot run without, by command name. */
export const CLI_ARGUMENTS: Record<string, string> = {
  'sooqr:feed:create': '--store-id=1',
};

/** A command as the baseline runs it: the name, plus whatever argument it cannot do without. */
export function cliInvocation(command: string): string {
  const argument = CLI_ARGUMENTS[command];

  return argument === undefined ? command : `${command} ${argument}`;
}

/** The module's own error log in var/log; the routes baseline fails on anything written to it. */
export const ERROR_LOG = 'sooqr-error.log';

/** Admin pages that must render in the browser, not just answer a request. */
export const ADMIN_PAGES = ['/admin/sooqr/feed/index/'];

/**
 * Bring the module to the state the baseline assumes: enabled for every store view and with a
 * feed on disk, so the feed grid has a row to filter and sort. Idempotent; each spec calls it in
 * `beforeAll`.
 */
export async function prepareBaseline(api: SooqrApi): Promise<void> {
  api.setRawConfig({
    'sooqr_general/general/enable': '1',
    'sooqr_data/general/enable': '1',
  });
  api.clearFeeds();
  const result = api.generateFeed(1);
  if (result.exitCode !== 0) {
    throw new Error(`sooqr:feed:create exited ${result.exitCode}\n${result.output}`);
  }
}

/** Undo whatever `prepareBaseline` created that another spec would trip over. */
export async function cleanupBaseline(api: SooqrApi): Promise<void> {
  api.clearFeeds();
}

/**
 * Run the module's real work once and report how it went: generating the feed of store view 1.
 * "Everything on" asserts it succeeds; "everything off" asserts it either succeeds or refuses with
 * the module's own one-line message, never with an exception.
 */
export function runModuleWork(
  api: SooqrApi,
): { label: string; exitCode: number; output: string; mustProduce: boolean }[] {
  return CLI_COMMANDS.map((command) => ({
    label: cliInvocation(command),
    ...api.runCliRaw(cliInvocation(command)),
    // The command reports the store view it wrote, and the sample catalog has products.
    mustProduce: true,
  }));
}

/** The message the command refuses with when the module or the feed is switched off. */
export const DISABLED_MESSAGE = /is not enabled/;

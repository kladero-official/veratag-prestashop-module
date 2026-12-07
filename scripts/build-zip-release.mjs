/**
 * Copyright since 2026 Kladero GmbH
 *
 * NOTICE OF LICENSE
 *
 * Licensed under the Academic Free License version 3.0
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 *
 * @author    Kladero GmbH
 * @copyright Since 2026 Kladero GmbH
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */
import { readFileSync, existsSync, renameSync } from 'node:fs';
import { pathToFileURL } from 'node:url';
import path from 'node:path';
import { entry, filesIn, zipEntries } from './package-module.mjs';
import { addLicenseHeader } from './license-header.mjs';

export function runtimeEntries(root) {
  const names = ['veratag.php', 'autoload.php', 'logo.png', 'composer.json', 'LICENSE', 'TRADEMARKS.md', 'THIRD_PARTY_NOTICES.txt'];
  const dirs = ['src/php', 'assets/admin', 'assets/icons', 'assets/logos', 'assets/poppins', 'assets/flags', 'config', 'controllers', 'views'];
  for (const file of ['assets/admin/veratag-admin-ui.js', 'assets/admin/veratag-admin-ui.css', 'assets/admin/.vite/manifest.json', 'src/php/Bootstrap/GeneratedBuildConfig.php']) {
    if (!existsSync(path.join(root, file))) throw new Error(`Missing runtime input ${file}`);
  }
  const manifest = JSON.parse(readFileSync(path.join(root, 'assets/admin/.vite/manifest.json'), 'utf8'));
  const main = manifest['index.html'];
  if (!main || main.isEntry !== true || main.file !== 'veratag-admin-ui.js' || !Array.isArray(main.css) || !main.css.includes('veratag-admin-ui.css')) throw new Error('Invalid compiled admin manifest');
  for (const file of [main.file, ...main.css]) {
    if (typeof file !== 'string' || !/^[A-Za-z0-9][A-Za-z0-9._-]*$/.test(file) || file.includes('..') || !existsSync(path.join(root, 'assets/admin', file))) throw new Error(`Invalid admin runtime asset: ${file}`);
  }
  return [
    ...names.map(name => entry(path.join(root, name), `veratag/${name}`)),
    ...dirs.flatMap(name => filesIn(path.join(root, name), `veratag/${name}`)),
    // PrestaShop loads exactly this file for an active module before it compiles services and console commands.
    { path: 'veratag/vendor/autoload.php', bytes: Buffer.from(addLicenseHeader(['<?php', '', 'declare(strict_types=1);', '', "require_once dirname(__DIR__) . '/autoload.php';", ''].join('\n'), 'autoload.php'), 'utf8') },
  ].map(item => {
    if (/\.placeholder\.txt$|\.map$|\.tsbuildinfo$/.test(item.path)) throw new Error(`Forbidden runtime input ${item.path}`);
    return item;
  });
}

if (process.argv[1] && pathToFileURL(process.argv[1]).href === import.meta.url) {
  const pkg = JSON.parse(readFileSync('package.json', 'utf8'));
  if (!/^[a-z0-9-]+$/.test(pkg.name) || !/^\d+\.\d+\.\d+$/.test(pkg.version)) throw new Error('Invalid release identity');
  if (!readFileSync('veratag.php', 'utf8').includes(`$this->version = '${pkg.version}';`)) throw new Error('Module version differs from package');
  const output = `dist/${pkg.name}-${pkg.version}.zip`;
  zipEntries(runtimeEntries('.'), output + '.tmp');
  renameSync(output + '.tmp', output);
  console.log(output);
}

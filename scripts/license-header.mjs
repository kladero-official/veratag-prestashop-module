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
// The one definition of the licence header that every source file of the module carries; Node standard library only.
import path from 'node:path';

const NOTICE = [
  'Copyright since 2026 Kladero GmbH',
  '',
  'NOTICE OF LICENSE',
  '',
  'Licensed under the Academic Free License version 3.0',
  '',
  'This source file is subject to the Academic Free License version 3.0',
  'that is bundled with this package in the file LICENSE.',
  'It is also available through the world-wide-web at this URL:',
  'https://opensource.org/licenses/AFL-3.0',
  '',
  '@author    Kladero GmbH',
  '@copyright Since 2026 Kladero GmbH',
  '@license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0',
];
const block = (open, close) => [open, ...NOTICE.map(line => ` * ${line}`.trimEnd()), close];
const cStyle = block('/**', ' */');
const STYLES = new Map([
  // PSR-12 keeps a blank line between the opening tag and the file comment.
  ['.php', { after: '<?php', lines: ['', ...cStyle] }],
  ['.ts', { lines: cStyle }],
  ['.tsx', { lines: cStyle }],
  ['.js', { lines: cStyle }],
  ['.mjs', { lines: cStyle }],
  ['.css', { lines: cStyle }],
  ['.html', { lines: block('<!--', ' -->') }],
  ['.twig', { lines: block('{#*', ' #}') }],
  ['.yml', { lines: NOTICE.map(line => `# ${line}`.trimEnd()) }],
]);

export const takesLicenseHeader = file => STYLES.has(path.extname(file));

function parts(text, file) {
  const style = STYLES.get(path.extname(file));
  if (!style) throw new Error(`No licence header style for ${file}`);
  const eol = text.includes('\r\n') ? '\r\n' : '\n';
  const opening = style.after ? style.after + eol : '';
  if (!text.startsWith(opening)) throw new Error(`Expected ${style.after} at the start of ${file}`);
  return { opening, header: style.lines.join(eol) + eol, rest: text.slice(opening.length) };
}

export function hasLicenseHeader(text, file) {
  const { header, rest } = parts(text, file);
  return rest.startsWith(header);
}

export function addLicenseHeader(text, file) {
  const { opening, header, rest } = parts(text, file);
  if (rest.startsWith(header)) return text;
  // A leading comment with this title that differs from the current header must not be buried under a second one.
  if (/^\s*(?:\/\*\*|<!--|\{#|#)[^]{0,200}NOTICE OF LICENSE/.test(rest)) throw new Error(`Outdated licence header: ${file}`);
  return opening + header + rest;
}

export function removeLicenseHeader(text, file) {
  const { opening, header, rest } = parts(text, file);
  if (!rest.startsWith(header)) throw new Error(`Missing licence header: ${file}`);
  return opening + rest.slice(header.length);
}

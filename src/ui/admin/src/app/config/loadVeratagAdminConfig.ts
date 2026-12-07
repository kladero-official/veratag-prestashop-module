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
export type VeratagAdminPage = 'general' | 'disclosures' | 'synchronization' | 'settings'

export type VeratagAdminConfig = {
  currentPage: VeratagAdminPage
  channelDashboardUrl: string
  settingsPageUrl: string
  iconsBaseUrl: string
  statusIcons: { success: string; failure: string }
  formIcons: { selectChevron: string; server: string; userRound: string }
  currentUserDisplayName: string
  wordmarkUrl: string
  restApiBaseUrl: string
  routeToken: string
  authHeaderName: string
  authToken: string
  cmsDisplayName: string
  artifactKind: string
  assetBaseUrl: string
  userLanguage: string
}

declare global {
  interface Window {
    veratagAdminConfig?: unknown
  }
}

export class AdminDecodeError extends Error {
  constructor(field: string) {
    super(`Invalid or missing admin data: ${field}.`)
    this.name = 'AdminDecodeError'
  }
}

export function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value)
}

export function readRecord(value: unknown, field: string): Record<string, unknown> {
  if (!isRecord(value)) throw new AdminDecodeError(field)
  return value
}

export function readString(value: unknown, field: string): string {
  if (typeof value !== 'string') throw new AdminDecodeError(field)
  return value
}

export function loadVeratagAdminConfig(): VeratagAdminConfig {
  const data = readRecord(window.veratagAdminConfig, 'bootstrap')
  const page = data.currentPage
  if (
    page !== 'general' &&
    page !== 'disclosures' &&
    page !== 'synchronization' &&
    page !== 'settings'
  ) {
    throw new AdminDecodeError('currentPage')
  }
  const status = readRecord(data.statusIcons, 'statusIcons')
  const form = readRecord(data.formIcons, 'formIcons')
  const base = readString(data.restApiBaseUrl, 'restApiBaseUrl')
  const url = new URL(base, window.location.origin)
  if (!base.endsWith('/') || url.origin !== window.location.origin || url.search || url.hash) {
    throw new AdminDecodeError('restApiBaseUrl')
  }
  const header = readString(data.authHeaderName, 'authHeaderName')
  const token = readString(data.authToken, 'authToken')
  if (!/^[!#$%&'*+.^_`|~0-9A-Za-z-]+$/.test(header) || token.trim() === '') {
    throw new AdminDecodeError('authentication')
  }
  return {
    currentPage: page,
    channelDashboardUrl: readString(data.channelDashboardUrl, 'channelDashboardUrl'),
    settingsPageUrl: readString(data.settingsPageUrl, 'settingsPageUrl'),
    iconsBaseUrl: readString(data.iconsBaseUrl, 'iconsBaseUrl'),
    statusIcons: {
      success: readString(status.success, 'statusIcons.success'),
      failure: readString(status.failure, 'statusIcons.failure'),
    },
    formIcons: {
      selectChevron: readString(form.selectChevron, 'formIcons.selectChevron'),
      server: readString(form.server, 'formIcons.server'),
      userRound: readString(form.userRound, 'formIcons.userRound'),
    },
    currentUserDisplayName: readString(data.currentUserDisplayName, 'currentUserDisplayName'),
    wordmarkUrl: readString(data.wordmarkUrl, 'wordmarkUrl'),
    restApiBaseUrl: base,
    routeToken: readString(data.routeToken, 'routeToken'),
    authHeaderName: header,
    authToken: token,
    cmsDisplayName: readString(data.cmsDisplayName, 'cmsDisplayName'),
    artifactKind: readString(data.artifactKind, 'artifactKind'),
    assetBaseUrl: readString(data.assetBaseUrl, 'assetBaseUrl'),
    userLanguage: readString(data.userLanguage, 'userLanguage'),
  }
}

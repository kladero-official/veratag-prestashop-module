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
import {
  AdminDecodeError,
  loadVeratagAdminConfig,
  readRecord,
  readString,
} from '../config/loadVeratagAdminConfig'

/** Mirrors the backend's ChannelVisitorDisclosureLanguageModeKey unique_name values exactly. */
export type ChannelVisitorDisclosureLanguageMode = 'visitor_preferred' | 'server_preferred'

/** Mirrors the backend's LanguageKey enum's bcp47 values exactly. */
export type SupportedDisclosureLanguage =
  | 'bg'
  | 'hr'
  | 'cs'
  | 'da'
  | 'nl'
  | 'en'
  | 'et'
  | 'fi'
  | 'fr'
  | 'de'
  | 'el'
  | 'hu'
  | 'ga'
  | 'it'
  | 'lv'
  | 'lt'
  | 'mt'
  | 'pl'
  | 'pt'
  | 'ro'
  | 'sk'
  | 'sl'
  | 'es'
  | 'sv'

export const SUPPORTED_DISCLOSURE_LANGUAGES: readonly SupportedDisclosureLanguage[] = [
  'bg',
  'hr',
  'cs',
  'da',
  'nl',
  'en',
  'et',
  'fi',
  'fr',
  'de',
  'el',
  'hu',
  'ga',
  'it',
  'lv',
  'lt',
  'mt',
  'pl',
  'pt',
  'ro',
  'sk',
  'sl',
  'es',
  'sv',
]

/**
 * The backend-ground-truth visitor disclosure language settings for this
 * channel, synced via /pull-synchronization. `hasBeenSynced` is false only before
 * the very first successful sync has ever populated these — the admin UI
 * must not show the editable section until this is true, since there is no
 * meaningful local default to show or edit before then.
 */
export type ChannelVisitorDisclosureLanguageSettings = {
  preferredMode: ChannelVisitorDisclosureLanguageMode | ''
  fallbackLanguageBcp47: SupportedDisclosureLanguage | ''
  hasBeenSynced: boolean
}

type SettingsResponse = {
  apiKey: string
  channelDashboardUrl: string
  channelDisplayName: string
  channelVisitorDisclosureLanguageSettings: ChannelVisitorDisclosureLanguageSettings
  compatibility: CompatibilityStatus
  hasConnectedSuccessfullyAtLeastOnce: boolean
  /** Setup checklist from hosts that need one-time setup; absent on hosts that do not. */
  hostSetup?: HostSetupStatus
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus
  veratagDashboardBaseUrl: string
}

/** Whether this plugin's own release is still accepted by the backend — see CompatibilityCheckApiService. */
export type CompatibilityStatus = {
  status: 'ok' | 'update_required' | 'disabled'
  message: string | null
}


type VerificationFileState = { exists: boolean; token: string; url: string }

export type HostSetupCheck = {
  id: string
  label: string
  state: 'ok' | 'warning' | 'action_required'
  detail: string
}

/** Host-provided setup checklist. The host words every string; the UI only renders them. */
export type HostSetupStatus = {
  title: string
  checks: HostSetupCheck[]
  actionLabel: string
  actionRequired: boolean
}

type PullSynchronizationAttemptStatus = {
  httpResponseCode: number
  httpStatusText: string
  message: string
  ok: boolean
  receivedDisclosureEntryCount: number | null
  statusSource: 'local-plugin' | 'remote-backend-response' | 'remote-http-protocol'
  updated_at: string
}

const EMPTY_PULL_SYNCHRONIZATION_STATUS: PullSynchronizationAttemptStatus = {
  httpResponseCode: 0,
  httpStatusText: '',
  message: '',
  ok: false,
  receivedDisclosureEntryCount: null,
  statusSource: 'local-plugin',
  updated_at: '',
}

type PullSynchronizationStatusResponse = {
  entryCount: number | null
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus
  nextPullSynchronizationAt: string | null
  storedContentCount: number
  storedContentSynchronizedAt: string | null
}

type PullSynchronizationRunResponse = PullSynchronizationStatusResponse & {
  batchId: number | null
  message: string
  ok: boolean
}

type SettingsUpdatePayload = {
  apiKey?: string
}

type RawRenderScriptStatus = {
  fileName: string
  requiredVersion: string
  cachedVersion: string | null
  lastFetchOk: boolean
  lastFetchErrorMessage: string | null
  lastFetchAt: string | null
}

type RenderScriptSyncStatusResponse = {
  ok: boolean
  message: string
  statuses: RawRenderScriptStatus[]
}

type RawIssue = {
  id: number | null
  reason: string
  impact: string
  message: string
  detectedAt: string | null
}

type RawEmbeddedPushApiStatus = {
  configured: boolean
  enabled: boolean
  hasSecret: boolean
  secretStub: string | null
  lastPushAttemptAt: string | null
  lastPushAttemptStatus: string | null
  lastPushAttemptStatusMessage: string | null
  lastSuccessfulPushAt: string | null
  lastSuccessfulPushMessage: string | null
}

type RawConfigurationEntry = {
  name: string
  issues: RawIssue[]
  placementRefs: string[]
  slots: Record<string, Record<string, { templateRef: string } | { custom: string }>>
}

type RawPlacementEntry = {
  name: string
  issues: RawIssue[]
  schema: { schemaName: string; schemaVersion: string }
  renderScript: { fileName: string; scriptReleaseVersion: string }
  rawParams: unknown
  slotBindings: Record<string, string>
}

type RawTextTemplateEntry = {
  name: string
  issues: RawIssue[]
  texts: Record<string, string>
}

type RawContentItem = {
  contentId: string
  contentType: string
  contentHtmlTag: string
  contentDisplay: unknown
  disclosureType: string | null
  configurationRef: string | null
  shouldBeDisclosed: boolean | null
  issues: RawIssue[]
}

type RawPage = { pageUrl: string; content: RawContentItem[] }

export type ContentOverviewIssue = RawIssue

export type ContentOverviewItem = {
  id: string
  pageUrl: string
  contentType: string
  contentHtmlTag: string
  contentDisplay: unknown
  disclosureType: string | null
  configurationRef: string | null
  configurationName: string | null
  isDisclosed: boolean | null
  issues: ContentOverviewIssue[]
}

export type ContentOverviewPage = {
  content: ContentOverviewItem[]
  totalPages: number
  totalElements: number
  pageNumber: number
  pageSize: number
  first: boolean
  last: boolean
  numberOfElements: number
  empty: boolean
}

export type ContentOverviewPageUrlOption = { pageUrl: string; contentCount: number }

export type ContentOverviewSortField =
  | 'ADDED_ORDER'
  | 'CONTENT_TYPE'
  | 'DISCLOSURE_TYPE'
  | 'PAGE_URL'
export type ContentOverviewSortDirection = 'asc' | 'desc'

export type ContentOverviewQuery = {
  searchText: string
  contentTypes: readonly string[]
  disclosureTypes: readonly string[]
  pageUrls: readonly string[]
  isDisclosed: boolean | null
  issueImpacts: readonly string[]
  sortBy: ContentOverviewSortField | null
  sortDir: ContentOverviewSortDirection
  pageNumber: number
  pageSize: number
}

/** Mirrors the backend's CmsPluginChannelPathsDto — every value is a path relative to veratagDashboardBaseUrl. */
type RawChannelPaths = {
  channelDashboardPath: string
  channelDisclosureConfigurationsPath: string
  channelDisclosureTextTemplatesPath: string
  channelDisclosurePlacementsPath: string
  channelContentManagementPath: string
  channelSettingsPath: string
}

type RawDisclosuresResponse = {
  channelDetails: {
    displayName: string | null
    paths: RawChannelPaths
    pushApiStatus: RawEmbeddedPushApiStatus | null
  }
  configurations: Record<string, RawConfigurationEntry>
  placements: Record<string, RawPlacementEntry>
  textTemplates: Record<string, RawTextTemplateEntry>
  pages: RawPage[]
}

type PushApiStatus = {
  configured: boolean
  enabled: boolean
  endpointUrl: string | null
  hasCredential: boolean
  secretStub: string | null
  lastPushAttemptAt: string | null
  lastPushAttemptStatus: 'SUCCESS' | 'FAILURE' | null
  lastPushAttemptStatusMessage: string | null
  lastSuccessfulPushAt: string | null
  lastSuccessfulPushMessage: string | null
  /** Fixed public push receiving URL. */
  receivingUrl: string
}

type PushReceivedLogEntry = {
  id: number
  receivedAt: string
  instruction: string
  ref: string | null
  appliedSuccessfully: boolean
  errorMessage: string | null
}

export type PushReceivedLogPage = {
  content: PushReceivedLogEntry[]
  totalPages: number
  totalElements: number
  pageNumber: number
  pageSize: number
  first: boolean
  last: boolean
  numberOfElements: number
  empty: boolean
}

const EMPTY_PUSH_API_STATUS: PushApiStatus = {
  configured: false,
  enabled: false,
  endpointUrl: null,
  hasCredential: false,
  secretStub: null,
  lastPushAttemptAt: null,
  lastPushAttemptStatus: null,
  lastPushAttemptStatusMessage: null,
  lastSuccessfulPushAt: null,
  lastSuccessfulPushMessage: null,
  receivingUrl: '',
}

function dispatchSettingsUpdatedEvent(settings: SettingsResponse): void {
  window.dispatchEvent(
    new CustomEvent<SettingsResponse>('veratag:settings-updated', { detail: settings }),
  )
}

function readNumber(value: unknown, field: string): number {
  if (typeof value !== 'number' || !Number.isSafeInteger(value)) throw new AdminDecodeError(field)
  return value
}
function readBoolean(value: unknown, field: string): boolean {
  if (typeof value !== 'boolean') throw new AdminDecodeError(field)
  return value
}
function readEnum<T extends string | null>(value: unknown, field: string, values: readonly T[]): T {
  for (const candidate of values) if (value === candidate) return candidate
  throw new AdminDecodeError(field)
}
function readArray<T>(
  value: unknown,
  field: string,
  decode: (value: unknown, field: string) => T,
): T[] {
  if (!Array.isArray(value)) throw new AdminDecodeError(field)
  return value.map((entry: unknown, index: number) => decode(entry, field + '.' + index))
}
function readMap<T>(
  value: unknown,
  field: string,
  decode: (value: unknown, field: string) => T,
): Record<string, T> {
  return Object.fromEntries(
    Object.entries(readRecord(value, field)).map(([key, entry]) => [
      key,
      decode(entry, field + '.' + key),
    ]),
  )
}
function readJson(value: unknown, field: string): unknown {
  if (
    value === null ||
    typeof value === 'boolean' ||
    typeof value === 'string' ||
    (typeof value === 'number' && Number.isFinite(value))
  )
    return value
  if (Array.isArray(value)) return readArray(value, field, readJson)
  return readMap(value, field, readJson)
}
function readSlot(value: unknown, field: string): { templateRef: string } | { custom: string } {
  const object = readRecord(value, field)
  if ('templateRef' in object && !('custom' in object))
    return { templateRef: readString(object.templateRef, field) }
  if ('custom' in object && !('templateRef' in object))
    return { custom: readString(object.custom, field) }
  throw new AdminDecodeError(field)
}
export function decodeSettingsResponse(
  value: unknown,
  field = 'SettingsResponse',
): SettingsResponse {
  const object = readRecord(value, field)
  return {
    apiKey: readString(object.apiKey, field + '.apiKey'),
    channelDashboardUrl: readString(object.channelDashboardUrl, field + '.channelDashboardUrl'),
    channelDisplayName: readString(object.channelDisplayName, field + '.channelDisplayName'),
    channelVisitorDisclosureLanguageSettings: decodeChannelVisitorDisclosureLanguageSettings(
      object.channelVisitorDisclosureLanguageSettings,
      field + '.channelVisitorDisclosureLanguageSettings',
    ),
    compatibility: decodeCompatibilityStatus(object.compatibility, field + '.compatibility'),
    hasConnectedSuccessfullyAtLeastOnce: readBoolean(
      object.hasConnectedSuccessfullyAtLeastOnce,
      field + '.hasConnectedSuccessfullyAtLeastOnce',
    ),
    ...(object.hostSetup === undefined
      ? {}
      : { hostSetup: decodeHostSetupStatus(object.hostSetup, field + '.hostSetup') }),
    lastPullSynchronizationStatus: decodePullSynchronizationAttemptStatus(
      object.lastPullSynchronizationStatus,
      field + '.lastPullSynchronizationStatus',
    ),
    veratagDashboardBaseUrl: readString(
      object.veratagDashboardBaseUrl,
      field + '.veratagDashboardBaseUrl',
    ),
  }
}
function decodeChannelVisitorDisclosureLanguageSettings(
  value: unknown,
  field = 'ChannelVisitorDisclosureLanguageSettings',
): ChannelVisitorDisclosureLanguageSettings {
  const object = readRecord(value, field)
  return {
    preferredMode:
      object.preferredMode === ''
        ? ''
        : decodeChannelVisitorDisclosureLanguageMode(
            object.preferredMode,
            field + '.preferredMode',
          ),
    fallbackLanguageBcp47:
      object.fallbackLanguageBcp47 === ''
        ? ''
        : decodeSupportedDisclosureLanguage(
            object.fallbackLanguageBcp47,
            field + '.fallbackLanguageBcp47',
          ),
    hasBeenSynced: readBoolean(object.hasBeenSynced, field + '.hasBeenSynced'),
  }
}
function decodeHostSetupStatus(value: unknown, field = 'HostSetupStatus'): HostSetupStatus {
  const object = readRecord(value, field)
  return {
    title: readString(object.title, field + '.title'),
    checks: readArray(object.checks, field + '.checks', (entry, field) =>
      decodeHostSetupCheck(entry, field),
    ),
    actionLabel: readString(object.actionLabel, field + '.actionLabel'),
    actionRequired: readBoolean(object.actionRequired, field + '.actionRequired'),
  }
}
function decodeVerificationFileState(
  value: unknown,
  field = 'VerificationFileState',
): VerificationFileState {
  const object = readRecord(value, field)
  return {
    exists: readBoolean(object.exists, field + '.exists'),
    token: readString(object.token, field + '.token'),
    url: readString(object.url, field + '.url'),
  }
}
function decodePullSynchronizationRunResponse(
  value: unknown,
  field = 'PullSynchronizationRunResponse',
): PullSynchronizationRunResponse {
  return {
    ...decodePullSynchronizationStatusResponse(value, field),
    ...((object: Record<string, unknown>) => ({
      batchId: object.batchId === null ? null : readNumber(object.batchId, field + '.batchId'),
      message: readString(object.message, field + '.message'),
      ok: readBoolean(object.ok, field + '.ok'),
    }))(readRecord(value, field)),
  }
}
function decodePullSynchronizationStatusResponse(
  value: unknown,
  field = 'PullSynchronizationStatusResponse',
): PullSynchronizationStatusResponse {
  const object = readRecord(value, field)
  return {
    entryCount:
      object.entryCount === null ? null : readNumber(object.entryCount, field + '.entryCount'),
    lastPullSynchronizationStatus: decodePullSynchronizationAttemptStatus(
      object.lastPullSynchronizationStatus,
      field + '.lastPullSynchronizationStatus',
    ),
    nextPullSynchronizationAt:
      object.nextPullSynchronizationAt === null
        ? null
        : readString(object.nextPullSynchronizationAt, field + '.nextPullSynchronizationAt'),
    storedContentCount: readNumber(object.storedContentCount, field + '.storedContentCount'),
    storedContentSynchronizedAt:
      object.storedContentSynchronizedAt === null
        ? null
        : readString(object.storedContentSynchronizedAt, field + '.storedContentSynchronizedAt'),
  }
}
function decodeRawDisclosuresResponse(
  value: unknown,
  field = 'RawDisclosuresResponse',
): RawDisclosuresResponse {
  const object = readRecord(value, field)
  return {
    channelDetails: ((object: Record<string, unknown>) => ({
      displayName:
        object.displayName === null
          ? null
          : readString(object.displayName, field + '.channelDetails' + '.displayName'),
      paths: decodeRawChannelPaths(object.paths, field + '.channelDetails' + '.paths'),
      pushApiStatus:
        object.pushApiStatus === null
          ? null
          : decodeRawEmbeddedPushApiStatus(
              object.pushApiStatus,
              field + '.channelDetails' + '.pushApiStatus',
            ),
    }))(readRecord(object.channelDetails, field + '.channelDetails')),
    configurations: readMap(object.configurations, field + '.configurations', (entry, field) =>
      decodeRawConfigurationEntry(entry, field),
    ),
    placements: readMap(object.placements, field + '.placements', (entry, field) =>
      decodeRawPlacementEntry(entry, field),
    ),
    textTemplates: readMap(object.textTemplates, field + '.textTemplates', (entry, field) =>
      decodeRawTextTemplateEntry(entry, field),
    ),
    pages: readArray(object.pages, field + '.pages', (entry, field) => decodeRawPage(entry, field)),
  }
}
function decodeContentOverviewPage(
  value: unknown,
  field = 'ContentOverviewPage',
): ContentOverviewPage {
  const object = readRecord(value, field)
  return {
    content: readArray(object.content, field + '.content', (entry, field) =>
      decodeContentOverviewItem(entry, field),
    ),
    totalPages: readNumber(object.totalPages, field + '.totalPages'),
    totalElements: readNumber(object.totalElements, field + '.totalElements'),
    pageNumber: readNumber(object.pageNumber, field + '.pageNumber'),
    pageSize: readNumber(object.pageSize, field + '.pageSize'),
    first: readBoolean(object.first, field + '.first'),
    last: readBoolean(object.last, field + '.last'),
    numberOfElements: readNumber(object.numberOfElements, field + '.numberOfElements'),
    empty: readBoolean(object.empty, field + '.empty'),
  }
}
function decodeContentOverviewPageUrlOption(
  value: unknown,
  field = 'ContentOverviewPageUrlOption',
): ContentOverviewPageUrlOption {
  const object = readRecord(value, field)
  return {
    pageUrl: readString(object.pageUrl, field + '.pageUrl'),
    contentCount: readNumber(object.contentCount, field + '.contentCount'),
  }
}
function decodeRenderScriptSyncStatusResponse(
  value: unknown,
  field = 'RenderScriptSyncStatusResponse',
): RenderScriptSyncStatusResponse {
  const object = readRecord(value, field)
  return {
    ok: readBoolean(object.ok, field + '.ok'),
    message: readString(object.message, field + '.message'),
    statuses: readArray(object.statuses, field + '.statuses', (entry, field) =>
      decodeRawRenderScriptStatus(entry, field),
    ),
  }
}
function decodePushApiStatus(value: unknown, field = 'PushApiStatus'): PushApiStatus {
  const object = readRecord(value, field)
  return {
    configured: readBoolean(object.configured, field + '.configured'),
    enabled: readBoolean(object.enabled, field + '.enabled'),
    endpointUrl:
      object.endpointUrl === null ? null : readString(object.endpointUrl, field + '.endpointUrl'),
    hasCredential: readBoolean(object.hasCredential, field + '.hasCredential'),
    secretStub:
      object.secretStub === null ? null : readString(object.secretStub, field + '.secretStub'),
    lastPushAttemptAt:
      object.lastPushAttemptAt === null
        ? null
        : readString(object.lastPushAttemptAt, field + '.lastPushAttemptAt'),
    lastPushAttemptStatus: readEnum(
      object.lastPushAttemptStatus,
      field + '.lastPushAttemptStatus',
      ['SUCCESS', 'FAILURE', null],
    ),
    lastPushAttemptStatusMessage:
      object.lastPushAttemptStatusMessage === null
        ? null
        : readString(object.lastPushAttemptStatusMessage, field + '.lastPushAttemptStatusMessage'),
    lastSuccessfulPushAt:
      object.lastSuccessfulPushAt === null
        ? null
        : readString(object.lastSuccessfulPushAt, field + '.lastSuccessfulPushAt'),
    lastSuccessfulPushMessage:
      object.lastSuccessfulPushMessage === null
        ? null
        : readString(object.lastSuccessfulPushMessage, field + '.lastSuccessfulPushMessage'),
    receivingUrl: readString(object.receivingUrl, field + '.receivingUrl'),
  }
}
function decodeUnregisterFromChannelResult(
  value: unknown,
  field = 'UnregisterFromChannelResult',
): UnregisterFromChannelResult {
  const object = readRecord(value, field)
  return {
    ok: readBoolean(object.ok, field + '.ok'),
    backendRemovalWarning:
      object.backendRemovalWarning === null
        ? null
        : readString(object.backendRemovalWarning, field + '.backendRemovalWarning'),
  }
}
function decodePushReceivedLogPage(
  value: unknown,
  field = 'PushReceivedLogPage',
): PushReceivedLogPage {
  const object = readRecord(value, field)
  return {
    content: readArray(object.content, field + '.content', (entry, field) =>
      decodePushReceivedLogEntry(entry, field),
    ),
    totalPages: readNumber(object.totalPages, field + '.totalPages'),
    totalElements: readNumber(object.totalElements, field + '.totalElements'),
    pageNumber: readNumber(object.pageNumber, field + '.pageNumber'),
    pageSize: readNumber(object.pageSize, field + '.pageSize'),
    first: readBoolean(object.first, field + '.first'),
    last: readBoolean(object.last, field + '.last'),
    numberOfElements: readNumber(object.numberOfElements, field + '.numberOfElements'),
    empty: readBoolean(object.empty, field + '.empty'),
  }
}
function decodeCompatibilityStatus(
  value: unknown,
  field = 'CompatibilityStatus',
): CompatibilityStatus {
  const object = readRecord(value, field)
  return {
    status: readEnum(object.status, field + '.status', ['ok', 'update_required', 'disabled']),
    message: object.message === null ? null : readString(object.message, field + '.message'),
  }
}
function decodePullSynchronizationAttemptStatus(
  value: unknown,
  field = 'PullSynchronizationAttemptStatus',
): PullSynchronizationAttemptStatus {
  const object = readRecord(value, field)
  return {
    httpResponseCode: readNumber(object.httpResponseCode, field + '.httpResponseCode'),
    httpStatusText: readString(object.httpStatusText, field + '.httpStatusText'),
    message: readString(object.message, field + '.message'),
    ok: readBoolean(object.ok, field + '.ok'),
    receivedDisclosureEntryCount:
      object.receivedDisclosureEntryCount === null
        ? null
        : readNumber(object.receivedDisclosureEntryCount, field + '.receivedDisclosureEntryCount'),
    statusSource: readEnum(object.statusSource, field + '.statusSource', [
      'local-plugin',
      'remote-backend-response',
      'remote-http-protocol',
    ]),
    updated_at: readString(object.updated_at, field + '.updated_at'),
  }
}
function decodeChannelVisitorDisclosureLanguageMode(
  value: unknown,
  field = 'ChannelVisitorDisclosureLanguageMode',
): ChannelVisitorDisclosureLanguageMode {
  return readEnum(value, field, ['visitor_preferred', 'server_preferred'])
}
function decodeSupportedDisclosureLanguage(
  value: unknown,
  field = 'SupportedDisclosureLanguage',
): SupportedDisclosureLanguage {
  return readEnum(value, field, [
    'bg',
    'hr',
    'cs',
    'da',
    'nl',
    'en',
    'et',
    'fi',
    'fr',
    'de',
    'el',
    'hu',
    'ga',
    'it',
    'lv',
    'lt',
    'mt',
    'pl',
    'pt',
    'ro',
    'sk',
    'sl',
    'es',
    'sv',
  ])
}
function decodeHostSetupCheck(value: unknown, field = 'HostSetupCheck'): HostSetupCheck {
  const object = readRecord(value, field)
  return {
    id: readString(object.id, field + '.id'),
    label: readString(object.label, field + '.label'),
    state: readEnum(object.state, field + '.state', ['ok', 'warning', 'action_required']),
    detail: readString(object.detail, field + '.detail'),
  }
}
function decodeRawChannelPaths(value: unknown, field = 'RawChannelPaths'): RawChannelPaths {
  const object = readRecord(value, field)
  return {
    channelDashboardPath: readString(object.channelDashboardPath, field + '.channelDashboardPath'),
    channelDisclosureConfigurationsPath: readString(
      object.channelDisclosureConfigurationsPath,
      field + '.channelDisclosureConfigurationsPath',
    ),
    channelDisclosureTextTemplatesPath: readString(
      object.channelDisclosureTextTemplatesPath,
      field + '.channelDisclosureTextTemplatesPath',
    ),
    channelDisclosurePlacementsPath: readString(
      object.channelDisclosurePlacementsPath,
      field + '.channelDisclosurePlacementsPath',
    ),
    channelContentManagementPath: readString(
      object.channelContentManagementPath,
      field + '.channelContentManagementPath',
    ),
    channelSettingsPath: readString(object.channelSettingsPath, field + '.channelSettingsPath'),
  }
}
function decodeRawEmbeddedPushApiStatus(
  value: unknown,
  field = 'RawEmbeddedPushApiStatus',
): RawEmbeddedPushApiStatus {
  const object = readRecord(value, field)
  return {
    configured: readBoolean(object.configured, field + '.configured'),
    enabled: readBoolean(object.enabled, field + '.enabled'),
    hasSecret: readBoolean(object.hasSecret, field + '.hasSecret'),
    secretStub:
      object.secretStub === null ? null : readString(object.secretStub, field + '.secretStub'),
    lastPushAttemptAt:
      object.lastPushAttemptAt === null
        ? null
        : readString(object.lastPushAttemptAt, field + '.lastPushAttemptAt'),
    lastPushAttemptStatus:
      object.lastPushAttemptStatus === null
        ? null
        : readString(object.lastPushAttemptStatus, field + '.lastPushAttemptStatus'),
    lastPushAttemptStatusMessage:
      object.lastPushAttemptStatusMessage === null
        ? null
        : readString(object.lastPushAttemptStatusMessage, field + '.lastPushAttemptStatusMessage'),
    lastSuccessfulPushAt:
      object.lastSuccessfulPushAt === null
        ? null
        : readString(object.lastSuccessfulPushAt, field + '.lastSuccessfulPushAt'),
    lastSuccessfulPushMessage:
      object.lastSuccessfulPushMessage === null
        ? null
        : readString(object.lastSuccessfulPushMessage, field + '.lastSuccessfulPushMessage'),
  }
}
function decodeRawConfigurationEntry(
  value: unknown,
  field = 'RawConfigurationEntry',
): RawConfigurationEntry {
  const object = readRecord(value, field)
  return {
    name: readString(object.name, field + '.name'),
    issues: readArray(object.issues, field + '.issues', (entry, field) =>
      decodeRawIssue(entry, field),
    ),
    placementRefs: readArray(object.placementRefs, field + '.placementRefs', (entry, field) =>
      readString(entry, field),
    ),
    slots: readMap(object.slots, field + '.slots', (entry, field) =>
      readMap(entry, field, (entry, field) => readSlot(entry, field)),
    ),
  }
}
function decodeRawPlacementEntry(value: unknown, field = 'RawPlacementEntry'): RawPlacementEntry {
  const object = readRecord(value, field)
  return {
    name: readString(object.name, field + '.name'),
    issues: readArray(object.issues, field + '.issues', (entry, field) =>
      decodeRawIssue(entry, field),
    ),
    schema: ((object: Record<string, unknown>) => ({
      schemaName: readString(object.schemaName, field + '.schema' + '.schemaName'),
      schemaVersion: readString(object.schemaVersion, field + '.schema' + '.schemaVersion'),
    }))(readRecord(object.schema, field + '.schema')),
    renderScript: ((object: Record<string, unknown>) => ({
      fileName: readString(object.fileName, field + '.renderScript' + '.fileName'),
      scriptReleaseVersion: readString(
        object.scriptReleaseVersion,
        field + '.renderScript' + '.scriptReleaseVersion',
      ),
    }))(readRecord(object.renderScript, field + '.renderScript')),
    rawParams: readJson(object.rawParams, field + '.rawParams'),
    slotBindings: readMap(object.slotBindings, field + '.slotBindings', (entry, field) =>
      readString(entry, field),
    ),
  }
}
function decodeRawTextTemplateEntry(
  value: unknown,
  field = 'RawTextTemplateEntry',
): RawTextTemplateEntry {
  const object = readRecord(value, field)
  return {
    name: readString(object.name, field + '.name'),
    issues: readArray(object.issues, field + '.issues', (entry, field) =>
      decodeRawIssue(entry, field),
    ),
    texts: readMap(object.texts, field + '.texts', (entry, field) => readString(entry, field)),
  }
}
function decodeRawPage(value: unknown, field = 'RawPage'): RawPage {
  const object = readRecord(value, field)
  return {
    pageUrl: readString(object.pageUrl, field + '.pageUrl'),
    content: readArray(object.content, field + '.content', (entry, field) =>
      decodeRawContentItem(entry, field),
    ),
  }
}
function decodeContentOverviewItem(
  value: unknown,
  field = 'ContentOverviewItem',
): ContentOverviewItem {
  const object = readRecord(value, field)
  return {
    id: readString(object.id, field + '.id'),
    pageUrl: readString(object.pageUrl, field + '.pageUrl'),
    contentType: readString(object.contentType, field + '.contentType'),
    contentHtmlTag: readString(object.contentHtmlTag, field + '.contentHtmlTag'),
    contentDisplay: readJson(object.contentDisplay, field + '.contentDisplay'),
    disclosureType:
      object.disclosureType === null
        ? null
        : readString(object.disclosureType, field + '.disclosureType'),
    configurationRef:
      object.configurationRef === null
        ? null
        : readString(object.configurationRef, field + '.configurationRef'),
    configurationName:
      object.configurationName === null
        ? null
        : readString(object.configurationName, field + '.configurationName'),
    isDisclosed:
      object.isDisclosed === null ? null : readBoolean(object.isDisclosed, field + '.isDisclosed'),
    issues: readArray(object.issues, field + '.issues', (entry, field) =>
      decodeContentOverviewIssue(entry, field),
    ),
  }
}
function decodeRawRenderScriptStatus(
  value: unknown,
  field = 'RawRenderScriptStatus',
): RawRenderScriptStatus {
  const object = readRecord(value, field)
  return {
    fileName: readString(object.fileName, field + '.fileName'),
    requiredVersion: readString(object.requiredVersion, field + '.requiredVersion'),
    cachedVersion:
      object.cachedVersion === null
        ? null
        : readString(object.cachedVersion, field + '.cachedVersion'),
    lastFetchOk: readBoolean(object.lastFetchOk, field + '.lastFetchOk'),
    lastFetchErrorMessage:
      object.lastFetchErrorMessage === null
        ? null
        : readString(object.lastFetchErrorMessage, field + '.lastFetchErrorMessage'),
    lastFetchAt:
      object.lastFetchAt === null ? null : readString(object.lastFetchAt, field + '.lastFetchAt'),
  }
}
function decodePushReceivedLogEntry(
  value: unknown,
  field = 'PushReceivedLogEntry',
): PushReceivedLogEntry {
  const object = readRecord(value, field)
  return {
    id: readNumber(object.id, field + '.id'),
    receivedAt: readString(object.receivedAt, field + '.receivedAt'),
    instruction: readString(object.instruction, field + '.instruction'),
    ref: object.ref === null ? null : readString(object.ref, field + '.ref'),
    appliedSuccessfully: readBoolean(object.appliedSuccessfully, field + '.appliedSuccessfully'),
    errorMessage:
      object.errorMessage === null
        ? null
        : readString(object.errorMessage, field + '.errorMessage'),
  }
}
function decodeRawIssue(value: unknown, field = 'RawIssue'): RawIssue {
  const object = readRecord(value, field)
  return {
    id: object.id === null ? null : readNumber(object.id, field + '.id'),
    reason: readString(object.reason, field + '.reason'),
    impact: readString(object.impact, field + '.impact'),
    message: readString(object.message, field + '.message'),
    detectedAt:
      object.detectedAt === null ? null : readString(object.detectedAt, field + '.detectedAt'),
  }
}
function decodeRawContentItem(value: unknown, field = 'RawContentItem'): RawContentItem {
  const object = readRecord(value, field)
  return {
    contentId: readString(object.contentId, field + '.contentId'),
    contentType: readString(object.contentType, field + '.contentType'),
    contentHtmlTag: readString(object.contentHtmlTag, field + '.contentHtmlTag'),
    contentDisplay: readJson(object.contentDisplay, field + '.contentDisplay'),
    disclosureType:
      object.disclosureType === null
        ? null
        : readString(object.disclosureType, field + '.disclosureType'),
    configurationRef:
      object.configurationRef === null
        ? null
        : readString(object.configurationRef, field + '.configurationRef'),
    shouldBeDisclosed:
      object.shouldBeDisclosed === null
        ? null
        : readBoolean(object.shouldBeDisclosed, field + '.shouldBeDisclosed'),
    issues: readArray(object.issues, field + '.issues', (entry, field) =>
      decodeRawIssue(entry, field),
    ),
  }
}
function decodeContentOverviewIssue(
  value: unknown,
  field = 'ContentOverviewIssue',
): ContentOverviewIssue {
  return decodeRawIssue(value, field)
}

async function requestAdminUiBridge<TResponse>(
  path: string,
  decode: (value: unknown) => TResponse,
  init: RequestInit,
): Promise<TResponse> {
  const config = loadVeratagAdminConfig()
  const url = new URL(config.restApiBaseUrl + path, window.location.origin)
  url.searchParams.set('_token', config.routeToken)
  const response = await fetch(url, {
    ...init,
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', [config.authHeaderName]: config.authToken },
  })
  const responseData: unknown = await response.json()
  if (!response.ok) {
    const error = readRecord(responseData, 'error response')
    throw new Error(readString(error.message, 'error.message'))
  }
  return decode(responseData)
}

export async function loadAdminSettings(): Promise<SettingsResponse> {
  const response = await requestAdminUiBridge('settings', decodeSettingsResponse, { method: 'GET' })
  dispatchSettingsUpdatedEvent(response)
  return response
}

export async function updateAdminSettings(
  payload: SettingsUpdatePayload,
): Promise<SettingsResponse> {
  const response = await requestAdminUiBridge('settings', decodeSettingsResponse, {
    body: JSON.stringify(payload),
    method: 'POST',
  })
  dispatchSettingsUpdatedEvent(response)
  return response
}

export async function updateVisitorDisclosureLanguageSettings(
  preferredMode: ChannelVisitorDisclosureLanguageMode,
  fallbackLanguageBcp47: SupportedDisclosureLanguage,
): Promise<ChannelVisitorDisclosureLanguageSettings> {
  return requestAdminUiBridge(
    'visitor-disclosure-language-settings',
    decodeChannelVisitorDisclosureLanguageSettings,
    {
      body: JSON.stringify({ preferredMode, fallbackLanguageBcp47 }),
      method: 'PUT',
    },
  )
}

/** Runs the host's one-click setup action and returns the refreshed checklist. */
export async function runHostSetup(): Promise<HostSetupStatus> {
  return requestAdminUiBridge('host-setup', decodeHostSetupStatus, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}

export async function loadVerificationFile(): Promise<{ verificationFile: VerificationFileState }> {
  return requestAdminUiBridge(
    'verification-file',
    (value) => ({
      verificationFile: decodeVerificationFileState(
        readRecord(value, 'verification response').verificationFile,
      ),
    }),
    { method: 'GET' },
  )
}
export async function configureVerificationFile(
  verificationFileToken: string,
): Promise<{ verificationFile: VerificationFileState }> {
  return requestAdminUiBridge(
    'verification-file',
    (value) => ({
      verificationFile: decodeVerificationFileState(
        readRecord(value, 'verification response').verificationFile,
      ),
    }),
    {
      body: JSON.stringify({ verificationFileToken }),
      method: 'POST',
    },
  )
}
export async function removeVerificationFile(): Promise<{
  verificationFile: VerificationFileState
}> {
  return requestAdminUiBridge(
    'verification-file',
    (value) => ({
      verificationFile: decodeVerificationFileState(
        readRecord(value, 'verification response').verificationFile,
      ),
    }),
    { method: 'DELETE' },
  )
}

export async function runPullSynchronization(): Promise<PullSynchronizationRunResponse> {
  return requestAdminUiBridge('pull-synchronization/run', decodePullSynchronizationRunResponse, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}
export async function loadPullSynchronizationStatus(): Promise<PullSynchronizationStatusResponse> {
  return requestAdminUiBridge(
    'pull-synchronization/status',
    decodePullSynchronizationStatusResponse,
    { method: 'GET' },
  )
}
export async function loadRawDisclosures(): Promise<RawDisclosuresResponse> {
  return requestAdminUiBridge('raw-disclosures', decodeRawDisclosuresResponse, { method: 'GET' })
}

function buildContentOverviewQueryString(query: ContentOverviewQuery): string {
  const params = new URLSearchParams()
  if (query.searchText.trim() !== '') params.set('searchText', query.searchText.trim())
  for (const contentType of query.contentTypes) params.append('contentType[]', contentType)
  for (const disclosureType of query.disclosureTypes)
    params.append('disclosureType[]', disclosureType)
  for (const pageUrl of query.pageUrls) params.append('pageUrl[]', pageUrl)
  if (query.isDisclosed !== null) params.set('isDisclosed', String(query.isDisclosed))
  for (const issueImpact of query.issueImpacts) params.append('issueImpact[]', issueImpact)
  if (query.sortBy !== null) {
    params.set('sortBy', query.sortBy)
    params.set('sortDir', query.sortDir)
  }
  params.set('pageNumber', String(query.pageNumber))
  params.set('pageSize', String(query.pageSize))
  return params.toString()
}

export async function loadContentOverviewPage(
  query: ContentOverviewQuery,
): Promise<ContentOverviewPage> {
  return requestAdminUiBridge(
    `content-overview?${buildContentOverviewQueryString(query)}`,
    decodeContentOverviewPage,
    {
      method: 'GET',
    },
  )
}

export async function loadContentOverviewPageUrls(): Promise<{
  pageUrls: ContentOverviewPageUrlOption[]
}> {
  return requestAdminUiBridge(
    'content-overview/page-urls',
    (value) => ({
      pageUrls: readArray(
        readRecord(value, 'page URLs').pageUrls,
        'pageUrls',
        decodeContentOverviewPageUrlOption,
      ),
    }),
    { method: 'GET' },
  )
}

export async function loadRenderScriptSyncStatus(): Promise<RenderScriptSyncStatusResponse> {
  return requestAdminUiBridge('render-script-sync/status', decodeRenderScriptSyncStatusResponse, {
    method: 'GET',
  })
}
export async function runRenderScriptSync(): Promise<RenderScriptSyncStatusResponse> {
  return requestAdminUiBridge('render-script-sync/pull', decodeRenderScriptSyncStatusResponse, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}

export async function loadPushApiStatus(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', decodePushApiStatus, { method: 'GET' })
}
export async function configurePushApi(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', decodePushApiStatus, {
    body: JSON.stringify({}),
    method: 'PUT',
  })
}
export async function setPushApiEnabled(enabled: boolean): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api/enabled', decodePushApiStatus, {
    body: JSON.stringify({ enabled }),
    method: 'PATCH',
  })
}
export async function removePushApi(): Promise<PushApiStatus> {
  return requestAdminUiBridge('push-api', decodePushApiStatus, { method: 'DELETE' })
}

export type UnregisterFromChannelResult = {
  ok: boolean
  backendRemovalWarning: string | null
}

/**
 * Tells the backend to remove this channel's push API configuration, then
 * resets this plugin's own local state back to exactly how it was on a
 * fresh install — same local reset an authenticated CHANNEL_DELETE push
 * from the backend would trigger. After this resolves, every other
 * settings/status value this admin UI holds is stale and the page should
 * reload or re-fetch everything from scratch.
 */
export async function unregisterFromChannel(): Promise<UnregisterFromChannelResult> {
  return requestAdminUiBridge('unregister-from-channel', decodeUnregisterFromChannelResult, {
    body: JSON.stringify({}),
    method: 'POST',
  })
}
export async function loadPushReceivedLogPage(
  pageNumber: number,
  pageSize: number,
): Promise<PushReceivedLogPage> {
  return requestAdminUiBridge(
    `push-api/recent?pageNumber=${encodeURIComponent(String(pageNumber))}&pageSize=${encodeURIComponent(String(pageSize))}`,
    decodePushReceivedLogPage,
    { method: 'GET' },
  )
}
export async function loadPushReceivedLog(limit = 50): Promise<PushReceivedLogEntry[]> {
  const page = await loadPushReceivedLogPage(1, limit)
  return page.content
}

export { EMPTY_PUSH_API_STATUS, EMPTY_PULL_SYNCHRONIZATION_STATUS }
export type {
  PullSynchronizationStatusResponse,
  PushApiStatus,
  PushReceivedLogEntry,
  RawChannelPaths,
  RawConfigurationEntry,
  RawContentItem,
  RawDisclosuresResponse,
  RawEmbeddedPushApiStatus,
  RawIssue,
  RawPage,
  RawPlacementEntry,
  RawRenderScriptStatus,
  RawTextTemplateEntry,
  RenderScriptSyncStatusResponse,
  SettingsResponse,
  PullSynchronizationRunResponse,
  PullSynchronizationAttemptStatus,
  VerificationFileState,
}

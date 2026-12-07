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
import { uiMessage } from '../../../../../config/uiText'
import { type PullSynchronizationAttemptStatus } from '../../../../../api/adminUiBridge'
import { loadVeratagAdminConfig } from '../../../../../config/loadVeratagAdminConfig'
import './pull-synchronization-status-section.css'

type PullSynchronizationStatusSectionProps = {
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus
}

export function PullSynchronizationStatusSection({
  lastPullSynchronizationStatus,
}: PullSynchronizationStatusSectionProps) {
  const config = loadVeratagAdminConfig()
  const tone = lastPullSynchronizationStatus.ok ? 'success' : 'failure'
  const latestSyncDate = formatSyncDate(lastPullSynchronizationStatus.updated_at)
  const syncMessage = resolveSyncMessage(lastPullSynchronizationStatus)

  return (
    <div className="veratag-pull-synchronization-status-section">
      <section
        className={`veratag-pull-synchronization-status-panel veratag-pull-synchronization-status-panel--${tone}`}
      >
        <div
          className={`veratag-pull-synchronization-status-panel__icon-shell veratag-pull-synchronization-status-panel__icon-shell--${tone}`}
        >
          <img
            alt={uiMessage('pullSynchronizationStatusSectionText26')}
            aria-hidden="true"
            className="veratag-pull-synchronization-status-panel__icon"
            src={tone === 'failure' ? config.statusIcons.failure : config.statusIcons.success}
          />
        </div>

        <div className="veratag-pull-synchronization-status-panel__content">
          <div className="veratag-pull-synchronization-status-panel__topline">
            <span className="veratag-pull-synchronization-status-panel__label">
              {uiMessage('pullSynchronizationStatusSectionText35')}
            </span>
            <span className="veratag-pull-synchronization-status-panel__time">
              {latestSyncDate}
            </span>
          </div>

          <div className="veratag-pull-synchronization-status-panel__message">{syncMessage}</div>
        </div>
      </section>
    </div>
  )
}

function formatSyncDate(value: string): string {
  if (value.trim() === '') {
    return uiMessage('pullSynchronizationStatusSectionText52')
  }

  const parsedDate = new Date(value)

  if (Number.isNaN(parsedDate.getTime())) {
    return value
  }

  return new Intl.DateTimeFormat(undefined, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  }).format(parsedDate)
}

function resolveSyncMessage(
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus,
): string {
  if (lastPullSynchronizationStatus.ok) {
    return lastPullSynchronizationStatus.message.trim() !== ''
      ? lastPullSynchronizationStatus.message
      : uiMessage('pullSynchronizationStatusSectionText74')
  }

  if (
    lastPullSynchronizationStatus.statusSource === 'remote-http-protocol' &&
    lastPullSynchronizationStatus.httpResponseCode > 0
  ) {
    return `HTTP Error ${lastPullSynchronizationStatus.httpResponseCode}: ${
      lastPullSynchronizationStatus.httpStatusText.trim() !== ''
        ? lastPullSynchronizationStatus.httpStatusText
        : uiMessage('pullSynchronizationStatusSectionText84')
    }`
  }

  if (lastPullSynchronizationStatus.message.trim() !== '') {
    return lastPullSynchronizationStatus.message
  }

  return uiMessage('pullSynchronizationStatusSectionText92')
}

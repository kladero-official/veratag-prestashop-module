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
import type { PushApiStatus } from '../../../../../api/adminUiBridge'
import { loadVeratagAdminConfig } from '../../../../../config/loadVeratagAdminConfig'
import './push-synchronization-status-section.css'

type PushSynchronizationStatusSectionProps = { status: PushApiStatus }

function formatDateTime(value: string | null): string {
  if (value === null || value.trim() === '') return 'Never'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat(undefined, {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  }).format(date)
}

function resolvePushMessage(status: PushApiStatus): string {
  if (!status.configured) {
    return uiMessage('pushSynchronizationStatusSectionText20')
  }

  if (!status.enabled) {
    return uiMessage('pushSynchronizationStatusSectionText24')
  }

  if (status.lastPushAttemptStatus === 'FAILURE') {
    return (
      status.lastPushAttemptStatusMessage ?? 'The most recent push synchronization attempt failed.'
    )
  }

  if (status.lastPushAttemptStatus === 'SUCCESS') {
    return uiMessage('pushSynchronizationStatusSectionText34')
  }

  return uiMessage('pushSynchronizationStatusSectionText37')
}

export function PushSynchronizationStatusSection({
  status,
}: PushSynchronizationStatusSectionProps) {
  const config = loadVeratagAdminConfig()
  const tone =
    status.configured && status.enabled && status.lastPushAttemptStatus !== 'FAILURE'
      ? 'success'
      : 'failure'
  const latestPushDate = formatDateTime(status.lastPushAttemptAt)
  const pushMessage = resolvePushMessage(status)

  return (
    <div className="veratag-push-synchronization-status-section">
      <section
        className={`veratag-push-synchronization-status-panel veratag-push-synchronization-status-panel--${tone}`}
      >
        <div
          className={`veratag-push-synchronization-status-panel__icon-shell veratag-push-synchronization-status-panel__icon-shell--${tone}`}
        >
          <img
            alt={uiMessage('pushSynchronizationStatusSectionText60')}
            aria-hidden="true"
            className="veratag-push-synchronization-status-panel__icon"
            src={tone === 'failure' ? config.statusIcons.failure : config.statusIcons.success}
          />
        </div>

        <div className="veratag-push-synchronization-status-panel__content">
          <div className="veratag-push-synchronization-status-panel__topline">
            <span className="veratag-push-synchronization-status-panel__label">
              {uiMessage('pushSynchronizationStatusSectionText69')}
            </span>
            <span className="veratag-push-synchronization-status-panel__time">
              {latestPushDate}
            </span>
          </div>

          <div className="veratag-push-synchronization-status-panel__message">{pushMessage}</div>
        </div>
      </section>
    </div>
  )
}

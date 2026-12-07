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
import { useState } from 'react'
import {
  loadPullSynchronizationStatus,
  runPullSynchronization,
  type PullSynchronizationStatusResponse,
  type PullSynchronizationAttemptStatus,
} from '../../../../../api/adminUiBridge'
import { loadVeratagAdminConfig } from '../../../../../config/loadVeratagAdminConfig'
import { Alert } from '../../../../shared/alert/Alert'
import { Button } from '../../../../shared/form/button/Button'
import { useNotifications } from '../../../../shared/notifications/notification-provider/notificationContext'
import '../../../../shared/status-badge/status-badge.css'
import './latest-pull-synchronization-section.css'

type LatestPullSynchronizationSectionProps = {
  hasStoredApiKey: boolean
  lastPullSynchronizationStatus: PullSynchronizationAttemptStatus
  nextPullSynchronizationAt: string | null
  onPullSynchronizationStatusUpdated: (
    pullSynchronizationStatusResponse: PullSynchronizationStatusResponse,
  ) => void
}

export function LatestPullSynchronizationSection({
  hasStoredApiKey,
  lastPullSynchronizationStatus,
  nextPullSynchronizationAt,
  onPullSynchronizationStatusUpdated,
}: LatestPullSynchronizationSectionProps) {
  const [isRunningFetch, setIsRunningFetch] = useState(false)
  const config = loadVeratagAdminConfig()
  const { showError, showSuccess } = useNotifications()

  function formatFetchDateTime(value: string | null): string {
    if (typeof value !== 'string' || value.trim() === '') {
      return uiMessage('latestPullSynchronizationSectionText36')
    }

    const parsedDate = new Date(value)

    if (Number.isNaN(parsedDate.getTime())) {
      return value
    }

    return new Intl.DateTimeFormat(undefined, {
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
      month: 'short',
      year: 'numeric',
    }).format(parsedDate)
  }

  async function handleFetchNow() {
    setIsRunningFetch(true)

    try {
      const response = await runPullSynchronization()
      onPullSynchronizationStatusUpdated({
        entryCount: response.entryCount,
        lastPullSynchronizationStatus: response.lastPullSynchronizationStatus,
        nextPullSynchronizationAt: response.nextPullSynchronizationAt,
        storedContentCount: response.storedContentCount,
        storedContentSynchronizedAt: response.storedContentSynchronizedAt,
      })
      showSuccess(response.message)
    } catch (error) {
      try {
        const refreshedStatus = await loadPullSynchronizationStatus()
        onPullSynchronizationStatusUpdated(refreshedStatus)
      } catch {
        // Keep the original sync error as the user-facing failure.
      }

      const message =
        error instanceof Error ? error.message : uiMessage('latestPullSynchronizationSectionText75')
      showError(message)
    } finally {
      setIsRunningFetch(false)
    }
  }

  const latestFetchValue =
    typeof lastPullSynchronizationStatus.updated_at === 'string' &&
    lastPullSynchronizationStatus.updated_at !== ''
      ? formatFetchDateTime(lastPullSynchronizationStatus.updated_at)
      : uiMessage('latestPullSynchronizationSectionText86')
  const fetchStatusValue =
    lastPullSynchronizationStatus.message.trim() !== ''
      ? lastPullSynchronizationStatus.message
      : lastPullSynchronizationStatus.ok === false &&
          lastPullSynchronizationStatus.statusSource === 'remote-http-protocol' &&
          lastPullSynchronizationStatus.httpResponseCode > 0
        ? `HTTP Error ${lastPullSynchronizationStatus.httpResponseCode}: ${
            lastPullSynchronizationStatus.httpStatusText.trim() !== ''
              ? lastPullSynchronizationStatus.httpStatusText
              : uiMessage('latestPullSynchronizationSectionText96')
          }`
        : lastPullSynchronizationStatus.ok === true
          ? 'Healthy'
          : uiMessage('latestPullSynchronizationSectionText100')
  const entriesValue =
    lastPullSynchronizationStatus.receivedDisclosureEntryCount === null
      ? 'N/A'
      : String(lastPullSynchronizationStatus.receivedDisclosureEntryCount)
  const nextFetchValue =
    nextPullSynchronizationAt === null
      ? uiMessage('latestPullSynchronizationSectionText107')
      : formatFetchDateTime(nextPullSynchronizationAt)
  const headerBadgeTone =
    !hasStoredApiKey || lastPullSynchronizationStatus.ok === false ? 'error' : 'success'
  const headerBadgeText = !hasStoredApiKey
    ? uiMessage('latestPullSynchronizationSectionText112')
    : lastPullSynchronizationStatus.ok === false
      ? 'Error'
      : 'Healthy'

  return (
    <section className="veratag-panel veratag-latest-pull-synchronization-section">
      <div className="veratag-panel__header">
        <h2 className="veratag-panel__title">
          {uiMessage('latestPullSynchronizationSectionText120')}
        </h2>
        <span className={`veratag-status-badge veratag-status-badge--${headerBadgeTone}`}>
          {headerBadgeText}
        </span>
      </div>

      <div className="veratag-panel__body">
        <p className="veratag-panel__text">
          {uiMessage('latestPullSynchronizationSectionText127')}
        </p>
        {!hasStoredApiKey ? (
          <Alert label={uiMessage('latestPullSynchronizationSectionText133')} tone="error">
            {uiMessage('latestPullSynchronizationSectionText133Part')}{' '}
            <a
              className="veratag-latest-pull-synchronization-section__settings-link"
              href={config.settingsPageUrl}
            >
              {uiMessage('latestPullSynchronizationSectionText140')}
            </a>{' '}
            {uiMessage('latestPullSynchronizationSectionText142')}
          </Alert>
        ) : null}

        {hasStoredApiKey ? (
          <>
            <p className="veratag-panel__text">
              {uiMessage('latestPullSynchronizationSectionText149')}
            </p>

            <div className="veratag-latest-pull-synchronization-section__summary">
              <table className="veratag-latest-pull-synchronization-section__table">
                <thead>
                  <tr>
                    <th scope="col">{uiMessage('latestPullSynchronizationSectionText157')}</th>
                    <th scope="col">{uiMessage('latestPullSynchronizationSectionText158')}</th>
                    <th scope="col">{uiMessage('latestPullSynchronizationSectionText159')}</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td>
                      <span className="veratag-latest-pull-synchronization-section__meta-value">
                        {latestFetchValue}
                      </span>
                    </td>
                    <td>
                      <span className="veratag-latest-pull-synchronization-section__meta-value">
                        {fetchStatusValue}
                      </span>
                    </td>
                    <td>
                      <span className="veratag-latest-pull-synchronization-section__meta-value">
                        {entriesValue}
                      </span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <p className="veratag-panel__text">
              {uiMessage('latestPullSynchronizationSectionText184')}{' '}
              <strong>{nextFetchValue}</strong>
              {uiMessage('latestPullSynchronizationSectionText186')}
            </p>

            <div className="veratag-settings-actions veratag-settings-actions--end">
              <Button
                buttonText={
                  isRunningFetch
                    ? 'Synchronizing...'
                    : uiMessage('latestPullSynchronizationSectionText192')
                }
                disabled={isRunningFetch}
                onClick={handleFetchNow}
              />
            </div>
          </>
        ) : null}
      </div>
    </section>
  )
}

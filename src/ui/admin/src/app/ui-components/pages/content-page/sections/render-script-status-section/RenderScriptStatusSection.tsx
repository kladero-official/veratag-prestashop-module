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
  loadRenderScriptSyncStatus,
  runRenderScriptSync,
  type RenderScriptSyncStatusResponse,
} from '../../../../../api/adminUiBridge'
import { Button } from '../../../../shared/form/button/Button'
import { useNotifications } from '../../../../shared/notifications/notification-provider/notificationContext'
import '../../../../shared/status-badge/status-badge.css'
import './render-script-status-section.css'

type RenderScriptStatusSectionProps = {
  status: RenderScriptSyncStatusResponse
  onStatusUpdated: (status: RenderScriptSyncStatusResponse) => void
}

function formatDateTime(value: string | null): string {
  if (value === null || value.trim() === '') return uiMessage('renderScriptStatusSectionText18')
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return value
  return new Intl.DateTimeFormat(undefined, {
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    month: 'short',
    year: 'numeric',
  }).format(date)
}

export function RenderScriptStatusSection({
  status,
  onStatusUpdated,
}: RenderScriptStatusSectionProps) {
  const [isRunningCheck, setIsRunningCheck] = useState(false)
  const { showError, showSuccess } = useNotifications()
  const isHealthy = status.statuses.every(
    (entry) => entry.cachedVersion === entry.requiredVersion && entry.lastFetchOk,
  )
  const badgeText =
    status.statuses.length === 0
      ? uiMessage('renderScriptStatusSectionText40')
      : isHealthy
        ? 'Healthy'
        : uiMessage('renderScriptStatusSectionText40Part')

  async function handleCheckNow() {
    setIsRunningCheck(true)
    try {
      const response = await runRenderScriptSync()
      onStatusUpdated(response)
      if (response.ok) showSuccess(response.message)
      else showError(response.message)
    } catch (error) {
      try {
        onStatusUpdated(await loadRenderScriptSyncStatus())
      } catch {
        // Preserve the original error below.
      }
      showError(
        error instanceof Error ? error.message : uiMessage('renderScriptStatusSectionText55'),
      )
    } finally {
      setIsRunningCheck(false)
    }
  }

  return (
    <section className="veratag-panel veratag-render-script-status-section">
      <header className="veratag-render-script-status-section__header">
        <div className="veratag-render-script-status-section__title-row">
          <h2 className="veratag-render-script-status-section__title">
            {uiMessage('renderScriptStatusSectionText65')}
          </h2>
          <span
            className={`veratag-status-badge veratag-status-badge--${isHealthy ? 'success' : 'error'}`}
          >
            {badgeText}
          </span>
        </div>
        <p className="veratag-render-script-status-section__description">
          {uiMessage('renderScriptStatusSectionText72')}
        </p>

        <p className="veratag-render-script-status-section__description">
          {uiMessage('renderScriptStatusSectionText79')}
        </p>
      </header>

      <div className="veratag-render-script-status-section__summary">
        <table className="veratag-render-script-status-section__table">
          <thead>
            <tr>
              <th scope="col">{uiMessage('renderScriptStatusSectionText89')}</th>
              <th scope="col">{uiMessage('renderScriptStatusSectionText90')}</th>
              <th scope="col">{uiMessage('renderScriptStatusSectionText91')}</th>
              <th scope="col">{uiMessage('renderScriptStatusSectionText92')}</th>
              <th scope="col">{uiMessage('renderScriptStatusSectionText93')}</th>
            </tr>
          </thead>
          <tbody>
            {status.statuses.length === 0 ? (
              <tr>
                <td colSpan={5}>{uiMessage('renderScriptStatusSectionText99')}</td>
              </tr>
            ) : (
              status.statuses.map((entry) => {
                const current = entry.cachedVersion === entry.requiredVersion && entry.lastFetchOk
                return (
                  <tr key={entry.fileName}>
                    <td>
                      <span className="veratag-render-script-status-section__meta-value">
                        {entry.fileName}
                      </span>
                    </td>
                    <td>{entry.requiredVersion}</td>
                    <td>{entry.cachedVersion ?? 'Missing'}</td>
                    <td>{formatDateTime(entry.lastFetchAt)}</td>
                    <td>
                      <span
                        className={`veratag-status-badge veratag-status-badge--${current ? 'success' : 'error'}`}
                      >
                        {current ? 'Ready' : (entry.lastFetchErrorMessage ?? 'Needs fetch')}
                      </span>
                    </td>
                  </tr>
                )
              })
            )}
          </tbody>
        </table>
      </div>
      <p className="veratag-render-script-status-section__description">
        {uiMessage('renderScriptStatusSectionText128')}
      </p>
      <div className="veratag-settings-actions veratag-settings-actions--end">
        <Button
          buttonText={
            isRunningCheck ? 'Checking...' : uiMessage('renderScriptStatusSectionText136')
          }
          disabled={isRunningCheck}
          onClick={handleCheckNow}
        />
      </div>
    </section>
  )
}

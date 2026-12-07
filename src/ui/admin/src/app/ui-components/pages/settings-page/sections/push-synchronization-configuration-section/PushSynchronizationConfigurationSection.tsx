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
  configurePushApi,
  removePushApi,
  setPushApiEnabled,
  type PushApiStatus,
} from '../../../../../api/adminUiBridge'
import { Button } from '../../../../shared/form/button/Button'
import { ToggleSwitch } from '../../../../shared/controls/toggle-switch/ToggleSwitch'
import { maskSecret } from '../../../../shared/secret-mask/maskSecret'
import { useNotifications } from '../../../../shared/notifications/notification-provider/notificationContext'
import '../../../../shared/status-badge/status-badge.css'
import './push-synchronization-configuration-section.css'

type PushSynchronizationConfigurationSectionProps = {
  status: PushApiStatus
  hasApiKey: boolean
  hasConnectedSuccessfullyAtLeastOnce: boolean
  onStatusUpdated: (status: PushApiStatus) => void
}

export function PushSynchronizationConfigurationSection({
  status,
  hasApiKey,
  hasConnectedSuccessfullyAtLeastOnce,
  onStatusUpdated,
}: PushSynchronizationConfigurationSectionProps) {
  const [isWorking, setIsWorking] = useState(false)
  const { showError, showSuccess } = useNotifications()

  if (!hasConnectedSuccessfullyAtLeastOnce) {
    return null
  }

  async function runAction(action: () => Promise<PushApiStatus>, successMessage: string) {
    setIsWorking(true)

    try {
      const nextStatus = await action()

      onStatusUpdated(nextStatus)
      showSuccess(successMessage)
    } catch (error) {
      showError(
        error instanceof Error
          ? error.message
          : uiMessage('pushSynchronizationConfigurationSectionText44'),
      )
    } finally {
      setIsWorking(false)
    }
  }

  return (
    <section className="veratag-panel veratag-push-synchronization-configuration-section">
      <div className="veratag-panel__header">
        <h2 className="veratag-panel__title">
          {uiMessage('pushSynchronizationConfigurationSectionText53')}
        </h2>

        {status.configured ? (
          <label
            className="veratag-push-synchronization-configuration-section__toggle-label"
            htmlFor="veratag-push-api-enabled-toggle"
          >
            <ToggleSwitch
              checked={status.enabled}
              disabled={isWorking}
              inputId="veratag-push-api-enabled-toggle"
              onCheckedChange={(nextEnabled) =>
                void runAction(
                  () => setPushApiEnabled(nextEnabled),
                  nextEnabled
                    ? uiMessage('pushSynchronizationConfigurationSectionText67')
                    : uiMessage('pushSynchronizationConfigurationSectionText67Part'),
                )
              }
            />

            <span>{status.enabled ? 'Enabled' : 'Disabled'}</span>
          </label>
        ) : (
          <span className="veratag-status-badge veratag-status-badge--warning">
            {uiMessage('pushSynchronizationConfigurationSectionText75')}
          </span>
        )}
      </div>

      <div className="veratag-panel__body">
        <p className="veratag-panel__text">
          {uiMessage('pushSynchronizationConfigurationSectionText80')}
        </p>

        <p className="veratag-panel__text">
          {uiMessage('pushSynchronizationConfigurationSectionText88')}
        </p>

        <code className="veratag-push-synchronization-configuration-section__mono-code">
          {status.receivingUrl}
        </code>
        {status.configured ? (
          <>
            <p className="veratag-panel__text">
              {uiMessage('pushSynchronizationConfigurationSectionText99')}{' '}
            </p>
            <code className="veratag-push-synchronization-configuration-section__mono-code">
              {status.hasCredential
                ? status.secretStub
                  ? maskSecret(status.secretStub)
                  : 'Configured'
                : uiMessage('pushSynchronizationConfigurationSectionText108')}
            </code>

            <p className="veratag-panel__text">
              {uiMessage('pushSynchronizationConfigurationSectionText111')}
            </p>
          </>
        ) : null}
        <div className="veratag-settings-actions veratag-settings-actions--end">
          {status.configured ? (
            <Button
              buttonText="Remove push synchronization"
              color="red"
              disabled={isWorking}
              onClick={() =>
                void runAction(
                  removePushApi,
                  uiMessage('pushSynchronizationConfigurationSectionText125'),
                )
              }
            />
          ) : (
            <Button
              buttonText={
                isWorking
                  ? 'Configuring...'
                  : uiMessage('pushSynchronizationConfigurationSectionText130')
              }
              disabled={isWorking || !hasApiKey}
              onClick={() =>
                void runAction(
                  configurePushApi,
                  uiMessage('pushSynchronizationConfigurationSectionText133'),
                )
              }
            />
          )}
        </div>
      </div>
    </section>
  )
}

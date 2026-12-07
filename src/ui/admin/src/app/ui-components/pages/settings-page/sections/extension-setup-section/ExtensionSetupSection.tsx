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
  runHostSetup,
  type HostSetupCheck,
  type HostSetupStatus,
} from '../../../../../api/adminUiBridge'
import { Button } from '../../../../shared/form/button/Button'
import { useNotifications } from '../../../../shared/notifications/notification-provider/notificationContext'
import '../../../../shared/status-badge/status-badge.css'
import './extension-setup-section.css'

type ExtensionSetupSectionProps = {
  status: HostSetupStatus
  onStatusUpdated: (status: HostSetupStatus) => void
}

const BADGE_CLASS_BY_STATE: Record<HostSetupCheck['state'], string> = {
  ok: 'veratag-status-badge--success',
  warning: 'veratag-status-badge--warning',
  action_required: 'veratag-status-badge--error',
}

const BADGE_TEXT_BY_STATE: Record<HostSetupCheck['state'], string> = {
  ok: 'Done',
  warning: 'Check',
  action_required: uiMessage('extensionSetupSectionText26'),
}

/**
 * Setup checklist supplied by the host system. The host decides which checks exist and words every
 * label and explanation; this section only renders them and offers the host's one-click setup action.
 * Hosts that need no setup omit the status, and the section is not rendered.
 */
export function ExtensionSetupSection({ status, onStatusUpdated }: ExtensionSetupSectionProps) {
  const [isRunning, setIsRunning] = useState(false)
  const { showError, showSuccess } = useNotifications()

  async function handleRunSetup() {
    setIsRunning(true)

    try {
      onStatusUpdated(await runHostSetup())
      showSuccess(uiMessage('extensionSetupSectionText43'))
    } catch (error) {
      showError(error instanceof Error ? error.message : uiMessage('extensionSetupSectionText45'))
    } finally {
      setIsRunning(false)
    }
  }

  return (
    <section className="veratag-panel">
      <div className="veratag-panel__header">
        <h2 className="veratag-panel__title">{status.title}</h2>
        <span
          className={`veratag-status-badge ${
            status.actionRequired ? 'veratag-status-badge--error' : 'veratag-status-badge--success'
          }`}
        >
          {status.actionRequired ? uiMessage('extensionSetupSectionText60') : 'Ready'}
        </span>
      </div>

      <div className="veratag-panel__body">
        <ul className="veratag-extension-setup-section__checks">
          {status.checks.map((check) => (
            <li className="veratag-extension-setup-section__check" key={check.id}>
              <div className="veratag-extension-setup-section__check-header">
                <span className="veratag-extension-setup-section__check-label">{check.label}</span>
                <span className={`veratag-status-badge ${BADGE_CLASS_BY_STATE[check.state]}`}>
                  {BADGE_TEXT_BY_STATE[check.state]}
                </span>
              </div>
              <p className="veratag-panel__text">{check.detail}</p>
            </li>
          ))}
        </ul>

        {status.actionRequired ? (
          <div className="veratag-settings-actions veratag-settings-actions--end">
            <Button
              buttonText={isRunning ? 'Working...' : status.actionLabel}
              disabled={isRunning}
              onClick={handleRunSetup}
              variant="solid"
            />
          </div>
        ) : null}
      </div>
    </section>
  )
}

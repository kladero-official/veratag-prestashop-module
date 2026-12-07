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
import { dialogService } from '../../../../shared/overlays/dialog/dialogService'
import { unregisterFromChannel } from '../../../../../api/adminUiBridge'
import { Alert } from '../../../../shared/alert/Alert'
import { Button } from '../../../../shared/form/button/Button'
import { useNotifications } from '../../../../shared/notifications/notification-provider/notificationContext'

/** Long enough for the success toast to actually be visible before the
 * reload below replaces the page — the earlier bug here was reloading
 * immediately, which raced the toast off-screen before it ever rendered. */
const RELOAD_DELAY_AFTER_SUCCESS_TOAST_MS = 1500

type UnregisterWarning = {
  message: string
}

export function RemoveConnectionSection() {
  const [isUnregistering, setIsUnregistering] = useState(false)
  const [warning, setWarning] = useState<UnregisterWarning | null>(null)
  const { showError, showSuccess } = useNotifications()

  async function handleUnregister() {
    const confirmed = await dialogService.openDialog({
      title: uiMessage('removePluginConnectionSectionText24'),
      content: uiMessage('removePluginConnectionSectionText26'),
      confirmLabel: uiMessage('removePluginConnectionSectionText27'),
      cancelLabel: uiMessage('removePluginConnectionSectionText28'),
      tone: 'danger',
    })
    if (!confirmed) {
      return
    }

    setIsUnregistering(true)
    setWarning(null)

    try {
      const result = await unregisterFromChannel()
      // Local state is always reset by this point regardless of
      // backendRemovalWarning (see unregisterFromChannel's own contract), so
      // this page is stale either way and reloading is still correct. A
      // full success is a quick toast + short-delayed reload; a backend
      // warning is shown as a persistent alert with its own "Continue"
      // button instead, since that outcome is worth the user deliberately
      // acknowledging before the page disappears.
      if (result.backendRemovalWarning === null) {
        showSuccess(uiMessage('removePluginConnectionSectionText49'))
        window.setTimeout(() => window.location.reload(), RELOAD_DELAY_AFTER_SUCCESS_TOAST_MS)
      } else {
        setWarning({
          message:
            uiMessage('removePluginConnectionSectionText55') +
            `${result.backendRemovalWarning} You may need to remove the channel connection manually in the vera[tag] dashboard.`,
        })
      }
    } catch (error) {
      showError(
        error instanceof Error ? error.message : uiMessage('removePluginConnectionSectionText63'),
      )
      setIsUnregistering(false)
    }
  }

  return (
    <section className="veratag-panel veratag-panel--red">
      <div className="veratag-panel__header">
        <h2 className="veratag-panel__title">{uiMessage('removePluginConnectionSectionText72')}</h2>
      </div>
      <div className="veratag-panel__body">
        <p className="veratag-panel__text">{uiMessage('removePluginConnectionSectionText75')}</p>

        <p className="veratag-panel__text veratag-panel__text--note">
          <strong>{uiMessage('removePluginConnectionSectionText84')}</strong>
          {uiMessage('removePluginConnectionSectionText84Part')}
        </p>

        {warning ? (
          <Alert label={uiMessage('removePluginConnectionSectionText91')} tone="warning">
            {warning.message}
          </Alert>
        ) : null}
        <div className="veratag-settings-actions veratag-settings-actions--end">
          {warning ? (
            <Button
              buttonText="Continue"
              color="red"
              onClick={() => window.location.reload()}
              variant="outlined"
            />
          ) : (
            <Button
              buttonText={
                isUnregistering ? 'Removing...' : uiMessage('removePluginConnectionSectionText105')
              }
              color="red"
              disabled={isUnregistering}
              onClick={() => void handleUnregister()}
              variant="outlined"
            />
          )}
        </div>
      </div>
    </section>
  )
}

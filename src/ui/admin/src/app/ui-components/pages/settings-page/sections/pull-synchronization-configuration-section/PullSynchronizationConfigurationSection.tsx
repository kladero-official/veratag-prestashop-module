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
import { useState, type ChangeEvent } from 'react'
import { updateAdminSettings } from '../../../../../api/adminUiBridge'
import { Button } from '../../../../shared/form/button/Button'
import { InputText } from '../../../../shared/form/input-text/InputText'
import { maskSecret } from '../../../../shared/secret-mask/maskSecret'
import { useNotifications } from '../../../../shared/notifications/notification-provider/notificationContext'
import '../../../../shared/status-badge/status-badge.css'
import './pull-synchronization-configuration-section.css'

type PullSynchronizationConfigurationSectionProps = {
  apiKey: string
  onApiKeySaved: (apiKey: string) => void
}

export function PullSynchronizationConfigurationSection({
  apiKey,
  onApiKeySaved,
}: PullSynchronizationConfigurationSectionProps) {
  const [apiKeyError, setApiKeyError] = useState('')
  const [apiKeyOverride, setApiKeyOverride] = useState<string | null>(null)
  const [isSaving, setIsSaving] = useState(false)
  const [isShowingMaskedValue, setIsShowingMaskedValue] = useState(apiKey.trim() !== '')
  const { showError, showSuccess } = useNotifications()
  const apiKeyValue = apiKeyOverride ?? apiKey
  const hasStoredApiKey = apiKey.trim() !== ''
  const displayedApiKeyValue = isShowingMaskedValue ? maskSecret(apiKeyValue) : apiKeyValue

  function handleApiKeyChange(event: ChangeEvent<HTMLInputElement>) {
    setApiKeyOverride(event.target.value)
    setApiKeyError('')
  }

  function handleChangeApiKeyClicked() {
    setIsShowingMaskedValue(false)
    setApiKeyOverride('')
  }

  function resolveApiKeyError(apiKeyInput: string): string {
    if (apiKeyInput.length > 200) {
      return uiMessage('pullSynchronizationConfigurationSectionText40')
    }

    return ''
  }

  async function handleSaveApiKey() {
    const nextApiKeyError = resolveApiKeyError(apiKeyValue)

    if (nextApiKeyError !== '') {
      setApiKeyError(nextApiKeyError)
      return
    }

    setIsSaving(true)

    try {
      const response = await updateAdminSettings({
        apiKey: apiKeyValue,
      })

      setApiKeyOverride(response.apiKey)
      setIsShowingMaskedValue(response.apiKey.trim() !== '')
      onApiKeySaved(response.apiKey)
      showSuccess(uiMessage('pullSynchronizationConfigurationSectionText64'))
    } catch (error) {
      const message =
        error instanceof Error
          ? error.message
          : uiMessage('pullSynchronizationConfigurationSectionText67')
      showError(message)
    } finally {
      setIsSaving(false)
    }
  }

  return (
    <section className="veratag-panel">
      <div className="veratag-panel__header">
        <h2 className="veratag-panel__title">
          {uiMessage('pullSynchronizationConfigurationSectionText77')}
        </h2>
        <span
          className={`veratag-status-badge ${
            hasStoredApiKey ? 'veratag-status-badge--success' : 'veratag-status-badge--error'
          }`}
        >
          {hasStoredApiKey
            ? 'Configured'
            : uiMessage('pullSynchronizationConfigurationSectionText83')}
        </span>
      </div>

      <div className="veratag-panel__body">
        <p className="veratag-panel__text">
          {uiMessage('pullSynchronizationConfigurationSectionText88')}
        </p>

        <p className="veratag-panel__text">
          {uiMessage('pullSynchronizationConfigurationSectionText95')}{' '}
        </p>

        <InputText
          errorText={apiKeyError}
          id="veratag-api-key"
          label={uiMessage('pullSynchronizationConfigurationSectionText103')}
          onChange={handleApiKeyChange}
          placeholder={uiMessage('pullSynchronizationConfigurationSectionText105')}
          readOnly={isShowingMaskedValue}
          value={displayedApiKeyValue}
        />

        <p className="veratag-panel__text">
          {uiMessage('pullSynchronizationConfigurationSectionText110')}
        </p>

        <div className="veratag-settings-actions veratag-settings-actions--end">
          {isShowingMaskedValue ? (
            <Button
              buttonText="Change API key"
              variant="outlined"
              onClick={handleChangeApiKeyClicked}
            />
          ) : (
            <Button
              buttonText={
                isSaving
                  ? uiMessage('pullSynchronizationConfigurationSectionText125')
                  : uiMessage('pullSynchronizationConfigurationSectionText125Part')
              }
              disabled={isSaving}
              onClick={handleSaveApiKey}
            />
          )}
        </div>
      </div>
    </section>
  )
}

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
import { useEffect, useState, type ChangeEvent } from 'react'
import {
  configureVerificationFile,
  removeVerificationFile,
  type VerificationFileState,
} from '../../../../../api/adminUiBridge'
import { Button } from '../../../../shared/form/button/Button'
import { InputText } from '../../../../shared/form/input-text/InputText'
import { useNotifications } from '../../../../shared/notifications/notification-provider/notificationContext'
import '../../../../shared/status-badge/status-badge.css'
import './verification-file-configuration-section.css'

type VerificationFileConfigurationSectionProps = {
  verificationFile: VerificationFileState
  onVerificationFileUpdated: (verificationFile: VerificationFileState) => void
}

export function VerificationFileConfigurationSection({
  verificationFile,
  onVerificationFileUpdated,
}: VerificationFileConfigurationSectionProps) {
  const [verificationFileTokenError, setVerificationFileTokenError] = useState('')
  const [verificationFileTokenValue, setVerificationFileTokenValue] = useState(
    verificationFile.token,
  )
  const [isMutatingVerificationFile, setIsMutatingVerificationFile] = useState(false)
  const { showError, showSuccess } = useNotifications()

  useEffect(() => {
    const synchronizationFrame = window.requestAnimationFrame(() => {
      setVerificationFileTokenValue(verificationFile.token)
      setVerificationFileTokenError('')
    })

    return () => {
      window.cancelAnimationFrame(synchronizationFrame)
    }
  }, [verificationFile.token])

  function handleVerificationFileTokenChange(event: ChangeEvent<HTMLInputElement>) {
    setVerificationFileTokenValue(event.target.value)
    setVerificationFileTokenError('')
  }

  function resolveVerificationFileTokenError(token: string): string {
    if (token.trim() === '') {
      return uiMessage('verificationFileConfigurationSectionText47')
    }

    if (token.length > 60) {
      return uiMessage('verificationFileConfigurationSectionText51')
    }

    return ''
  }

  async function handleConfigureVerificationFile() {
    const tokenError = resolveVerificationFileTokenError(verificationFileTokenValue)

    if (tokenError !== '') {
      setVerificationFileTokenError(tokenError)
      return
    }

    setIsMutatingVerificationFile(true)

    try {
      const response = await configureVerificationFile(verificationFileTokenValue)

      setVerificationFileTokenValue(response.verificationFile.token)
      onVerificationFileUpdated(response.verificationFile)
      showSuccess(uiMessage('verificationFileConfigurationSectionText72'))
    } catch (error) {
      const message =
        error instanceof Error
          ? error.message
          : uiMessage('verificationFileConfigurationSectionText75')
      showError(message)
    } finally {
      setIsMutatingVerificationFile(false)
    }
  }

  async function handleRemoveVerificationFile() {
    setIsMutatingVerificationFile(true)

    try {
      const response = await removeVerificationFile()

      setVerificationFileTokenValue(response.verificationFile.token)
      onVerificationFileUpdated(response.verificationFile)
      showSuccess(uiMessage('verificationFileConfigurationSectionText90'))
    } catch (error) {
      const message =
        error instanceof Error
          ? error.message
          : uiMessage('verificationFileConfigurationSectionText92')
      showError(message)
    } finally {
      setIsMutatingVerificationFile(false)
    }
  }

  return (
    <section className="veratag-panel">
      <div className="veratag-panel__header">
        <h2 className="veratag-panel__title">
          {uiMessage('verificationFileConfigurationSectionText102')}
        </h2>
        <span
          className={`veratag-status-badge ${
            verificationFile.exists
              ? 'veratag-status-badge--success'
              : 'veratag-status-badge--error'
          }`}
        >
          {verificationFile.exists
            ? 'Hosted'
            : uiMessage('verificationFileConfigurationSectionText110')}
        </span>
      </div>

      <div className="veratag-panel__body">
        {verificationFile.exists ? (
          <>
            <p className="veratag-panel__text">
              {uiMessage('verificationFileConfigurationSectionText117')}
            </p>
            <code className="veratag-verification-file-configuration-section__mono-code">
              {verificationFile.url}
            </code>
            <p className="veratag-panel__text veratag-panel__text--note">
              {uiMessage('verificationFileConfigurationSectionText121')}
            </p>
            <p className="veratag-panel__text">
              {uiMessage('verificationFileConfigurationSectionText126')}
            </p>

            <div className="veratag-settings-actions veratag-settings-actions--end">
              <Button
                buttonText={
                  isMutatingVerificationFile
                    ? 'Removing...'
                    : uiMessage('verificationFileConfigurationSectionText133')
                }
                color="red"
                disabled={isMutatingVerificationFile}
                onClick={handleRemoveVerificationFile}
                variant="solid"
              />
            </div>
          </>
        ) : (
          <>
            <p className="veratag-panel__text">
              {uiMessage('verificationFileConfigurationSectionText143')}{' '}
              <code>{uiMessage('verificationFileConfigurationSectionText147')}</code>
              {uiMessage('verificationFileConfigurationSectionText147Part')}
              <code>{uiMessage('verificationFileConfigurationSectionText147PartPart')}</code>{' '}
              {uiMessage('verificationFileConfigurationSectionText147PartPartPart')}
            </p>
            <p className="veratag-panel__text">
              {uiMessage('verificationFileConfigurationSectionText152')}{' '}
              <code>{uiMessage('verificationFileConfigurationSectionText155')}</code>
              {uiMessage('verificationFileConfigurationSectionText155Part')}
            </p>
            <InputText
              errorText={verificationFileTokenError}
              id="veratag-verification-file-token"
              label={uiMessage('verificationFileConfigurationSectionText161')}
              onChange={handleVerificationFileTokenChange}
              placeholder={uiMessage('verificationFileConfigurationSectionText163')}
              value={verificationFileTokenValue}
            />

            <p className="veratag-panel__text veratag-panel__text--note">
              <strong>{uiMessage('verificationFileConfigurationSectionText168')}</strong>
              {uiMessage('verificationFileConfigurationSectionText168Part')}
            </p>

            <div className="veratag-settings-actions veratag-settings-actions--end">
              <Button
                buttonText={isMutatingVerificationFile ? 'Configuring...' : 'Configure'}
                disabled={isMutatingVerificationFile}
                onClick={handleConfigureVerificationFile}
              />
            </div>
          </>
        )}
      </div>
    </section>
  )
}

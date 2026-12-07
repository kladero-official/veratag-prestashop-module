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
import { loadVeratagAdminConfig } from '../../../../../config/loadVeratagAdminConfig'
import { Button } from '../../../../shared/form/button/Button'
import './setup-required-section.css'

export function SetupRequiredSection() {
  const config = loadVeratagAdminConfig()

  function handleOpenSettings() {
    if (config.settingsPageUrl === '') {
      return
    }

    window.location.href = config.settingsPageUrl
  }

  return (
    <section className="veratag-panel veratag-setup-required-section">
      <div className="veratag-panel__header">
        <h2 className="veratag-panel__title">{uiMessage('setupRequiredSectionText19')}</h2>
      </div>

      <div className="veratag-panel__body">
        <p className="veratag-panel__text">
          {uiMessage('setupRequiredSectionText23')}{' '}
          <a href={config.settingsPageUrl}>{uiMessage('setupRequiredSectionText28')}</a>
          {uiMessage('setupRequiredSectionText28Part')}
        </p>

        <div className="veratag-settings-actions veratag-settings-actions--end">
          <Button
            buttonText="Open Settings"
            disabled={config.settingsPageUrl === ''}
            onClick={handleOpenSettings}
          />
        </div>
      </div>
    </section>
  )
}

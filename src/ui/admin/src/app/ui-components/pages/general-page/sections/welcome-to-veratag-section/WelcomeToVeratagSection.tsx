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

export function WelcomeToVeratagSection() {
  const config = loadVeratagAdminConfig()
  const username =
    config.currentUserDisplayName.trim() === '' ? 'there' : config.currentUserDisplayName.trim()

  return (
    <section className="veratag-panel">
      <div className="veratag-panel__header">
        <h1 className="veratag-panel__title">
          {uiMessage('welcomeToVeratagSectionText11')}
          {username}
          {uiMessage('welcomeToVeratagSectionText11Part')}
        </h1>
      </div>

      <div className="veratag-panel__body">
        <p className="veratag-panel__text">{uiMessage('welcomeToVeratagSectionText15')}</p>
        <span className="veratag-stat-list__label">
          {uiMessage('welcomeToVeratagSectionText20')}
        </span>
        <p className="veratag-panel__text">{uiMessage('welcomeToVeratagSectionText21')}</p>

        <p className="veratag-panel__text">{uiMessage('welcomeToVeratagSectionText30')}</p>
      </div>
    </section>
  )
}

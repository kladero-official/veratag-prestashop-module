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
import { uiMessage } from '../../../config/uiText'
import { Button } from '../../shared/form/button/Button'
import './top-bar.css'

type TopBarProps = {
  channelDashboardUrl: string
  wordmarkUrl: string
}

export function TopBar({ channelDashboardUrl, wordmarkUrl }: TopBarProps) {
  const hasChannelDashboardUrl = channelDashboardUrl.trim() !== ''

  return (
    <header className="veratag-top-bar">
      <div className="veratag-top-bar__inner">
        <div className="veratag-top-bar__brand-area">
          {wordmarkUrl === '' ? (
            <span className="veratag-top-bar__brand">{uiMessage('topBarText17')}</span>
          ) : (
            <img
              className="veratag-top-bar__wordmark"
              src={wordmarkUrl}
              alt={uiMessage('topBarText19')}
            />
          )}
        </div>

        {hasChannelDashboardUrl ? (
          <div className="veratag-top-bar__actions">
            <Button
              buttonText="View in vera[tag] Dashboard"
              href={channelDashboardUrl}
              rel="noreferrer"
              target="_blank"
              variant="solid"
            />
          </div>
        ) : null}
      </div>
    </header>
  )
}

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
type OverviewVeratagChannelSectionProps = {
  channelDashboardUrl: string
  channelDisplayName: string
}

export function OverviewVeratagChannelSection({
  channelDashboardUrl,
  channelDisplayName,
}: OverviewVeratagChannelSectionProps) {
  const hasChannelDashboardUrl = channelDashboardUrl.trim() !== ''

  return (
    <section className="veratag-panel">
      <div className="veratag-panel__header">
        <h2 className="veratag-panel__title">{uiMessage('overviewVeratagChannelSectionText15')}</h2>
      </div>

      <div className="veratag-panel__body">
        <p className="veratag-panel__text">{uiMessage('overviewVeratagChannelSectionText19')}</p>

        <div className="veratag-stat-list">
          <div className="veratag-stat-list__item">
            <span className="veratag-stat-list__label">
              {uiMessage('overviewVeratagChannelSectionText26')}
            </span>
            <strong className="veratag-stat-list__value">
              {channelDisplayName.trim() !== ''
                ? channelDisplayName
                : uiMessage('overviewVeratagChannelSectionText28')}
            </strong>
          </div>

          <div className="veratag-stat-list__item">
            <span className="veratag-stat-list__label">
              {uiMessage('overviewVeratagChannelSectionText33')}
            </span>
            {hasChannelDashboardUrl ? (
              <a
                className="veratag-stat-list__value"
                href={channelDashboardUrl}
                rel="noreferrer"
                target="_blank"
              >
                {uiMessage('overviewVeratagChannelSectionText40')}
              </a>
            ) : (
              <strong className="veratag-stat-list__value">
                {uiMessage('overviewVeratagChannelSectionText44')}
              </strong>
            )}
          </div>
        </div>
      </div>
    </section>
  )
}

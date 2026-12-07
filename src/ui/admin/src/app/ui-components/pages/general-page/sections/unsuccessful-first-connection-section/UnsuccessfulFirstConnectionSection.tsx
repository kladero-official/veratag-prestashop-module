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
import { Alert } from '../../../../shared/alert/Alert'

type UnsuccessfulFirstConnectionSectionProps = {
  errorMessage: string
}

export function UnsuccessfulFirstConnectionSection({
  errorMessage,
}: UnsuccessfulFirstConnectionSectionProps) {
  return (
    <section className="veratag-panel">
      <div className="veratag-panel__header">
        <h2 className="veratag-panel__title">
          {uiMessage('unsuccessfulFirstConnectionSectionText13')}
        </h2>
      </div>

      <div className="veratag-panel__body">
        <Alert label={uiMessage('unsuccessfulFirstConnectionSectionText19')} tone="error">
          {uiMessage('unsuccessfulFirstConnectionSectionText19Part')}
          {errorMessage}
          {uiMessage('unsuccessfulFirstConnectionSectionText21')}
        </Alert>
      </div>
    </section>
  )
}

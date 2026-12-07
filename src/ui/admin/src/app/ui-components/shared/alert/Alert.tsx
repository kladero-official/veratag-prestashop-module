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
import './alert.css'

type AlertTone = 'info' | 'warning' | 'error' | 'success'

type AlertProps = {
  children: React.ReactNode
  label?: string
  tone: AlertTone
}

export function Alert({ children, label, tone }: AlertProps) {
  return (
    <div className={`veratag-alert veratag-alert--${tone}`} role="alert">
      {label ? <span className="veratag-alert__label">{label}</span> : null}
      <span className="veratag-alert__content">{children}</span>
    </div>
  )
}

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
import { createContext, useContext } from 'react'

export type NotificationTone = 'success' | 'error'

export type NotificationContextValue = {
  showError: (message: string) => void
  showSuccess: (message: string) => void
}

export const NotificationContext = createContext<NotificationContextValue | null>(null)

export function useNotifications(): NotificationContextValue {
  const notificationContext = useContext(NotificationContext)

  if (notificationContext === null) {
    throw new Error('useNotifications must be used inside NotificationProvider.')
  }

  return notificationContext
}

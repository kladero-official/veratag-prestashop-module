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
import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import App from './App.tsx'
import { AdminDecodeError, loadVeratagAdminConfig } from './app/config/loadVeratagAdminConfig'

const rootElement = document.getElementById('veratag-admin-root')
if (!(rootElement instanceof HTMLElement)) throw new AdminDecodeError('admin root')

try {
  const config = loadVeratagAdminConfig()
  document.title = `vera[tag] ${config.cmsDisplayName} | Kladero`
  createRoot(rootElement).render(
    <StrictMode>
      <App />
    </StrictMode>,
  )
} catch (error) {
  rootElement.textContent = error instanceof Error ? error.message : 'Invalid admin bootstrap.'
}

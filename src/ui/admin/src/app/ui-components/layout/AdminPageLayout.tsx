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
import type { ReactNode } from 'react'
import { ContentContainer } from './content-container/ContentContainer'
import { TopBar } from './top-bar/TopBar'
import './admin-page-layout.css'

type AdminPageLayoutProps = {
  channelDashboardUrl: string
  children: ReactNode
  wordmarkUrl: string
}

export function AdminPageLayout({
  channelDashboardUrl,
  children,
  wordmarkUrl,
}: AdminPageLayoutProps) {
  return (
    <div className="veratag-admin-page-layout">
      <TopBar channelDashboardUrl={channelDashboardUrl} wordmarkUrl={wordmarkUrl} />
      <main className="veratag-admin-page-layout__main">
        <ContentContainer>{children}</ContentContainer>
      </main>
    </div>
  )
}

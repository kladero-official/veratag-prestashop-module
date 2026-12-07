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
import { loadVeratagAdminConfig, AdminDecodeError } from './loadVeratagAdminConfig'

export type UiText = {
  readonly appText53: string

  readonly appText65: string

  readonly appText100: string

  readonly appText110: string

  readonly appText113: string

  readonly appText124: string

  readonly appText127: string

  readonly appText139: string

  readonly topBarText17: string

  readonly topBarText19: string

  readonly contentPageText73: string

  readonly contentPageText95: string

  readonly contentPageText107: string

  readonly contentOverviewSectionText82: string

  readonly contentOverviewSectionText124: string

  readonly contentOverviewSectionText125: string

  readonly contentOverviewSectionText126: string

  readonly contentOverviewSectionText127: string

  readonly contentOverviewSectionText217: string

  readonly contentOverviewSectionText269: string

  readonly contentOverviewSectionText279: string

  readonly contentOverviewSectionText342: string

  readonly contentOverviewSectionText354: string

  readonly contentOverviewSectionText357: string

  readonly contentOverviewSectionText452: string

  readonly contentOverviewSectionText453: string

  readonly contentOverviewSectionText607: string

  readonly contentOverviewSectionText608: string

  readonly contentOverviewSectionText611: string

  readonly contentOverviewSectionText612: string

  readonly contentOverviewSectionText747: string

  readonly contentOverviewSectionText796: string

  readonly contentOverviewSectionText797: string

  readonly contentOverviewSectionText804: string

  readonly contentOverviewSectionText806: string

  readonly contentOverviewSectionText807: string

  readonly contentOverviewSectionText817: string

  readonly contentOverviewSectionText831: string

  readonly contentOverviewSectionText865: string

  readonly contentOverviewSectionText1004: string

  readonly contentOverviewSectionText1035: string

  readonly contentOverviewSectionText1054: string

  readonly contentOverviewSectionText1061: string

  readonly contentOverviewSectionText1064: string

  readonly contentOverviewSectionText1104: string

  readonly renderScriptStatusSectionText18: string

  readonly renderScriptStatusSectionText40: string

  readonly renderScriptStatusSectionText40Part: string

  readonly renderScriptStatusSectionText55: string

  readonly renderScriptStatusSectionText65: string

  readonly renderScriptStatusSectionText72: string

  readonly renderScriptStatusSectionText79: string

  readonly renderScriptStatusSectionText89: string

  readonly renderScriptStatusSectionText90: string

  readonly renderScriptStatusSectionText91: string

  readonly renderScriptStatusSectionText92: string

  readonly renderScriptStatusSectionText93: string

  readonly renderScriptStatusSectionText99: string

  readonly renderScriptStatusSectionText128: string

  readonly renderScriptStatusSectionText136: string

  readonly generalPageText63: string

  readonly generalPageText79: string

  readonly generalPageText100: string

  readonly generalPageText112: string

  readonly overviewVeratagChannelSectionText15: string

  readonly overviewVeratagChannelSectionText19: string

  readonly overviewVeratagChannelSectionText26: string

  readonly overviewVeratagChannelSectionText28: string

  readonly overviewVeratagChannelSectionText33: string

  readonly overviewVeratagChannelSectionText40: string

  readonly overviewVeratagChannelSectionText44: string

  readonly pullSynchronizationStatusSectionText26: string

  readonly pullSynchronizationStatusSectionText35: string

  readonly pullSynchronizationStatusSectionText52: string

  readonly pullSynchronizationStatusSectionText74: string

  readonly pullSynchronizationStatusSectionText84: string

  readonly pullSynchronizationStatusSectionText92: string

  readonly pushSynchronizationStatusSectionText20: string

  readonly pushSynchronizationStatusSectionText24: string

  readonly pushSynchronizationStatusSectionText34: string

  readonly pushSynchronizationStatusSectionText37: string

  readonly pushSynchronizationStatusSectionText60: string

  readonly pushSynchronizationStatusSectionText69: string

  readonly setupRequiredSectionText19: string

  readonly setupRequiredSectionText23: string

  readonly setupRequiredSectionText28: string

  readonly setupRequiredSectionText28Part: string

  readonly unsuccessfulFirstConnectionSectionText13: string

  readonly unsuccessfulFirstConnectionSectionText19: string

  readonly unsuccessfulFirstConnectionSectionText19Part: string

  readonly unsuccessfulFirstConnectionSectionText21: string

  readonly welcomeToVeratagSectionText11: string

  readonly welcomeToVeratagSectionText11Part: string

  readonly welcomeToVeratagSectionText15: string

  readonly welcomeToVeratagSectionText20: string

  readonly welcomeToVeratagSectionText21: string

  readonly welcomeToVeratagSectionText30: string

  readonly settingsPageText22: string

  readonly settingsPageText136: string

  readonly settingsPageText156: string

  readonly settingsPageText177: string

  readonly settingsPageText189: string

  readonly extensionSetupSectionText26: string

  readonly extensionSetupSectionText43: string

  readonly extensionSetupSectionText45: string

  readonly extensionSetupSectionText60: string

  readonly pullSynchronizationConfigurationSectionText40: string

  readonly pullSynchronizationConfigurationSectionText64: string

  readonly pullSynchronizationConfigurationSectionText67: string

  readonly pullSynchronizationConfigurationSectionText77: string

  readonly pullSynchronizationConfigurationSectionText83: string

  readonly pullSynchronizationConfigurationSectionText88: string

  readonly pullSynchronizationConfigurationSectionText95: string

  readonly pullSynchronizationConfigurationSectionText103: string

  readonly pullSynchronizationConfigurationSectionText105: string

  readonly pullSynchronizationConfigurationSectionText110: string

  readonly pullSynchronizationConfigurationSectionText125: string

  readonly pullSynchronizationConfigurationSectionText125Part: string

  readonly pushSynchronizationConfigurationSectionText44: string

  readonly pushSynchronizationConfigurationSectionText53: string

  readonly pushSynchronizationConfigurationSectionText67: string

  readonly pushSynchronizationConfigurationSectionText67Part: string

  readonly pushSynchronizationConfigurationSectionText75: string

  readonly pushSynchronizationConfigurationSectionText80: string

  readonly pushSynchronizationConfigurationSectionText88: string

  readonly pushSynchronizationConfigurationSectionText99: string

  readonly pushSynchronizationConfigurationSectionText108: string

  readonly pushSynchronizationConfigurationSectionText111: string

  readonly pushSynchronizationConfigurationSectionText125: string

  readonly pushSynchronizationConfigurationSectionText130: string

  readonly pushSynchronizationConfigurationSectionText133: string

  readonly removePluginConnectionSectionText24: string

  readonly removePluginConnectionSectionText26: string

  readonly removePluginConnectionSectionText27: string

  readonly removePluginConnectionSectionText28: string

  readonly removePluginConnectionSectionText49: string

  readonly removePluginConnectionSectionText55: string

  readonly removePluginConnectionSectionText63: string

  readonly removePluginConnectionSectionText72: string

  readonly removePluginConnectionSectionText75: string

  readonly removePluginConnectionSectionText84: string

  readonly removePluginConnectionSectionText84Part: string

  readonly removePluginConnectionSectionText91: string

  readonly removePluginConnectionSectionText105: string

  readonly verificationFileConfigurationSectionText47: string

  readonly verificationFileConfigurationSectionText51: string

  readonly verificationFileConfigurationSectionText72: string

  readonly verificationFileConfigurationSectionText75: string

  readonly verificationFileConfigurationSectionText90: string

  readonly verificationFileConfigurationSectionText92: string

  readonly verificationFileConfigurationSectionText102: string

  readonly verificationFileConfigurationSectionText110: string

  readonly verificationFileConfigurationSectionText117: string

  readonly verificationFileConfigurationSectionText121: string

  readonly verificationFileConfigurationSectionText126: string

  readonly verificationFileConfigurationSectionText133: string

  readonly verificationFileConfigurationSectionText143: string

  readonly verificationFileConfigurationSectionText147: string

  readonly verificationFileConfigurationSectionText147Part: string

  readonly verificationFileConfigurationSectionText147PartPart: string

  readonly verificationFileConfigurationSectionText147PartPartPart: string

  readonly verificationFileConfigurationSectionText152: string

  readonly verificationFileConfigurationSectionText155: string

  readonly verificationFileConfigurationSectionText155Part: string

  readonly verificationFileConfigurationSectionText161: string

  readonly verificationFileConfigurationSectionText163: string

  readonly verificationFileConfigurationSectionText168: string

  readonly verificationFileConfigurationSectionText168Part: string

  readonly visitorDisclosureLanguageConfigurationSectionText128: string

  readonly visitorDisclosureLanguageConfigurationSectionText133: string

  readonly visitorDisclosureLanguageConfigurationSectionText143: string

  readonly visitorDisclosureLanguageConfigurationSectionText146: string

  readonly visitorDisclosureLanguageConfigurationSectionText153: string

  readonly visitorDisclosureLanguageConfigurationSectionText153Part: string

  readonly visitorDisclosureLanguageConfigurationSectionText157: string

  readonly visitorDisclosureLanguageConfigurationSectionText157Part: string

  readonly visitorDisclosureLanguageConfigurationSectionText161: string

  readonly visitorDisclosureLanguageConfigurationSectionText170: string

  readonly visitorDisclosureLanguageConfigurationSectionText170Part: string

  readonly visitorDisclosureLanguageConfigurationSectionText178: string

  readonly visitorDisclosureLanguageConfigurationSectionText196: string

  readonly visitorDisclosureLanguageConfigurationSectionText201: string

  readonly visitorDisclosureLanguageConfigurationSectionText212: string

  readonly visitorDisclosureLanguageConfigurationSectionText217: string

  readonly visitorDisclosureLanguageConfigurationSectionText217Part: string

  readonly synchronizationPageText74: string

  readonly synchronizationPageText96: string

  readonly synchronizationPageText108: string

  readonly latestPullSynchronizationSectionText36: string

  readonly latestPullSynchronizationSectionText75: string

  readonly latestPullSynchronizationSectionText86: string

  readonly latestPullSynchronizationSectionText96: string

  readonly latestPullSynchronizationSectionText100: string

  readonly latestPullSynchronizationSectionText107: string

  readonly latestPullSynchronizationSectionText112: string

  readonly latestPullSynchronizationSectionText120: string

  readonly latestPullSynchronizationSectionText127: string

  readonly latestPullSynchronizationSectionText133: string

  readonly latestPullSynchronizationSectionText133Part: string

  readonly latestPullSynchronizationSectionText140: string

  readonly latestPullSynchronizationSectionText142: string

  readonly latestPullSynchronizationSectionText149: string

  readonly latestPullSynchronizationSectionText157: string

  readonly latestPullSynchronizationSectionText158: string

  readonly latestPullSynchronizationSectionText159: string

  readonly latestPullSynchronizationSectionText184: string

  readonly latestPullSynchronizationSectionText186: string

  readonly latestPullSynchronizationSectionText192: string

  readonly latestPushSynchronizationSectionText38: string

  readonly latestPushSynchronizationSectionText107: string

  readonly latestPushSynchronizationSectionText133: string

  readonly latestPushSynchronizationSectionText139: string

  readonly latestPushSynchronizationSectionText146: string

  readonly latestPushSynchronizationSectionText148: string

  readonly latestPushSynchronizationSectionText148Part: string

  readonly latestPushSynchronizationSectionText152: string

  readonly latestPushSynchronizationSectionText161: string

  readonly latestPushSynchronizationSectionText162: string

  readonly latestPushSynchronizationSectionText163: string

  readonly latestPushSynchronizationSectionText164: string

  readonly latestPushSynchronizationSectionText170: string

  readonly latestPushSynchronizationSectionText174: string

  readonly latestPushSynchronizationSectionText216: string

  readonly toggleSwitchText32: string

  readonly inputSelectText37: string

  readonly inputSelectText69: string

  readonly inputSelectText219: string

  readonly badgeText152: string

  readonly notificationProviderText69: string

  readonly notificationProviderText88: string

  readonly tableFilterButtonText551: string

  readonly tableFilterButtonText554: string

  readonly tableFilterButtonText576: string

  readonly tableFilterButtonText616: string

  readonly tableFilterButtonText624: string

  readonly tableFilterButtonText643: string

  readonly tableNavigationFooterText395: string

  readonly tableNavigationFooterText401: string

  readonly tableNavigationFooterText407: string

  readonly tableNavigationFooterText417: string

  readonly tableNavigationFooterText474: string

  readonly tableNavigationFooterText476: string

  readonly tableNavigationFooterText483: string

  readonly tableNavigationFooterText497: string

  readonly tableNavigationFooterText525: string

  readonly tableNavigationFooterText532: string

  readonly tableSortDropdownButtonText83: string

  readonly tableSortDropdownButtonText84: string

  readonly tableSortDropdownButtonText85: string

  readonly tableSortDropdownButtonText755: string

  readonly tableSortDropdownButtonText764: string

  readonly tableSortDropdownButtonText784: string

  readonly tableSortDropdownButtonText854: string

  readonly tableSortDropdownButtonText918: string
}

export const uiText: UiText = {
  appText53: 'The {kind} compatibility status could not be determined.',

  appText65: 'Could not check {kind} compatibility.',

  appText100: 'Checking {kind} compatibility',

  appText110: 'Unable to verify {kind} compatibility',

  appText113: 'Try again',

  appText124: 'Update required',

  appText127: 'This {kind} version is no longer supported. Please update.',

  appText139: 'Integration disabled',

  topBarText17: 'vera[tag]',

  topBarText19: 'vera[tag]',

  contentPageText73: 'Failed to load content page state.',

  contentPageText95: 'Loading content page',

  contentPageText107: 'Could not load content',

  contentOverviewSectionText82: 'Content area',

  contentOverviewSectionText124: 'Added order',

  contentOverviewSectionText125: 'Content type',

  contentOverviewSectionText126: 'Disclosure type',

  contentOverviewSectionText127: 'Page URL',

  contentOverviewSectionText217: 'Not available',

  contentOverviewSectionText269: 'Unknown disclosure type',

  contentOverviewSectionText279: 'Unknown content type',

  contentOverviewSectionText342: 'No disclosure',

  contentOverviewSectionText354: 'Not Disclosed (Issues)',

  contentOverviewSectionText357: 'Not Disclosed (Disabled)',

  contentOverviewSectionText452: 'Action required',

  contentOverviewSectionText453: 'Action recommended',

  contentOverviewSectionText607: '<',

  contentOverviewSectionText608: '>',

  contentOverviewSectionText611: '(',

  contentOverviewSectionText612: ')',

  contentOverviewSectionText747: 'Failed to load content overview.',

  contentOverviewSectionText796: 'Content Overview',

  contentOverviewSectionText797:
    'Below you can see the content items and their disclosure configurations currently registered in the local database of the vera[tag] {cms} {kind}. These items are kept up to date through pull and push synchronization with the vera[tag] platform, while their AI content disclosures are managed in the vera[tag] dashboard.',

  contentOverviewSectionText804:
    'The local database of the vera[tag] {cms} {kind} currently contains',

  contentOverviewSectionText806: ' content items. Last synchronized:',

  contentOverviewSectionText807: '.',

  contentOverviewSectionText817: 'Search content items',

  contentOverviewSectionText831: 'Filters',

  contentOverviewSectionText865: 'Filters',

  contentOverviewSectionText1004: 'No issues',

  contentOverviewSectionText1035: 'Error:',

  contentOverviewSectionText1054: 'Loading content',

  contentOverviewSectionText1061: 'Content',

  contentOverviewSectionText1064: 'Disclosure',

  contentOverviewSectionText1104: 'No content items found.',

  renderScriptStatusSectionText18: 'Not checked yet',

  renderScriptStatusSectionText40: 'No scripts required',

  renderScriptStatusSectionText40Part: 'Action required',

  renderScriptStatusSectionText55: 'Failed to check render scripts.',

  renderScriptStatusSectionText65: 'Render Script Overview',

  renderScriptStatusSectionText72:
    'In addition to storing content items and their AI content disclosures, the vera[tag] {cms} {kind} also stores the vera[tag] render engine locally. The render engine is required to display AI content disclosures to visitors in their browsers, including the disclosure designs assigned through the applicable disclosure configurations.',

  renderScriptStatusSectionText79:
    'The table below shows the render engines currently stored in the local database of the vera[tag] {cms} {kind}.',

  renderScriptStatusSectionText89: 'File',

  renderScriptStatusSectionText90: 'Required',

  renderScriptStatusSectionText91: 'State',

  renderScriptStatusSectionText92: 'Last Pull',

  renderScriptStatusSectionText93: 'Status',

  renderScriptStatusSectionText99: 'No disclosure designs currently require a render script.',

  renderScriptStatusSectionText128:
    'Render engines normally stay up to date on their own, through pull and push synchronization and a background check every 45 minutes. You can also check and fetch any missing or outdated render engines immediately using the button below — useful right after a disclosure design change, or to retry after a previous fetch failed.',

  renderScriptStatusSectionText136: 'Check all render scripts',

  generalPageText63: 'Failed to load push API status.',

  generalPageText79: 'Failed to load general page state.',

  generalPageText100: 'Loading general page',

  generalPageText112: 'Could not load general information',

  overviewVeratagChannelSectionText15: 'Channel Details',

  overviewVeratagChannelSectionText19:
    'Below are the details registered on the vera[tag] platform for this {cms} site running the vera[tag] {kind}.',

  overviewVeratagChannelSectionText26: 'Channel Name',

  overviewVeratagChannelSectionText28: 'Not configured',

  overviewVeratagChannelSectionText33: 'Channel Link',

  overviewVeratagChannelSectionText40: 'View in vera[tag] Dashboard',

  overviewVeratagChannelSectionText44: 'Not configured',

  pullSynchronizationStatusSectionText26: '',

  pullSynchronizationStatusSectionText35: 'Latest Pull Synchronization Status',

  pullSynchronizationStatusSectionText52: 'Not synced yet',

  pullSynchronizationStatusSectionText74: 'Periodic pull synchronization completed successfully.',

  pullSynchronizationStatusSectionText84: 'Unknown response',

  pullSynchronizationStatusSectionText92: 'Unknown Error',

  pushSynchronizationStatusSectionText20: 'Push synchronization has not been configured.',

  pushSynchronizationStatusSectionText24:
    'Push synchronization is configured but currently disabled.',

  pushSynchronizationStatusSectionText34:
    'The most recent push synchronization attempt completed successfully.',

  pushSynchronizationStatusSectionText37:
    'Push synchronization is enabled, but no synchronization attempt has been recorded yet.',

  pushSynchronizationStatusSectionText60: '',

  pushSynchronizationStatusSectionText69: 'Latest Push Synchronization Status',

  setupRequiredSectionText19: 'Setup Required: Connect to the vera[tag] Platform',

  setupRequiredSectionText23:
    'The vera[tag] {cms} {kind} is not fully configured because no API key for connecting to the vera[tag] platform has been configured. To complete the connection between your {cms} site and the vera[tag] platform, follow the setup instructions on the vera[tag] dashboard and configure the required API key in the',

  setupRequiredSectionText28: 'Settings',

  setupRequiredSectionText28Part: ' tab.',

  unsuccessfulFirstConnectionSectionText13:
    'Failed to Establish Initial Connection to vera[tag] Platform',

  unsuccessfulFirstConnectionSectionText19: 'Error',

  unsuccessfulFirstConnectionSectionText19Part:
    'Could not establish the initial connection to the vera[tag] platform. Please verify that your API key is correct and that your server can reach the platform (Error: ',

  unsuccessfulFirstConnectionSectionText21: ').',

  welcomeToVeratagSectionText11: 'Hey ',

  welcomeToVeratagSectionText11Part: ', welcome to vera[tag]!',

  welcomeToVeratagSectionText15:
    'Welcome aboard! The vera[tag] {cms} {kind} connects your {cms} site to the vera[tag] platform to automatically serve language-aware AI content disclosures to your visitors.',

  welcomeToVeratagSectionText20: 'How the vera[tag] {cms} {Kind} Works',

  welcomeToVeratagSectionText21:
    'Once you connect the vera[tag] {cms} {kind} to the corresponding channel in the vera[tag] platform, the {kind} continuously synchronizes the AI content disclosures registered for that channel with the vera[tag] platform. For synchronization, the vera[tag] {cms} {kind} either periodically pulls the latest AI content disclosure data from the vera[tag] platform or, if push synchronization is configured, receives updates from the vera[tag] platform whenever the relevant content disclosures change.',

  welcomeToVeratagSectionText30:
    'When a visitor requests a page on your site, the vera[tag] {cms} {kind} delivers the applicable AI content disclosures in either the site’s primary language or the visitor’s preferred language, depending on the configured language settings. A disclosure is delivered in the selected language only if the applicable disclosure configuration provides the required disclosure information in that language.',

  settingsPageText22: './sections/remove-{kind}-connection-section/RemoveConnectionSection',

  settingsPageText136: 'Failed to load push API status.',

  settingsPageText156: 'Failed to load settings.',

  settingsPageText177: 'Loading settings page',

  settingsPageText189: 'Could not load settings',

  extensionSetupSectionText26: 'Action required',

  extensionSetupSectionText43: 'Setup finished.',

  extensionSetupSectionText45: 'Failed to finish setup.',

  extensionSetupSectionText60: 'Action required',

  pullSynchronizationConfigurationSectionText40:
    'Pull Synchronization API Key cannot be longer than 200 characters.',

  pullSynchronizationConfigurationSectionText64: 'Pull Synchronization API Key saved.',

  pullSynchronizationConfigurationSectionText67: 'Failed to save Pull Synchronization API Key.',

  pullSynchronizationConfigurationSectionText77: 'Pull Synchronization API Key',

  pullSynchronizationConfigurationSectionText83: 'Action required',

  pullSynchronizationConfigurationSectionText88:
    'A Pull Synchronization API key is unique to a specific channel and allows the vera[tag] {cms} {kind} to securely retrieve the channel’s data from the vera[tag] platform. Once the site has been successfully verified using the verification file above, the API key is issued for that channel in the vera[tag] dashboard.',

  pullSynchronizationConfigurationSectionText95:
    'Configuring this API key is required because pull synchronization is the default method used by the vera[tag] {cms} {kind} to retrieve data from the vera[tag] platform.',

  pullSynchronizationConfigurationSectionText103: 'Pull Synchronization API Key',

  pullSynchronizationConfigurationSectionText105: 'Enter your Pull Synchronization API Key',

  pullSynchronizationConfigurationSectionText110:
    'Once you save the Pull Synchronization API key using the button below, the vera[tag] {cms} {kind} will begin synchronizing with the vera[tag] platform at regular intervals to retrieve data for the corresponding channel.',

  pullSynchronizationConfigurationSectionText125: 'Saving API key...',

  pullSynchronizationConfigurationSectionText125Part: 'Save API key',

  pushSynchronizationConfigurationSectionText44: 'Push API request failed.',

  pushSynchronizationConfigurationSectionText53: 'Push Synchronization API Key',

  pushSynchronizationConfigurationSectionText67: 'Push synchronization enabled.',

  pushSynchronizationConfigurationSectionText67Part: 'Push synchronization disabled.',

  pushSynchronizationConfigurationSectionText75: 'Not configured',

  pushSynchronizationConfigurationSectionText80:
    'A Push Synchronization API Key is unique to a specific vera[tag] {cms} {kind} installation and allows the vera[tag] platform to securely push data directly to the {kind}, enabling live updates when channel data changes. Unlike pull synchronization, push synchronization is not mandatory. Therefore, configuring a Push Synchronization API Key is optional.',

  pushSynchronizationConfigurationSectionText88:
    'The vera[tag] platform pushes data to this {cms} site at the following URL and authenticates each push synchronization request using the Push Synchronization API Key (this URL must therefore remain publicly accessible):',

  pushSynchronizationConfigurationSectionText99:
    'The vera[tag] platform authenticates each push synchronization request using the following Push Synchronization API Key:',

  pushSynchronizationConfigurationSectionText108: 'Not configured',

  pushSynchronizationConfigurationSectionText111:
    'You can enable or disable push synchronization at any time using the toggle above. To completely remove the push synchronization configuration for this channel, use the button below. You can configure and enable push synchronization again at any time.',

  pushSynchronizationConfigurationSectionText125: 'Push synchronization successfully removed..',

  pushSynchronizationConfigurationSectionText130: 'Configure push synchronization',

  pushSynchronizationConfigurationSectionText133: 'Push synchronization successfully configured.',

  removePluginConnectionSectionText24: 'Remove {kind} connection?',

  removePluginConnectionSectionText26:
    'This removes the connection and push synchronization configuration, and permanently deletes all locally stored vera[tag] disclosures and API keys on this {cms} site. The {kind} will be reset. This cannot be undone. Data on the vera[tag] platform is not deleted, except for its push configuration.',

  removePluginConnectionSectionText27: 'Remove connection',

  removePluginConnectionSectionText28: 'Keep connection',

  removePluginConnectionSectionText49:
    'Successfully removed the connection between this vera[tag] {cms} {kind} and the vera[tag] platform, including the push synchronization configuration on the vera[tag] platform.',

  removePluginConnectionSectionText55:
    'The connection was successfully removed from this vera[tag] {cms} {kind}, but the vera[tag] platform did not confirm the corresponding removal. No data was removed from the vera[tag] platform. ',

  removePluginConnectionSectionText63:
    'Failed to remove the connection from this vera[tag] {cms} {kind}.',

  removePluginConnectionSectionText72: 'Remove {Kind} Connection to the vera[tag] Platform',

  removePluginConnectionSectionText75:
    'Remove the connection between this vera[tag] {cms} {kind} and the vera[tag] platform. This also removes the push synchronization configuration. All locally stored vera[tag] data, including AI content disclosures and API keys, will be deleted from this {cms} site, and the vera[tag] {cms} {kind} will be reset to its initial state, as if it had just been installed.',

  removePluginConnectionSectionText84: 'Note:',

  removePluginConnectionSectionText84Part:
    " Except for the push synchronization configuration, this action does not delete any data from the vera[tag] platform. It only removes this {cms} site's local connection and associated data. To reconnect the vera[tag] {cms} {kind}, configure a new Pull Synchronization API Key.",

  removePluginConnectionSectionText91: 'Partially removed',

  removePluginConnectionSectionText105: 'Remove {kind} connection',

  verificationFileConfigurationSectionText47: 'Verification Token cant be empty',

  verificationFileConfigurationSectionText51: 'Token cant be that long',

  verificationFileConfigurationSectionText72: 'Verification file configured.',

  verificationFileConfigurationSectionText75: 'Failed to configure verification file.',

  verificationFileConfigurationSectionText90: 'Verification file removed.',

  verificationFileConfigurationSectionText92: 'Failed to remove verification file.',

  verificationFileConfigurationSectionText102: 'Verification File',

  verificationFileConfigurationSectionText110: 'Action required',

  verificationFileConfigurationSectionText117: 'Your verification file is successfully hosted at:',

  verificationFileConfigurationSectionText121:
    'This verification file must remain publicly accessible at this URL because the vera[tag] platform periodically retrieves it to verify that you continue to have administrative access to the {cms} site.',

  verificationFileConfigurationSectionText126:
    'You can remove the verification file using the button below, for example if you need to replace it with a file containing a new verification token.',

  verificationFileConfigurationSectionText133: 'Remove verification file',

  verificationFileConfigurationSectionText143:
    'To connect this {cms} site to the vera[tag] platform, vera[tag] must verify that you have administrative access to the site at the URL specified when the channel was created in the vera[tag] dashboard. To verify the site, host a verification file at',

  verificationFileConfigurationSectionText147: '/.well-known/veratag-verify-[TOKEN].txt',

  verificationFileConfigurationSectionText147Part: ', replacing ',

  verificationFileConfigurationSectionText147PartPart: '[TOKEN]',

  verificationFileConfigurationSectionText147PartPartPart:
    'with the verification token provided for the channel. The file must also contain the same token as plain text. You can obtain the verification token from the channel settings in the vera[tag] dashboard.',

  verificationFileConfigurationSectionText152:
    'To host the verification file, enter your verification token below and let the vera[tag] {cms} {kind} automatically create the required file under',

  verificationFileConfigurationSectionText155: '/.well-known/',

  verificationFileConfigurationSectionText155Part:
    '. Alternatively, you can create and host the verification file manually.',

  verificationFileConfigurationSectionText161: 'Verification token',

  verificationFileConfigurationSectionText163: 'Enter the verification token',

  verificationFileConfigurationSectionText168: 'Note:',

  verificationFileConfigurationSectionText168Part:
    ' The verification file must remain publicly accessible at this URL because the vera[tag] platform periodically retrieves it to verify that you continue to have administrative access to the {cms} site.',

  visitorDisclosureLanguageConfigurationSectionText128:
    'Visitor disclosure language settings saved.',

  visitorDisclosureLanguageConfigurationSectionText133:
    'Failed to save visitor disclosure language settings.',

  visitorDisclosureLanguageConfigurationSectionText143: 'Visitor Disclosure Language',

  visitorDisclosureLanguageConfigurationSectionText146:
    'vera[tag] enables you to provide language-aware AI content disclosures to visitors of your site. You can configure how the disclosure language is selected using one of two language modes:',

  visitorDisclosureLanguageConfigurationSectionText153: 'Site-preferred:',

  visitorDisclosureLanguageConfigurationSectionText153Part:
    " Serves AI content disclosures in your {cms} site's primary language.",

  visitorDisclosureLanguageConfigurationSectionText157: 'Visitor-preferred:',

  visitorDisclosureLanguageConfigurationSectionText157Part:
    " Serves AI content disclosures in the visitor's preferred browser language.",

  visitorDisclosureLanguageConfigurationSectionText161:
    'To ensure that an AI content disclosure can always be served to visitors, you need to specify a fallback language. The fallback language is used whenever the required disclosure information is not available in the language selected by the current language mode. In visitor-preferred mode, it applies when the disclosure information is not available in the visitor’s preferred browser language. In site-preferred mode, it applies when the disclosure information is not available in the {cms} site’s primary language.',

  visitorDisclosureLanguageConfigurationSectionText170: 'Error:',

  visitorDisclosureLanguageConfigurationSectionText170Part:
    'Visitor disclosure language settings are not available yet. The settings have not been received from the vera[tag] platform. Run a pull synchronization to retrieve them.',

  visitorDisclosureLanguageConfigurationSectionText178: 'Preferred language mode',

  visitorDisclosureLanguageConfigurationSectionText196: 'Select a mode',

  visitorDisclosureLanguageConfigurationSectionText201: 'Fallback language',

  visitorDisclosureLanguageConfigurationSectionText212: 'Select a fallback language',

  visitorDisclosureLanguageConfigurationSectionText217: 'Note:',

  visitorDisclosureLanguageConfigurationSectionText217Part:
    ' The Visitor Disclosure Language settings are synchronized with the vera[tag] platform and can also be managed in the vera[tag] dashboard.',

  synchronizationPageText74: 'Failed to load synchronization page state.',

  synchronizationPageText96: 'Loading synchronization page',

  synchronizationPageText108: 'Could not load synchronization',

  latestPullSynchronizationSectionText36: 'Not available',

  latestPullSynchronizationSectionText75: 'Failed to run pull synchronization.',

  latestPullSynchronizationSectionText86: 'Not synced yet',

  latestPullSynchronizationSectionText96: 'Unknown response',

  latestPullSynchronizationSectionText100: 'Unknown Error',

  latestPullSynchronizationSectionText107: 'Not scheduled',

  latestPullSynchronizationSectionText112: 'API key missing',

  latestPullSynchronizationSectionText120: 'Latest Pull Synchronization Status',

  latestPullSynchronizationSectionText127:
    'The vera[tag] {cms} {kind} regularly retrieves data from the vera[tag] platform (e.g., AI content disclosures) using the Pull Synchronization API Key to keep its local database synchronized.',

  latestPullSynchronizationSectionText133: 'Error',

  latestPullSynchronizationSectionText133Part:
    'A Pull Synchronization API Key is required to automatically synchronize the vera[tag] {cms} {kind} with the vera[tag] platform. Please configure a Pull Synchronization API Key in the',

  latestPullSynchronizationSectionText140: 'Settings',

  latestPullSynchronizationSectionText142: 'tab.',

  latestPullSynchronizationSectionText149:
    'The table below shows the latest pull synchronization status.',

  latestPullSynchronizationSectionText157: 'Latest pull',

  latestPullSynchronizationSectionText158: 'Status',

  latestPullSynchronizationSectionText159: 'Content items received',

  latestPullSynchronizationSectionText184:
    'The vera[tag] {cms} {kind} will perform the next pull synchronization at',

  latestPullSynchronizationSectionText186:
    '. You can also start a pull synchronization manually using the button below.',

  latestPullSynchronizationSectionText192: 'Synchronize now',

  latestPushSynchronizationSectionText38: 'Not configured',

  latestPushSynchronizationSectionText107: 'Failed to load recently received pushes.',

  latestPushSynchronizationSectionText133: 'Latest Push Synchronization History',

  latestPushSynchronizationSectionText139:
    'Once configured, the vera[tag] platform pushes live data updates to the vera[tag] {cms} {kind}, which updates its local database to keep the synchronized data up to date.',

  latestPushSynchronizationSectionText146:
    'Push synchronization is not configured yet. You can configure it in the',

  latestPushSynchronizationSectionText148: 'Settings',

  latestPushSynchronizationSectionText148Part: ' tab.',

  latestPushSynchronizationSectionText152:
    'The table below shows the push synchronization history since the most recent pull synchronization. This history is cleared whenever a new pull synchronization occurs.',

  latestPushSynchronizationSectionText161: 'Received',

  latestPushSynchronizationSectionText162: 'Instruction',

  latestPushSynchronizationSectionText163: 'Reference',

  latestPushSynchronizationSectionText164: 'Applied',

  latestPushSynchronizationSectionText170: 'Loading...',

  latestPushSynchronizationSectionText174:
    'No push updates have been received from the vera[tag] platform yet.',

  latestPushSynchronizationSectionText216: 'Error',

  toggleSwitchText32: 'Toggle switch',

  inputSelectText37: 'Select an option',

  inputSelectText69: '',

  inputSelectText219: '',

  badgeText152: 'noopener noreferrer',

  notificationProviderText69: '',

  notificationProviderText88: '×',

  tableFilterButtonText551: 'selected',

  tableFilterButtonText554: '',

  tableFilterButtonText576: '',

  tableFilterButtonText616: 'Search...',

  tableFilterButtonText624: '',

  tableFilterButtonText643: 'No results found',

  tableNavigationFooterText395: 'Total entries:',

  tableNavigationFooterText401: 'Rows per page',

  tableNavigationFooterText407: 'Select rows per page',

  tableNavigationFooterText417: '',

  tableNavigationFooterText474: 'Pagination',

  tableNavigationFooterText476: 'Previous page',

  tableNavigationFooterText483: '',

  tableNavigationFooterText497: '...',

  tableNavigationFooterText525: 'Next page',

  tableNavigationFooterText532: '',

  tableSortDropdownButtonText83: 'Open sorting',

  tableSortDropdownButtonText84: 'Clear sorting',

  tableSortDropdownButtonText85: 'Sort options',

  tableSortDropdownButtonText755: '',

  tableSortDropdownButtonText764: '',

  tableSortDropdownButtonText784: '',

  tableSortDropdownButtonText854: '',

  tableSortDropdownButtonText918: '',
}

export function uiMessage(key: keyof UiText): string {
  const value = uiText[key]
  if (!value.includes('{cms}') && !value.includes('{kind}') && !value.includes('{Kind}'))
    return value
  const config = loadVeratagAdminConfig()
  if (config.artifactKind.length === 0 || config.cmsDisplayName.length === 0)
    throw new AdminDecodeError('host wording')
  return value
    .replaceAll('{cms}', config.cmsDisplayName)
    .replaceAll('{kind}', config.artifactKind)
    .replaceAll(
      '{Kind}',
      config.artifactKind.charAt(0).toUpperCase() + config.artifactKind.slice(1),
    )
}

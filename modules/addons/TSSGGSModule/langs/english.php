<?php

// main menu
$_LANG['admin.menu.home']       = 'Dashboard';
$_LANG['admin.menu.products']   = 'Products';
$_LANG['admin.menu.import']     = 'Import';
$_LANG['admin.menu.statistics'] = 'Statistics';
$_LANG['admin.menu.reports']    = 'Reports';
$_LANG['admin.menu.pricing']    = 'Pricing';
$_LANG['admin.menu.settings']   = 'Settings';
$_LANG['admin.menu.automationQueue'] = 'Automation Queue';
$_LANG['admin.menu.migration']       = 'Migration';
$_LANG['admin.menu.more']            = 'More';
$_LANG['admin.breadcrumbs.Migration_index'] = 'Migration';

$_LANG['admin.home.index.home_container.title']                 = 'Dashboard';
$_LANG['admin.home.index.home_container.attention_title']       = 'Automation needs attention';
$_LANG['admin.home.index.home_container.attention_body']        = 'Cron jobs are not running. Certificate processing and price updates may be affected.';
$_LANG['admin.home.index.home_container.attention_button']      = 'Review system';
$_LANG['admin.home.index.home_container.kpi_sales']             = 'Total sales';
$_LANG['admin.home.index.home_container.kpi_sales_detail']      = 'Paid sales · :currency';
$_LANG['admin.home.index.home_container.kpi_profit']            = 'Gross profit';
$_LANG['admin.home.index.home_container.kpi_profit_detail']     = ':period · :currency';
$_LANG['admin.home.index.home_container.kpi_issued']            = 'Certificates issued';
$_LANG['admin.home.index.home_container.kpi_issued_detail']     = ':period';
$_LANG['admin.home.index.home_container.kpi_expiring']          = 'Expiring certificates';
$_LANG['admin.home.index.home_container.kpi_expiring_detail']   = 'Within the next 90 days';
$_LANG['admin.home.index.home_container.version']               = 'Module version :version';

$_LANG['admin.home.index.widgets.overview_widget.statistics']   = 'All statistics';
$_LANG['admin.home.index.widgets.overview_widget.paid']         = 'Paid';
$_LANG['admin.home.index.widgets.overview_widget.unpaid']       = 'Unpaid';
$_LANG['admin.home.index.widgets.overview_widget.overdue']      = 'Overdue';
$_LANG['admin.home.index.period_month'] = 'Last month';
$_LANG['admin.home.index.period_90days'] = 'Last 90 days';
$_LANG['admin.home.index.period_year'] = 'Last year';
$_LANG['admin.home.index.period_total'] = 'Total';

$_LANG['admin.home.index.widgets.announcements_widget.title']       = 'Announcements';
$_LANG['admin.home.index.widgets.announcements_widget.none']        = 'No announcements.';
$_LANG['admin.home.index.widgets.announcements_widget.unavailable'] = 'Announcements could not be loaded: :error';

$_LANG['admin.home.index.widgets.support_widget.contact']        = 'Contact support';
$_LANG['admin.home.index.widgets.support_widget.contact_vendor'] = 'Contact :vendor support';

$_LANG['admin.home.index.widgets.system_check_widget.title']     = 'System health';
$_LANG['admin.home.index.widgets.system_check_widget.ok']        = 'All running';
$_LANG['admin.home.index.widgets.system_check_widget.attention'] = 'Action required';
$_LANG['admin.home.index.widgets.system_check_widget.tasks']     = 'Scheduled tasks';
$_LANG['admin.home.index.widgets.system_check_widget.error']     = 'Error';
$_LANG['admin.home.index.widgets.system_check_widget.gateway']         = '%%VENDOR%% API connection';
$_LANG['admin.home.index.widgets.system_check_widget.gateway_ok']      = 'Connected (:ms ms)';
$_LANG['admin.home.index.widgets.system_check_widget.gateway_error']   = 'Unreachable';
$_LANG['admin.home.index.widgets.system_check_widget.gateway_recheck'] = 'Check the connection again';
$_LANG['admin.home.index.widgets.system_check_widget.moduleLog'] = 'WHMCS Module Log';
$_LANG['admin.home.index.widgets.system_check_widget.moduleLog_off'] = 'Off in WHMCS';
$_LANG['admin.home.index.widgets.system_check_widget.moduleLog_off_title'] = 'The module sends its requests to the WHMCS Module Log, but WHMCS has that log switched off, so nothing is recorded. Click to switch it on in Settings > Logs.';

$_LANG['admin.home.index.widgets.migration_widget.title']           = 'Legacy module migration';
$_LANG['admin.home.index.widgets.migration_widget.intro']           = 'Move your existing SSL services to this module.';
$_LANG['admin.home.index.widgets.migration_widget.services']        = ':n active services';
$_LANG['admin.home.index.widgets.migration_widget.choice_migrate']  = 'to be migrated';
$_LANG['admin.home.index.widgets.migration_widget.choice_skip']     = 'kept standalone';
$_LANG['admin.home.index.widgets.migration_widget.last_run']        = 'Migration #:id · :status';
$_LANG['admin.home.index.widgets.migration_widget.last_run_counts'] = ':done migrated, :failed failed, :skipped skipped';
$_LANG['admin.home.index.widgets.migration_widget.backups_until']   = 'Backups kept until :date';
$_LANG['admin.home.index.widgets.migration_widget.open']            = 'Open migration';




$_LANG['admin.migration.title']                 = 'Legacy module migration';
$_LANG['admin.migration.none_found']            = 'No legacy module of an earlier version of this plugin was found on this installation.';
$_LANG['admin.migration.card_products']         = 'Products';
$_LANG['admin.migration.card_products_sub']     = ':hidden hidden, :retired retired';
$_LANG['admin.migration.card_services']         = 'Active services';
$_LANG['admin.migration.card_orders']           = 'SSL orders';
$_LANG['admin.migration.card_subscriptions']    = 'Subscriptions';
$_LANG['admin.migration.card_autoinstall']      = 'AutoInstall (cPanel)';
$_LANG['admin.migration.card_queue_open']       = ':n open tasks';
$_LANG['admin.migration.card_unconfigured']     = 'Not configured';
$_LANG['admin.migration.card_unconfigured_sub'] = ':pre pre-ordered at the vendor, :unpaid unpaid';
$_LANG['admin.migration.support_full']          = 'Migration supported.';
$_LANG['admin.migration.support_partial']       = 'Migration supported with limits.';
$_LANG['admin.migration.support_unsupported']   = 'This legacy version cannot be migrated.';
$_LANG['admin.migration.files_missing']         = 'The legacy module files are no longer on the server (data only): a rollback restores the data but not a working legacy module.';
$_LANG['admin.migration.unsupported_found']     = 'Product types this module does not support (their certificates are kept as records):';
$_LANG['admin.migration.other_modules']         = 'Other SSL modules present (not touched):';
$_LANG['admin.migration.choice_current']        = 'Decision from the setup wizard:';
$_LANG['admin.migration.choice_migrate']        = 'migrate';
$_LANG['admin.migration.choice_skip']           = 'install standalone (skip)';
$_LANG['admin.migration.choice_none']           = 'none yet';
$_LANG['admin.migration.btn_report']            = 'Download dry-run report (CSV)';
$_LANG['admin.migration.btn_start']             = 'Start migration';
$_LANG['admin.migration.btn_skip']              = 'Skip (keep standalone)';
$_LANG['admin.migration.credentials_already_set'] = 'API credentials: this module has its own.';
$_LANG['admin.migration.credentials_available']   = 'API credentials: will be copied from the legacy module if still empty when the migration starts.';
$_LANG['admin.migration.credentials_missing']     = 'API credentials: none in this module nor in the legacy module; enter them in Settings before migrating.';
$_LANG['admin.migration.start_defaults']        = 'Start migration: backup tables first; AutoInstall private keys are fetched from cPanel; the legacy addon is deactivated after the switch; legacy log tables are included in the backup.';
$_LANG['admin.migration.btn_start_nokeys']      = 'Start without fetching cPanel keys';
$_LANG['admin.migration.btn_start_keeplegacy']  = 'Start and keep the legacy addon active';
$_LANG['admin.migration.confirm_start']         = 'Start the migration now? Before it changes anything, the module itself saves a copy of everything it will change: products, orders and settings. You do not need to make a backup yourself; for 14 days you can roll back with one click, as long as nothing new was ordered or renewed on this module. Do not configure SSL services while it runs.';
$_LANG['admin.migration.unsupported_version_hint'] = 'Update the legacy module to its latest version and reload this page, or keep it as a standalone module.';
$_LANG['admin.migration.run_title']             = 'Migration #:id (:source)';
$_LANG['admin.migration.run_stale']             = 'No progress for more than 10 minutes. The run continues while this page stays open; or roll it back.';
$_LANG['admin.migration.verify_result']         = 'Check after the migration: :checked migrated services checked (:active of them certificates in progress, with complete order data), :left legacy order rows left.';
$_LANG['admin.migration.exceptions']            = ':n services or products not migrated (with the reason)';
$_LANG['admin.migration.col_object']            = 'Object';
$_LANG['admin.migration.col_status']            = 'Status';
$_LANG['admin.migration.col_reason']            = 'Reason';
$_LANG['admin.migration.cron_title']            = 'Cron jobs';
$_LANG['admin.migration.legacy_deactivated']    = 'Legacy addon deactivated: :result';
$_LANG['admin.migration.yes']                   = 'yes';
$_LANG['admin.migration.no']                    = 'no (deactivate it manually under Setup > Addon Modules)';
$_LANG['admin.migration.btn_log']               = 'Download migration log (CSV)';
$_LANG['admin.migration.backups_until']         = 'Backups kept until :date';
$_LANG['admin.migration.backups_deleted']       = 'Backups deleted; rollback no longer possible.';
$_LANG['admin.migration.btn_extend']            = 'Keep backups 14 more days';
$_LANG['admin.migration.btn_delete_backups']    = 'Delete backups now';
$_LANG['admin.migration.btn_rollback']          = 'Roll back this migration';
$_LANG['admin.migration.confirm_delete']        = 'Delete the backup tables? A rollback is no longer possible afterwards.';
$_LANG['admin.migration.confirm_rollback']      = 'Roll back? Products, orders and settings are restored from the backups and the legacy addon is reactivated.';
$_LANG['admin.migration.rollback_sold'] = 'A rollback is no longer possible: since the migration this module has taken new orders (:orders) and renewals (:renewals), and the legacy module would not know these paid certificates.';
$_LANG['admin.migration.runner_done']           = 'migrated';
$_LANG['admin.migration.runner_skipped']        = 'skipped';
$_LANG['admin.migration.runner_failed']         = 'failed';
$_LANG['admin.migration.runner_pending']        = 'pending';
$_LANG['admin.migration.runner_keep_open']      = 'Running. Keep this page open until it finishes.';
$_LANG['admin.migration.runner_finished']       = 'Finished.';
$_LANG['admin.migration.runner_reload']         = 'Reload to see the result';
$_LANG['admin.migration.state_preparing']       = 'Preparing (backups)';
$_LANG['admin.migration.state_running']         = 'Migrating services';
$_LANG['admin.migration.state_switching']       = 'Switching products and orders';
$_LANG['admin.migration.state_completed']       = 'Completed';
$_LANG['admin.migration.state_failed']          = 'Failed';
$_LANG['admin.migration.state_rolled_back']     = 'Rolled back';

$_LANG['admin.breadcrumbs.Configuration']       = 'Module Installation';
$_LANG['admin.menu.configuration']              = 'Module Installation';
$_LANG['admin.breadcrumbs.Configuration_step1'] = 'Step 1';
$_LANG['admin.breadcrumbs.Configuration_step2'] = 'Step 2';
$_LANG['admin.breadcrumbs.Configuration_step3'] = 'Step 3';
$_LANG['admin.breadcrumbs.Configuration_step4'] = 'Step 4';
$_LANG['admin.breadcrumbs.Configuration_step5'] = 'Step 5';
$_LANG['admin.breadcrumbs.Configuration_step6'] = 'Step 6';
$_LANG['admin.breadcrumbs.Configuration_step7'] = 'Step 7';

$_LANG['instalation.wizard.installation_steps']  = 'Installation steps';
$_LANG['instalation.wizard.module_installation'] = 'Module Installation';
$_LANG['instalation.wizard.step_of']             = 'Step %d of %d';
$_LANG['instalation.wizard.step1_name']          = 'Welcome';
$_LANG['instalation.wizard.step1_desc']          = 'Introduction';
$_LANG['instalation.wizard.step2_name']          = 'Compatibility check';
$_LANG['instalation.wizard.step2_desc']          = 'System requirements';
$_LANG['instalation.wizard.step3_name']          = 'Legacy modules';
$_LANG['instalation.wizard.step3_desc']          = 'Migrate existing data';
$_LANG['instalation.wizard.step4_name']          = 'API connection';
$_LANG['instalation.wizard.step4_desc']          = 'Credentials';
$_LANG['instalation.wizard.step5_name']          = 'Choose products';
$_LANG['instalation.wizard.step5_desc']          = 'Import catalog';
$_LANG['instalation.wizard.step6_name']          = 'Finalization';
$_LANG['instalation.wizard.step6_desc']          = 'Review & finish';

$_LANG['admin.configuration.content.step1.feature1_title'] = 'Import products';
$_LANG['admin.configuration.content.step1.feature1_desc']  = 'Bulk-create SSL products';
$_LANG['admin.configuration.content.step1.feature2_title'] = 'Auto pricing';
$_LANG['admin.configuration.content.step1.feature2_desc']  = 'Sync with vendor prices';
$_LANG['admin.configuration.content.step1.feature3_title'] = 'Automated issuance';
$_LANG['admin.configuration.content.step1.feature3_desc']  = 'Orders processed via API';

$_LANG['admin.configuration.content.step1.step1_title']   = 'STEP 1. Welcome';
$_LANG['admin.configuration.content.step1.first_p']       = 'Thank you for installing the <b>:moduleName</b>!';
$_LANG['admin.configuration.content.step1.second_p']      = 'This add-on will assist you in importing products such as SSL certificates and other security offerings into your WHMCS. All you need is an account, and you can start selling these products.';
$_LANG['admin.configuration.content.step1.third_p']       = 'Click the <b>"Next"</b> button so we can check whether your WHMCS installation is compatible.';
$_LANG['admin.configuration.content.step1.next_step_btn'] = 'Next step';

$_LANG['admin.configuration.content.step2.step2_title']                 = 'STEP 2. System Compatibility Check';
$_LANG['admin.configuration.content.step2.intro_passed']    = 'Your server meets the requirements. Warnings do not block the installation, but should be fixed.';
$_LANG['admin.configuration.content.step2.intro_failed']    = 'Some requirements are not met. Fix the failed items and reload this page to continue.';
$_LANG['admin.configuration.content.step2.col_check']       = 'Check';
$_LANG['admin.configuration.content.step2.col_required']    = 'Required';
$_LANG['admin.configuration.content.step2.col_found']       = 'Found';
$_LANG['admin.configuration.content.step2.col_status']      = 'Status';
$_LANG['admin.configuration.content.step2.status_passed']   = 'Passed';
$_LANG['admin.configuration.content.step2.status_failed']   = 'Failed';
$_LANG['admin.configuration.content.step2.status_warning']  = 'Warning';
$_LANG['admin.configuration.content.step2.check_php']       = 'PHP version';
$_LANG['admin.configuration.content.step2.hint_php']        = 'Upgrade PHP for WHMCS. The PHP version used by the cron jobs must meet the requirement too.';
$_LANG['admin.configuration.content.step2.check_whmcs']     = 'WHMCS version';
$_LANG['admin.configuration.content.step2.hint_whmcs']      = 'Upgrade WHMCS to a supported version.';
$_LANG['admin.configuration.content.step2.check_ext_curl']      = 'PHP extension: cURL';
$_LANG['admin.configuration.content.step2.hint_ext_curl']       = 'Needed for all API requests. Install or enable php-curl.';
$_LANG['admin.configuration.content.step2.check_ext_openssl']   = 'PHP extension: OpenSSL';
$_LANG['admin.configuration.content.step2.hint_ext_openssl']    = 'Needed to generate CSRs and private keys. Install or enable php-openssl.';
$_LANG['admin.configuration.content.step2.check_ext_json']      = 'PHP extension: JSON';
$_LANG['admin.configuration.content.step2.hint_ext_json']       = 'Needed for API requests. Install or enable php-json.';
$_LANG['admin.configuration.content.step2.check_ext_mbstring']  = 'PHP extension: mbstring';
$_LANG['admin.configuration.content.step2.hint_ext_mbstring']   = 'Install or enable php-mbstring.';
$_LANG['admin.configuration.content.step2.check_ext_pdo_mysql'] = 'PHP extension: PDO MySQL';
$_LANG['admin.configuration.content.step2.hint_ext_pdo_mysql']  = 'Install or enable php-mysql (pdo_mysql).';
$_LANG['admin.configuration.content.step2.check_storage']   = 'Storage folders';
$_LANG['admin.configuration.content.step2.check_gateway']   = '%%VENDOR%% API connection';
$_LANG['admin.configuration.content.step2.hint_gateway']    = 'The server could not reach :subject over HTTPS. Allow outgoing HTTPS (port 443) to this address; the API connection is tested again in step 4.';
$_LANG['admin.configuration.content.step2.next_step_btn']               = 'Next step';

$_LANG['admin.configuration.content.step3.step3_title']   = 'STEP 3. Legacy modules found';
$_LANG['admin.configuration.content.step3.intro_one']     = 'An earlier :modules module is installed on this WHMCS. Its products, orders, subscriptions and AutoInstall certificates can be moved to this module so that renewals, reissues and e-mails continue to work here.';
$_LANG['admin.configuration.content.step3.intro_many']    = 'Earlier :modules modules are installed on this WHMCS. Their products, orders, subscriptions and AutoInstall certificates can be moved to this module so that renewals, reissues and e-mails continue to work here. Choose per module:';
$_LANG['admin.configuration.content.step3.and']           = 'and';
$_LANG['admin.configuration.content.step3.version_unknown'] = 'version unknown';
$_LANG['admin.configuration.content.step3.support_full']    = 'Migration supported';
$_LANG['admin.configuration.content.step3.support_partial'] = 'Migration supported (partially)';
$_LANG['admin.configuration.content.step3.support_unsupported'] = 'Version too old';
$_LANG['admin.configuration.content.step3.fact_products']   = ':n products';
$_LANG['admin.configuration.content.step3.fact_services']   = ':active active services (:total in total)';
$_LANG['admin.configuration.content.step3.fact_orders']     = ':n SSL orders, :unconfigured not configured yet, :unpaid unpaid';
$_LANG['admin.configuration.content.step3.fact_subscriptions'] = ':acme ACME and :ais AutoInstall SSL subscriptions, :autoinstall certificates installed via cPanel';
$_LANG['admin.configuration.content.step3.unsupported_hint'] = 'Update the legacy module to its latest version first, then run the migration from the Migration page, or install this module as a new standalone module.';
$_LANG['admin.configuration.content.step3.runs_later']      = 'Nothing is changed yet. The migration has its own step in this wizard, after your API credentials are in place and the products are chosen.';
$_LANG['admin.configuration.content.step3.next_step_btn'] = 'Next step';

//$_LANG['admin.configuration.content.step3.step3_title']   = 'STEP 4. Vendor selection';
//$_LANG['admin.configuration.content.step3.next_step_btn'] = 'Next step';

$_LANG['admin.configuration.content.step4.step4_title']   = 'STEP 4. Connected to API';
$_LANG['admin.configuration.content.step4.next_step_btn'] = 'Next step';
$_LANG['admin.configuration.content.step4.credentials_prefilled'] = 'API credentials were copied from the :modules module. Test the connection and save, or replace them.';

$_LANG['admin.configuration.content.step5.step5_title']   = 'STEP 5. Choose Products';
$_LANG['admin.configuration.content.step5.next_step_btn'] = 'Next step';

$_LANG['admin.configuration.content.step6.step6_title'] = 'STEP 6. Finalization';
$_LANG['admin.configuration.content.step6.finalize']    = 'Finalize';


$_LANG['admin.configuration.shared.providers.finalize_provider.successFinalize']                = 'The configuration has been saved successfully';
$_LANG['admin.settings.index.forms.settings_form.next_step']                                    = 'Next Step';
$_LANG['admin.settings.index.providers.settings_provider.successAPI']                           = 'The API configuration has been saved successfully';

$_LANG['admin.configuration.shared.forms.finalize_form.finalize'] = 'Finalize';

$_LANG['admin.configuration.content.step6.title_list'] = 'Next steps';
$_LANG['admin.configuration.content.step6.item_list1'] = '1. Please visit <b>Pricing</b> section to enable products you wish to start reselling';
$_LANG['admin.configuration.content.step6.item_list2'] = '2. Set up the <b>renewals</b> in Settings > SSL Certificates (Renewals) and Settings > Automated SSL (subscriptions)';

$_LANG['admin.configuration.content.step6.title_alert']    = '<b>Congratulations!</b> You have successfully finalized the module installation';
$_LANG['admin.configuration.content.step6.done_title'] = 'Congratulations!';
$_LANG['admin.configuration.content.step6.done_text'] = 'The module is set up and ready. Click Finalize to finish.';
$_LANG['admin.configuration.content.step6.step6_api']      = '<b>API Configuration</b> completed and operating';
$_LANG['admin.configuration.content.step6.step6_products'] = '<b>%s Products imported</b> and ready to final setup';


//===[Dashboard]========================================================================================================

$_LANG['admin.breadcrumbs.Home'] = 'Dashboard';
//update
//overview


//reporting
$_LANG['admin.home.index.modals.reporting_modal.sendReport']    = 'Send Report';
$_LANG['admin.home.index.forms.reporting_form.sendTo'] = 'Sent To';
$_LANG['admin.home.index.forms.reporting_form.sendTo_description'] = 'The report is e-mailed to this support address. Replies go to your administrator e-mail.';
$_LANG['admin.home.index.providers.reporting_provider.reportSent'] = 'The report was sent to :address. Support replies to your administrator e-mail.';
$_LANG['admin.home.index.forms.reporting_form.whmcsUrl']        = 'WHMCS URL';
$_LANG['admin.home.index.forms.reporting_form.moduleVersion']   = 'Module Version';
$_LANG['admin.home.index.forms.reporting_form.tssPartnerId']    = 'TheSSLSTORE Partner ID';
$_LANG['admin.home.index.forms.reporting_form.ggsPartnerId']    = 'GoGetSSL Partner ID';
$_LANG['admin.home.index.forms.reporting_form.phpVersion']      = 'PHP Version';
$_LANG['admin.home.index.forms.reporting_form.productionMode']  = 'Production Mode';
$_LANG['admin.home.index.forms.reporting_form.cronStatus']      = 'CRON Status';
$_LANG['admin.home.index.forms.reporting_form.fromDate']        = 'From Date';
$_LANG['admin.home.index.forms.reporting_form.toDate']          = 'To Date';
$_LANG['admin.home.index.forms.reporting_form.noModifiedFiles'] = 'Congratulations! No modified files';
$_LANG['admin.home.index.forms.reporting_form.modifiedFile']    = 'Attention! We found 1 modified file';
$_LANG['admin.home.index.forms.reporting_form.modifiedFiles']   = 'Attention! We found :modifiedCount modified files';

$_LANG['admin.home.index.forms.reporting_form.issueDate']           = 'Issue Date';
$_LANG['admin.home.index.forms.reporting_form.modifiedModuleFiles'] = 'Modified Module Files';
$_LANG['admin.home.index.forms.reporting_form.issueDetails']        = 'Issue Details';


$_LANG['admin.home.index.forms.reporting_form.send']     = 'Send';
$_LANG['admin.home.index.forms.reporting_form.download'] = 'Download Log File';
$_LANG['admin.home.index.forms.reporting_form.cancel']   = 'Cancel';

$_LANG['admin.home.index.providers.reporting_provider.logDownloadedSuccessfully'] = 'Success';

$_LANG['admin.home.index.forms.reporting_form.send_success'] = 'Your activity log was successfully dispatched to our team! We will reach out to you shortly with more information regarding your issue.';


//system check


//Announcements

//manager

//support


//assistance


//systemcheck

//===[Statistics]=======================================================================================================

$_LANG['admin.breadcrumbs.Statistics']                               = 'Statistics';
$_LANG['admin.statistics.index.statistics_container.statisticsInfo'] = 'Income figures are calculated from paid WHMCS invoices of the products managed by this module. The charts cover the last six months (total income) and the five best-selling products; the tables list the most profitable resellers and the latest invoices.';
$_LANG['admin.statistics.index.widgets.total_income_widget.title']   = 'Total Income';
$_LANG['admin.statistics.index.widgets.product_income_widget.title'] = 'Product Income (Top 5)';
$_LANG['admin.statistics.index.widgets.expiring_certificates_widget.title'] = 'Expiring Certificates';
$_LANG['admin.statistics.index.widgets.orders_by_status_widget.title'] = 'Orders by Status';
$_LANG['admin.statistics.index.widgets.revenue_by_provider_widget.title'] = 'Revenue by SSL Brand (Last 6 Months)';
$_LANG['admin.statistics.index.graphs.expiring_certificates_graph.expired'] = 'Expired';
$_LANG['admin.statistics.index.graphs.expiring_certificates_graph.days30'] = 'Next 30 days';
$_LANG['admin.statistics.index.graphs.expiring_certificates_graph.days60'] = '31-60 days';
$_LANG['admin.statistics.index.graphs.expiring_certificates_graph.days90'] = '61-90 days';
$_LANG['admin.statistics.index.graphs.expiring_certificates_graph.certificates'] = 'Active certificates';
$_LANG['admin.statistics.index.widgets.resellers_widget.title']      = 'Most Profitable Resellers';
$_LANG['admin.statistics.index.widgets.invoices_widget.title']       = 'Latest Invoices';

$_LANG['admin.statistics.index.graphs.total_income_graph.IncomeGraphSetTitle'] = 'Income :currencySymbol (Last Six Months)';

$_LANG['admin.statistics.index.widgets.resellers_widget.clientId'] = 'ID';
$_LANG['admin.statistics.index.widgets.resellers_widget.client']   = 'Client';
$_LANG['admin.statistics.index.widgets.resellers_widget.paid']     = 'Paid';

$_LANG['admin.statistics.index.widgets.invoices_widget.invoiceId'] = 'ID';
$_LANG['admin.statistics.index.widgets.invoices_widget.client']    = 'Client';
$_LANG['admin.statistics.index.widgets.invoices_widget.status']    = 'Status';
$_LANG['admin.statistics.index.widgets.invoices_widget.amount']    = 'Amount';
$_LANG['admin.statistics.index.widgets.invoices_widget.date']      = 'Date';


//===[Import]===========================================================================================================
$_LANG['admin.breadcrumbs.Import']                   = 'Import';
$_LANG['admin.import.index.import_container.single'] = 'Single Order';
$_LANG['admin.import.index.import_container.csv']    = 'From CSV';
$_LANG['admin.import.about_title']  = 'What you will find here';
$_LANG['admin.import.about_intro']  = 'Bring certificates that were ordered outside WHMCS into WHMCS. Each order becomes a service of the client you choose and stays linked to its certificate.';
$_LANG['admin.import.about_single'] = 'Single order: enter the order ID, pick the client and the payment method, and import it.';
$_LANG['admin.import.about_csv']    = 'From CSV: download the template, add one row per order, and upload the file to import many orders at once.';
$_LANG['admin.import.about_service'] = 'Enter a Service ID to attach the order to an existing service instead of creating a new one.';


$_LANG['admin.import.index.forms.import_form.remoteOrderId']       = 'Order ID';
$_LANG['admin.import.index.forms.import_form.clientId']            = 'Client';
$_LANG['admin.import.index.forms.import_form.payMethod']           = 'Payment Method';
$_LANG['admin.import.index.forms.import_form.vendor']              = 'Provider';
$_LANG['admin.import.index.forms.import_form.generateInvoice']     = 'Generate Invoice';
$_LANG['admin.import.index.forms.import_form.import']              = 'Import';
$_LANG['admin.import.index.forms.import_form.create_success']      = 'Import completed successfully';
$_LANG['admin.import.index.forms.import_form.productImportErrors'] = 'Errors occurred during import, please check logs for details.';

$_LANG['admin.import.index.forms.import_form_csv.csv']                 = 'CSV';
$_LANG['admin.import.index.forms.import_form_csv.vendor']              = 'Provider';
$_LANG['admin.import.index.forms.import_form_csv.generateInvoice']     = 'Generate Invoice';
$_LANG['admin.import.index.forms.import_form_csv.import']              = 'Import';
$_LANG['admin.import.index.forms.import_form_csv.create_success']      = 'Import completed successfully';
$_LANG['admin.import.index.forms.import_form_csv.productImportErrors'] = 'Errors occurred during import, please check logs for details.';

$_LANG['admin.import.index.forms.template_download_form.download']        = 'Download CSV Template';
$_LANG['admin.import.index.providers.template_download_provider.success'] = 'Success';


//===[Reports]==========================================================================================================

$_LANG['admin.breadcrumbs.Reports'] = 'Reports';

//tabs
$_LANG['admin.reports.index.reports_container.reportsInfo'] = 'Reports are based on WHMCS invoices of the products managed by this module. Renewal Report lists certificates by expiry date, Datewise Sales Report shows sales for a chosen period, and Profit & Loss Report compares sales with the vendor cost. Profit is shown only for orders where the vendor price is known.';
$_LANG['admin.reports.index.reports_container.renewalReport']       = 'Renewal Report';
$_LANG['admin.reports.index.reports_container.datewiseSalesReport'] = 'Datewise Sales Report';
$_LANG['admin.reports.index.reports_container.profitLossReport']    = 'Profit & Loss Report';

//renewal datatable
$_LANG['admin.reports.index.data_tables.renewal.array_data_provider.data_table.date']           = 'Date';
$_LANG['admin.reports.index.data_tables.renewal.array_data_provider.data_table.storeId']        = 'Store ID';
$_LANG['admin.reports.index.data_tables.renewal.array_data_provider.data_table.clientDetails']  = 'Client Details';
$_LANG['admin.reports.index.data_tables.renewal.array_data_provider.data_table.productDetails'] = 'Product Details';
$_LANG['admin.reports.index.data_tables.renewal.array_data_provider.data_table.type']           = 'Type';
$_LANG['admin.reports.index.data_tables.renewal.array_data_provider.data_table.brand']          = 'Brand';
$_LANG['admin.reports.index.data_tables.renewal.array_data_provider.data_table.status']         = 'Status';
$_LANG['admin.reports.index.data_tables.renewal.array_data_provider.data_table.issueDate']      = 'Issue Date';
$_LANG['admin.reports.index.data_tables.renewal.array_data_provider.data_table.expirationDate'] = 'Expiration Date';
//renewal datatable filters
$_LANG['admin.reports.index.data_tables.renewal.forms.filter_form.renewalPeriod']   = 'Selection';
$_LANG['admin.reports.index.data_tables.renewal.providers.filter_provider.all']     = 'All';
$_LANG['admin.reports.index.data_tables.renewal.providers.filter_provider.last30']  = 'Expired in 30-days';
$_LANG['admin.reports.index.data_tables.renewal.providers.filter_provider.last60']  = 'Expired in 60-days';
$_LANG['admin.reports.index.data_tables.renewal.providers.filter_provider.last90']  = 'Expired in 90-days';
$_LANG['admin.reports.index.data_tables.renewal.providers.filter_provider.lastAll'] = 'All Expired';
$_LANG['admin.reports.index.data_tables.renewal.providers.filter_provider.next30']  = 'Expires in 30-days';
$_LANG['admin.reports.index.data_tables.renewal.providers.filter_provider.next60']  = 'Expires in 60-days';
$_LANG['admin.reports.index.data_tables.renewal.providers.filter_provider.next90']  = 'Expires in 90-days';
$_LANG['admin.reports.index.data_tables.renewal.providers.filter_provider.nextAll'] = 'All upcoming expirations';
$_LANG['admin.reports.index.data_tables.renewal.forms.filter_form.search']          = 'Search';
//download button
$_LANG['admin.reports.index.data_tables.renewal.forms.download_form.downloadCsv']                     = 'Export to CSV';
$_LANG['admin.reports.index.data_tables.renewal.providers.download_provider.csvExportedSuccessfully'] = 'Successfully exported';

//Datewise Sales datatable
$_LANG['admin.reports.index.data_tables.datewise_sales.array_data_provider.data_table.date']           = 'Date';
$_LANG['admin.reports.index.data_tables.datewise_sales.array_data_provider.data_table.storeId']        = 'Store ID';
$_LANG['admin.reports.index.data_tables.datewise_sales.array_data_provider.data_table.clientDetails']  = 'Client Details';
$_LANG['admin.reports.index.data_tables.datewise_sales.array_data_provider.data_table.productDetails'] = 'Product Details';
$_LANG['admin.reports.index.data_tables.datewise_sales.array_data_provider.data_table.type']           = 'Type';
$_LANG['admin.reports.index.data_tables.datewise_sales.array_data_provider.data_table.brand']          = 'Brand';
$_LANG['admin.reports.index.data_tables.datewise_sales.array_data_provider.data_table.status']         = 'Status';
$_LANG['admin.reports.index.data_tables.datewise_sales.array_data_provider.data_table.salesAmount']    = 'Sales Amt';
$_LANG['admin.reports.index.data_tables.datewise_sales.array_data_provider.data_table.cost']           = 'Cost';
$_LANG['admin.reports.index.data_tables.datewise_sales.array_data_provider.data_table.payment']        = 'Payment';
$_LANG['admin.reports.index.data_tables.datewise_sales.array_data_provider.data_table.paymentStatus']  = 'Payment Status';
//Datewise Sales datatable filters
$_LANG['admin.reports.index.data_tables.datewise_sales.forms.filter_form.fromDate']          = 'From Date';
$_LANG['admin.reports.index.data_tables.datewise_sales.forms.filter_form.toDate']            = 'To Date';
$_LANG['admin.reports.index.data_tables.datewise_sales.forms.filter_form.brand']             = 'Brand';
$_LANG['admin.reports.index.data_tables.datewise_sales.forms.filter_form.productId']         = 'Product Name';
$_LANG['admin.reports.index.data_tables.datewise_sales.forms.filter_form.sslStatus']         = 'SSL Status';
$_LANG['admin.reports.index.data_tables.datewise_sales.forms.filter_form.vendorOrderId']     = 'Vendor Order ID';
$_LANG['admin.reports.index.data_tables.datewise_sales.providers.filter_provider.all']       = 'All';
$_LANG['admin.reports.index.data_tables.datewise_sales.providers.filter_provider.active']    = 'Active';
$_LANG['admin.reports.index.data_tables.datewise_sales.providers.filter_provider.pending']   = 'Pending';
$_LANG['admin.reports.index.data_tables.datewise_sales.providers.filter_provider.expired']   = 'Expired';
$_LANG['admin.reports.index.data_tables.datewise_sales.providers.filter_provider.cancelled'] = 'Cancelled';
$_LANG['admin.reports.index.data_tables.datewise_sales.forms.filter_form.search']            = 'Search';
$_LANG['admin.reports.index.data_tables.datewise_sales.forms.filter_form.advancedSearch']    = 'Advanced Search';
$_LANG['admin.reports.index.data_tables.datewise_sales.forms.filter_form.basicSearch']       = 'Simple Search';
//download button
$_LANG['admin.reports.index.data_tables.datewise_sales.forms.download_form.downloadCsv']                     = 'Export to CSV';
$_LANG['admin.reports.index.data_tables.datewise_sales.providers.download_provider.csvExportedSuccessfully'] = 'Successfully exported';
//header
$_LANG['admin.reports.index.data_tables.datewise_sales.widgets.header.paid']    = 'Paid:';
$_LANG['admin.reports.index.data_tables.datewise_sales.widgets.header.unpaid']  = 'Unpaid:';
$_LANG['admin.reports.index.data_tables.datewise_sales.widgets.header.overdue'] = 'Overdue:';


//ProfitLoss Datatable
$_LANG['admin.reports.index.data_tables.profit_loss.array_data_provider.data_table.date']           = 'Date';
$_LANG['admin.reports.index.data_tables.profit_loss.array_data_provider.data_table.storeId']        = 'Store ID';
$_LANG['admin.reports.index.data_tables.profit_loss.array_data_provider.data_table.clientDetails']  = 'Client Details';
$_LANG['admin.reports.index.data_tables.profit_loss.array_data_provider.data_table.productDetails'] = 'Product Details';
$_LANG['admin.reports.index.data_tables.profit_loss.array_data_provider.data_table.type']           = 'Type';
$_LANG['admin.reports.index.data_tables.profit_loss.array_data_provider.data_table.brand']          = 'Brand';
$_LANG['admin.reports.index.data_tables.profit_loss.array_data_provider.data_table.status']         = 'Status';
$_LANG['admin.reports.index.data_tables.profit_loss.array_data_provider.data_table.salesAmount']    = 'Sales Amt';
$_LANG['admin.reports.index.data_tables.profit_loss.array_data_provider.data_table.cost']           = 'Cost';
$_LANG['admin.reports.index.data_tables.profit_loss.array_data_provider.data_table.grossProfit']    = 'Gross Profit';
$_LANG['admin.reports.index.data_tables.profit_loss.array_data_provider.data_table.payment']        = 'Payment';
$_LANG['admin.reports.index.data_tables.profit_loss.array_data_provider.data_table.paymentStatus']  = 'Payment Status';
//ProfitLoss Datatable filters
$_LANG['admin.reports.index.data_tables.profit_loss.forms.filter_form.fromDate'] = 'From Date';
$_LANG['admin.reports.index.data_tables.profit_loss.forms.filter_form.toDate']   = 'To Date';
$_LANG['admin.reports.index.data_tables.profit_loss.forms.filter_form.search']   = 'Search';
//download button
$_LANG['admin.reports.index.data_tables.profit_loss.forms.download_form.downloadCsv']                     = 'Export to CSV';
$_LANG['admin.reports.index.data_tables.profit_loss.providers.download_provider.csvExportedSuccessfully'] = 'Successfully exported';
//header
$_LANG['admin.reports.index.data_tables.profit_loss.widgets.header.paid']             = 'Paid:';
$_LANG['admin.reports.index.data_tables.profit_loss.widgets.header.totalGrossProfit'] = 'Total Gross Profit:';
$_LANG['admin.reports.index.data_tables.profit_loss.widgets.header.certificateCount'] = 'No. of certificate issued:';

//shared

$_LANG['admin.reports.index.data_tables.shared.records_provider.country'] = 'Country:';
$_LANG['admin.reports.index.data_tables.shared.records_provider.domain']  = 'Domain:';

//===[Settings]=========================================================================================================

$_LANG['admin.breadcrumbs.Settings'] = 'Settings';
//sidebar

$_LANG['admin.settings.index.widgets.sidebar.title']           = 'Settings';
$_LANG['admin.settings.index.widgets.sidebar.apiSettings']     = 'API Settings';
$_LANG['admin.settings.index.widgets.sidebar.sslSettings']     = 'SSL Certificates';
$_LANG['admin.settings.index.widgets.sidebar.financeSettings'] = 'Finance Settings';
$_LANG['admin.settings.index.widgets.sidebar.cronSettings']    = 'CRON Settings';


//api settings

$_LANG['admin.settings.index.widgets.api_settings_widget.title']               = 'API Settings';
$_LANG['admin.settings.index.forms.api_settings_form.tss']                     = 'The SSL STORE API Settings';
$_LANG['admin.settings.index.forms.api_settings_form.ggs']                     = 'GoGetSSL API Settings';
$_LANG['admin.settings.index.forms.api_settings_form.tssLivePartnerCode']      = 'Live Partner Code';
$_LANG['admin.settings.index.forms.api_settings_form.tssLiveAuthToken']        = 'Live Auth Token (leave empty to keep the saved one)';
$_LANG['admin.settings.index.forms.api_settings_form.ggsLivePartnerCode']      = 'Partner Code';
$_LANG['admin.settings.index.forms.api_settings_form.ggsLiveAuthToken']        = 'Auth Token (leave empty to keep the saved one)';
$_LANG['admin.settings.index.forms.api_settings_form.tssTestPartnerCode']      = 'Sandbox Partner Code';
$_LANG['admin.settings.index.forms.api_settings_form.tssTestAuthToken']        = 'Sandbox Auth Token (leave empty to keep the saved one)';
$_LANG['admin.settings.index.forms.api_settings_form.OperationMode']           = 'Operation Mode';
$_LANG['admin.settings.index.forms.api_settings_form.save']                    = 'Save';
$_LANG['admin.settings.index.forms.api_settings_form.next_step']               = 'Next Step';
$_LANG['admin.settings.index.forms.api_settings_form.testConnection']          = 'Test Connection';
$_LANG['admin.settings.index.forms.api_settings_form.update_success']          = 'Settings updated successfully';
$_LANG['admin.settings.index.forms.api_settings_form.testconnection_success']  = 'Successfully connected';
$_LANG['admin.settings.index.providers.api_settings_provider.connectionError'] = 'Connection Error';
$_LANG['admin.settings.index.providers.api_settings_provider.testUnsaved'] = 'Nothing is saved yet: click Save changes to store the settings.';
$_LANG['admin.settings.index.providers.api_settings_provider.apiConnected'] = 'connected';
$_LANG['admin.settings.index.providers.api_settings_provider.apiFailed'] = 'connection failed, check the partner code and auth token';
$_LANG['admin.settings.index.providers.api_settings_provider.apiSandbox'] = 'sandbox';
$_LANG['admin.settings.index.providers.api_settings_provider.savedAPI'] = 'Settings saved.';
$_LANG['admin.settings.index.providers.api_settings_provider.notSavedAPI'] = 'Nothing was saved: correct the account that failed and save again.';
$_LANG['admin.settings.index.providers.api_settings_provider.successAPI']      = 'The connection was successful';


//ssl settings
//validation
$_LANG['admin.settings.index.widgets.ssl_settings_widget.title']                            = 'SSL Certificates';
$_LANG['admin.settings.index.forms.ssl_settings_form.sslValidation']                        = 'SSL Validation';
$_LANG['admin.settings.index.forms.ssl_settings_form.disableEmailValidation']               = 'Disable Email Validation';
$_LANG['admin.settings.index.forms.ssl_settings_form.disableEmailValidation_description']   = 'No Email validation will be available for all SSL certificates, only HTTP/DNS';
$_LANG['admin.settings.index.forms.ssl_settings_form.autoDetailsForDvOrders']               = 'Auto Admin/Tech Details For DV Orders';
$_LANG['admin.settings.index.forms.ssl_settings_form.autoDetailsForDvOrders_description']   = 'The module will use the Customer\'s Profile for Admin/Tech details';
$_LANG['admin.settings.index.forms.ssl_settings_form.wildcardDnsTimeoutMinutes']            = 'Wildcard DNS Validation Timeout (minutes)';
$_LANG['admin.settings.index.forms.ssl_settings_form.wildcardDnsTimeoutMinutes_description'] = 'AutoInstall (cPanel): if a wildcard certificate DNS validation is not completed within this many minutes, the system will automatically switch to Email validation and notify the client. Default: 65';
$_LANG['admin.settings.index.providers.ssl_settings_provider.wildcardDnsTimeoutMinutesInvalidValue'] = 'The value should be a whole number of minutes greater than 0';
$_LANG['admin.settings.index.forms.ssl_settings_form.cpanelTlsVerifyDisabled'] = 'Allow cPanel servers with a self-signed certificate';
$_LANG['admin.settings.index.forms.ssl_settings_form.cpanelTlsVerifyDisabled_description'] = 'AutoInstall connects to the WHM API of your cPanel servers with the server credentials saved in WHMCS (API token or password). Off (safer): it connects only to a server whose own WHM certificate is valid for its name; a server with a self-signed or expired certificate, or added to WHMCS by IP address, can not be reached and AutoInstall fails with a certificate error. On: such servers are reached too, but the credentials are no longer protected against a fake server. This is not about the certificates of your clients\' websites.';
$_LANG['admin.settings.index.forms.ssl_settings_form.cpanelTlsVerifyDisabledWarning'] = 'The certificates of your cPanel servers are not checked: AutoInstall sends the WHM API token or password saved in WHMCS even to a server that only pretends to be yours. Switch this off once every cPanel server has a valid certificate for its hostname.';
$_LANG['admin.settings.index.forms.ssl_settings_form.useFixedTechnicalDetails']             = 'Use Fixed Technical Details';
$_LANG['admin.settings.index.forms.ssl_settings_form.useFixedTechnicalDetails_description'] = '';
$_LANG['admin.settings.index.forms.ssl_settings_form.firstName']                            = 'First Name';
$_LANG['admin.settings.index.forms.ssl_settings_form.lastName']                             = 'Last Name';
$_LANG['admin.settings.index.forms.ssl_settings_form.companyName']                          = 'Organization Name';
$_LANG['admin.settings.index.forms.ssl_settings_form.jobTitle']                             = 'Job Title';
$_LANG['admin.settings.index.forms.ssl_settings_form.emailAddress']                         = 'Email Address';
$_LANG['admin.settings.index.forms.ssl_settings_form.address']                              = 'Address';
$_LANG['admin.settings.index.forms.ssl_settings_form.city']                                 = 'City';
$_LANG['admin.settings.index.forms.ssl_settings_form.zipCode']                              = 'Zip Code';
$_LANG['admin.settings.index.forms.ssl_settings_form.stateRegion']                          = 'State/Region';
$_LANG['admin.settings.index.forms.ssl_settings_form.postCode']                             = 'Postal Code';
$_LANG['admin.settings.index.forms.ssl_settings_form.country']                              = 'Country';
//validations
$_LANG['admin.settings.index.forms.firstName.customAttributes.useFixedTechnicalDetails']    = 'Use Fixed Technical Details';
$_LANG['admin.settings.index.forms.firstName.customValues.useFixedTechnicalDetails.1']      = 'Enabled';
$_LANG['admin.settings.index.forms.lastName.customAttributes.useFixedTechnicalDetails']     = 'Use Fixed Technical Details';
$_LANG['admin.settings.index.forms.lastName.customValues.useFixedTechnicalDetails.1']       = 'Enabled';
$_LANG['admin.settings.index.forms.companyName.customAttributes.useFixedTechnicalDetails']  = 'Use Fixed Technical Details';
$_LANG['admin.settings.index.forms.companyName.customValues.useFixedTechnicalDetails.1']    = 'Enabled';
$_LANG['admin.settings.index.forms.jobTitle.customAttributes.useFixedTechnicalDetails']     = 'Use Fixed Technical Details';
$_LANG['admin.settings.index.forms.jobTitle.customValues.useFixedTechnicalDetails.1']       = 'Enabled';
$_LANG['admin.settings.index.forms.emailAddress.customAttributes.useFixedTechnicalDetails'] = 'Use Fixed Technical Details';
$_LANG['admin.settings.index.forms.emailAddress.customValues.useFixedTechnicalDetails.1']   = 'Enabled';
$_LANG['admin.settings.index.forms.address.customAttributes.useFixedTechnicalDetails']      = 'Use Fixed Technical Details';
$_LANG['admin.settings.index.forms.address.customValues.useFixedTechnicalDetails.1']        = 'Enabled';
$_LANG['admin.settings.index.forms.city.customAttributes.useFixedTechnicalDetails']         = 'Use Fixed Technical Details';
$_LANG['admin.settings.index.forms.city.customValues.useFixedTechnicalDetails.1']           = 'Enabled';
$_LANG['admin.settings.index.forms.zipCode.customAttributes.useFixedTechnicalDetails']      = 'Use Fixed Technical Details';
$_LANG['admin.settings.index.forms.zipCode.customValues.useFixedTechnicalDetails.1']        = 'Enabled';
$_LANG['admin.settings.index.forms.stateRegion.customAttributes.useFixedTechnicalDetails']  = 'Use Fixed Technical Details';
$_LANG['admin.settings.index.forms.stateRegion.customValues.useFixedTechnicalDetails.1']    = 'Enabled';
$_LANG['admin.settings.index.forms.postCode.customAttributes.useFixedTechnicalDetails']     = 'Use Fixed Technical Details';
$_LANG['admin.settings.index.forms.postCode.customValues.useFixedTechnicalDetails.1']       = 'Enabled';
$_LANG['admin.settings.index.forms.country.customAttributes.useFixedTechnicalDetails']      = 'Use Fixed Technical Details';
$_LANG['admin.settings.index.forms.country.customValues.useFixedTechnicalDetails.1']        = 'Enabled';

//csr generator
$_LANG['admin.settings.index.forms.ssl_settings_form.csrGenerator']            = 'CSR Generator';
$_LANG['admin.settings.index.forms.ssl_settings_form.enableCsrGenerator']      = 'Enable CSR Generator';
$_LANG['admin.settings.index.forms.ssl_settings_form.useProfileDetailsForCsr'] = 'Use Profile Details For CSR';
$_LANG['admin.settings.index.forms.ssl_settings_form.defaultCsrCountry']       = 'Default CSR Country';
$_LANG['admin.settings.index.forms.ssl_settings_form.useProfileDetailsForCsr_description'] = 'On: the CSR generator in the client area starts filled in with the client\'s profile details (country, state, city, company and e-mail), the order\'s domain as the common name and "IT" as the department. The client can change every field before generating the CSR. Off: the form starts empty, with only the Default CSR Country selected.';
$_LANG['admin.settings.index.forms.ssl_settings_form.defaultCsrCountry_description'] = 'The country the client area CSR generator selects first while Use Profile Details For CSR is off (when it is on, the client\'s own country is used).';


$_LANG['admin.settings.index.forms.ssl_settings_form.renewals']                                                 = 'Renewals (Standard Billing)';
$_LANG['admin.settings.index.forms.ssl_settings_form.allOrders'] = 'All Orders';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringOrders']                                          = 'Recurring Orders';
$_LANG['admin.settings.index.forms.ssl_settings_form.oneTimeOrders']                                            = 'One-time Orders';
$_LANG['admin.settings.index.forms.ssl_settings_form.visibleRenewButtonBeforeExpiration']                       = 'Visible "Renew" Button Before Expiration';
$_LANG['admin.settings.index.forms.ssl_settings_form.visibleRenewButtonBeforeExpiration_description'] = 'Clients see a Renew button while the order is still running.';
$_LANG['admin.settings.index.forms.ssl_settings_form.visibleRenewButtonAfterExpiration']                        = 'Visible "Renew" Button After Expiration';
$_LANG['admin.settings.index.forms.ssl_settings_form.visibleRenewButtonAfterExpiration_description'] = 'Clients see a Renew button after the order has ended.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewOrderViaExistingOrder']                               = 'Renew Order Via Existing Order';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewalsWiki'] = 'For detailed descriptions of the renewal settings with examples, read our Wiki on GitHub.';
$_LANG['admin.settings.index.forms.ssl_settings_form.wikiLink'] = 'Open the Wiki';
$_LANG['admin.settings.index.forms.ssl_settings_form.additionalDaysForRenewalOrder']                            = 'Additional Days For Renewal Order (Sectigo)';
$_LANG['admin.settings.index.forms.ssl_settings_form.additionalDaysForRenewalOrder_description'] = 'Days of the old Sectigo certificate added to the renewed one (Sectigo allows up to 30). Not set: the days actually left, up to 30.';
$_LANG['admin.settings.index.forms.ssl_settings_form.autoReissueDaysBeforeExpire']                              = 'Auto Reissue Days Before Expiration';
$_LANG['admin.settings.index.forms.ssl_settings_form.autoReissueDaysBeforeExpire_description']                  = 'AutoInstall (cPanel) certificates are reissued automatically this many days before the certificate expires, as long as the subscription continues. 0 disables automatic reissue. Default: 7';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringCreateAutomaticRenewalInvoice']                   = 'Create Automatic Renewal Invoice';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringDaysBeforeExpiry'] = 'Create Renewal Invoice: Days Before The Order Ends';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringSendExpirationNotifications']                     = 'Send Expiration Notifications';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringSendExpirationNotifications_description']         = 'Days before the expiry on which the client gets a reminder e-mail, comma separated, 0-30. Works with or without automatic renewal invoices: with the invoice switch off this is reminder-only mode.';
$_LANG['admin.settings.index.providers.ssl_settings_provider.recurringSendExpirationNotificationsInvalidValue'] = 'Values should be in the range of 0-30';
$_LANG['admin.settings.index.forms.ssl_settings_form.oneTimeCreateAutomaticRenewalInvoice']                     = 'Create Automatic Renewal Invoice';
$_LANG['admin.settings.index.forms.ssl_settings_form.oneTimeDaysBeforeExpiry']                                  = 'Days Before Expiry';
$_LANG['admin.settings.index.forms.ssl_settings_form.oneTimeSendExpirationNotifications']                       = 'Send Expiration Notifications';
$_LANG['admin.settings.index.forms.ssl_settings_form.oneTimeSendExpirationNotifications_description']           = 'Comma separated, from 0-30';
$_LANG['admin.settings.index.providers.ssl_settings_provider.oneTimeSendExpirationNotificationsInvalidValue']   = 'Values should be in the range of 0-30';

$_LANG['admin.settings.index.forms.ssl_settings_form.renewalsSubscription']                                     = 'Renewals (Subscription Billing)';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringCreateAutomaticRenewalInvoiceSubscription']       = 'Create Automatic Renewal Invoice';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringDaysBeforeExpirySubscription'] = 'Create Renewal Invoice: Days Before The Subscription Renews';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringSendExpirationNotificationsSubscription']         = 'Send Expiration Notifications';
$_LANG['admin.settings.index.providers.ssl_settings_provider.recurringSendExpirationNotificationsSubscription'] = 'Values should be in the range of 0-30';

$_LANG['admin.settings.index.forms.ssl_settings_form.save']           = 'Save';
$_LANG['admin.settings.index.forms.ssl_settings_form.update_success'] = 'Settings updated successfully';

//finance settings

$_LANG['admin.settings.index.widgets.finance_settings_widget.title']     = 'Finance Settings';

$_LANG['admin.settings.index.forms.finance_settings_form.info']         = 'Your WHMCS doesn\'t have a USD currency defined. Your default currency is :defaultCurrency. Please provide a USD to :defaultCurrency conversion rate.<br><br>For example, if rate is  1.20 and the product price is 1.00 USD, then in WHMCS, the price will be set to 1.20 :defaultCurrency.';


$_LANG['admin.settings.index.forms.finance_settings_form.save']           = 'Save';
$_LANG['admin.settings.index.forms.finance_settings_form.update_success'] = 'Settings updated successfully';

//cron settings
$_LANG['admin.settings.index.widgets.cron_settings_widget.title'] = 'CRON Settings';

//cron settings titles
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommandTitle_processing'] = '<b>Task runner (optional)</b>';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommandTitle_ProductPricingUpdate'] = 'Prices and catalogue update';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommandTitle_SSLCertificatesProcessing'] = 'Pending orders check';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommandTitle_SSLCertificates'] = 'Order status sync';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommandTitle_RenewalNotifyCertificate'] = 'Renewals, reminders and expiry';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommandTitle_OrderDetails'] = 'Validation details';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommandTitle_ReSyncProducts'] = '<b>Catalogue refresh</b>';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommandTitle_SSLAutoInstall'] = 'AutoInstall queue (cPanel)';

//cron settings descriptions
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommand_ProductPricingUpdate'] = 'Reads the reseller catalogue and prices from %%VENDOR%%, refreshes the product configuration, announcements and your account manager, and updates the selling price of every product that has automatic pricing on (cost + your margin). Recommended: once a day.';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommand_SSLCertificates'] = 'The main order status sync. Asks %%VENDOR%% which orders changed since the last run (issued, renewed, reissued, expired, cancelled, revoked) and updates only those services. Orders that still hold the old order ID are read once to store their certificate ID. Recommended: every 5 minutes.';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommand_RenewalNotifyCertificate'] = 'Once a day: expiry and reissue reminder e-mails, automatic renewal invoices, ACME / AutoInstall subscription invoices, and the termination (with vendor cancellation) of services that were not paid by their expiry date. Do not disable it if you bill renewals automatically.';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommand_OrderDetails'] = 'A few times a day: reads every open certificate order again for what the order status sync does not report - the validation status of each domain and, for OV / EV certificates, of the organization. Recommended: every 12 hours.';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommand_SSLCertificatesProcessing'] = 'Follows the orders that were submitted and wait for the certificate authority. When a certificate is issued it is stored, the due date is set and the certificate e-mail is sent. Issued orders are not checked here again. Recommended: every 5 minutes, so clients get their certificate quickly.';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommand_ReSyncProducts'] = 'Refreshes the product configuration (configurable options, SAN limits), the announcements shown on the dashboard and the details of your account manager. Recommended: once a day. Command to schedule:';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommand_SSLAutoInstall'] = 'Works through the AutoInstall queue: domain validation, installation on cPanel, renewals and automatic reissue. It runs whenever the module cron runs (every 5 minutes).';
$_LANG['admin.settings.index.widgets.cron_settings_widget.cronCommand_processing'] = 'Task runner of the module framework. This version queues nothing for it, so this line is optional. Last run: ';
$_LANG['admin.settings.index.forms.cron_configuration_form.cron1'] = 'How often it runs';
$_LANG['admin.settings.index.forms.cron_configuration_form.cron2'] = 'How often it runs';
$_LANG['admin.settings.index.forms.cron_configuration_form.cron3'] = 'How often it runs';
$_LANG['admin.settings.index.forms.cron_configuration_form.cron4'] = 'How often it runs';
$_LANG['admin.settings.index.forms.cron_configuration_form.cron4'] = 'Catalogue refresh - how often it runs';
$_LANG['admin.settings.index.forms.cron_configuration_form.cron5'] = 'How often it runs';
$_LANG['admin.settings.index.forms.cron_configuration_form.save']                                 = 'Save';
$_LANG['admin.settings.index.forms.cron_configuration_form.update_success']                       = 'The cron settings updated successfully';


//===[Products]=========================================================================================================

$_LANG['admin.breadcrumbs.Products'] = 'Products';

// Automation Queue (AutoInstall cron tasks)
$_LANG['admin.breadcrumbs.AutomationQueue'] = 'Automation Queue';
$_LANG['admin.automation_queue.index.automation_queue_container.about_title'] = 'What you will find here';
$_LANG['admin.automation_queue.index.automation_queue_container.about_intro'] = 'The work list of SSL AutoInstall, which installs certificates on cPanel automatically. The cron processes the tasks one by one. This page only shows what the automation has done; it does not change prices or orders.';
$_LANG['admin.automation_queue.index.automation_queue_container.about_validate'] = 'Validate: waits until the vendor has issued the certificate, then creates an Install task.';
$_LANG['admin.automation_queue.index.automation_queue_container.about_install'] = 'Install: puts the issued certificate on the hosting account.';
$_LANG['admin.automation_queue.index.automation_queue_container.about_reissue'] = 'Reissue: replaces a certificate that is close to expiry.';
$_LANG['admin.automation_queue.index.automation_queue_container.about_status'] = 'Statuses: Pending waits for the next cron run, Processing is running now, Done is finished, Cancelled was replaced by a newer task.';
$_LANG['admin.automation_queue.index.automation_queue_container.about_error'] = 'A failed task is retried up to 5 times, then it gets the Error status and stops. Read the Message column, fix the cause, and use Reset Task to run it again.';

$_LANG['admin.automation_queue.index.data_tables.queue.data_table.id']       = 'ID';
$_LANG['admin.automation_queue.index.data_tables.queue.data_table.service']  = 'Service';
$_LANG['admin.automation_queue.index.data_tables.queue.data_table.domain']   = 'Domain';
$_LANG['admin.automation_queue.index.data_tables.queue.data_table.type']     = 'Type';
$_LANG['admin.automation_queue.index.data_tables.queue.data_table.status']   = 'Status';
$_LANG['admin.automation_queue.index.data_tables.queue.data_table.attempts'] = 'Attempts';
$_LANG['admin.automation_queue.index.data_tables.queue.data_table.message']  = 'Message';
$_LANG['admin.automation_queue.index.data_tables.queue.data_table.updated']  = 'Last Update';

$_LANG['admin.automation_queue.index.data_tables.queue.buttons.reset_task_button.resetTask'] = 'Reset Task';
$_LANG['admin.automation_queue.index.data_tables.queue.modals.reset_task_modal.title']       = 'Reset Task';
$_LANG['admin.automation_queue.index.data_tables.queue.modals.reset_task_modal.submit']      = 'Submit';
$_LANG['admin.automation_queue.index.data_tables.queue.modals.reset_task_modal.cancel']      = 'Cancel';
$_LANG['admin.automation_queue.index.data_tables.queue.modals.reset_task_modal.description'] ='Are you sure you want to reset this task? Its status will be changed to Pending and the attempts counter will be cleared, so the cron will process it again during the next run.';
$_LANG['admin.automation_queue.index.data_tables.queue.forms.reset_task_form.update_success'] = 'The task has been reset and will be processed by the next cron run';

//info
$_LANG['admin.products.index.products_container.productsInfo'] = 'To import a product, please select it and click the Import button.';
$_LANG['admin.products.about_title'] = 'What you will find here';
$_LANG['admin.products.about_intro'] = 'The products of your %%VENDOR%% account. Import one to sell it in WHMCS; the Status column shows what state it is in.';
$_LANG['admin.products.connect_title_ggs'] = 'Also sell GoGetSSL products';
$_LANG['admin.products.connect_text_ggs'] = 'Connect your GoGetSSL account to offer GoGetSSL-brand DV, OV and EV certificates, GoGetSSL code signing and LEI codes. Products TheSSLStore also sells stay hidden, so nothing is imported twice.';
$_LANG['admin.products.connect_title_tss'] = 'Also sell TheSSLStore products';
$_LANG['admin.products.connect_text_tss'] = 'Connect your TheSSLStore account to offer SiteLock, cWatch, CodeGuard and mark certificates (VMC / CMC). Products GoGetSSL also sells stay hidden, so nothing is imported twice.';
$_LANG['admin.products.connect_link'] = 'Connect in Settings > API';
$_LANG['admin.products.about_import_name'] = 'Import';
$_LANG['admin.products.about_import'] = 'Select products and click Import to create them in WHMCS.';
$_LANG['admin.products.about_hide_name'] = 'Hide';
$_LANG['admin.products.about_hide'] = 'Temporarily removes the product from the order form. Clients with a direct link can still order it. Show puts it back.';
$_LANG['admin.products.about_retire_name'] = 'Retire';
$_LANG['admin.products.about_retire'] = 'The product is discontinued: nobody can order it, and clients with it get a "Product discontinued" notice on renewal invoices. Un-retire reverses it.';
$_LANG['admin.products.about_fix_name'] = 'Fix options';
$_LANG['admin.products.about_fix'] = 'Shown only when the status says "Check options": updates the configurable options of the product to match what %%VENDOR%% allows.';
$_LANG['admin.products.about_intro_connected'] = 'The products of your %%VENDOR%% account, plus the :brand products %%VENDOR%% does not sell (connected in Settings > API). Import one to sell it in WHMCS; the Status column shows what state it is in.';
$_LANG['admin.products.about_fix_connected'] = 'Shown only when the status says "Check options": updates the configurable options of the product to match what its provider allows.';
$_LANG['admin.products.about_cancel_name'] = 'Cancel all renewals';
$_LANG['admin.products.about_cancel'] = 'Sends a cancellation request at the end of the billing period for every active service of the product, so none renews.';
$_LANG['admin.configuration.content.step5.productsInfo']       = 'To import a product, please select it and click the Import button.';
$_LANG['admin.configuration.content.step5.migrationInfo'] = 'Moving from the old module? Your existing products move with the migration as they are, with their prices, groups and orders. Import only the certificates you do not sell yet.';
$_LANG['admin.configuration.content.step5.pending_title'] = 'Products not imported yet';
$_LANG['admin.configuration.content.step5.pending_text'] = 'Products selected but not imported yet: :count. Import them now, with a product group and prices, or continue without them.';
$_LANG['admin.configuration.content.step5.pending_import'] = 'Import them';
$_LANG['admin.configuration.content.step5.pending_skip'] = 'Continue without importing';

//Datatable
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.id']          = 'No';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.productName'] = 'Product Name';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.brand']       = 'Brand';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.validation']  = 'Validation';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.provider']    = 'Provider';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.status']      = 'Status';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.billing']     = 'Billing type';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.billing_recurring'] = 'Recurring';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.billing_onetime']   = 'One time';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.billing_free']      = 'Free';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.imported']    = 'Imported';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.import']      = 'Import';


$_LANG['admin.products.index.data_tables.products.modals.re_sync_modal.reSync']           = 'Re-Sync Products';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.reSync'] = 'Re-Sync Products';
$_LANG['admin.products.index.data_tables.products.modals.re_sync_modal.description']      = 'Are you sure you want to re-synchronize the products?';
$_LANG['admin.products.index.data_tables.products.forms.re_sync_form.create_success']     = 'Successfully synchronized products';


//import form
$_LANG['admin.products.index.data_tables.products.modals.import_modal.title']               = 'Import';
$_LANG['admin.products.index.data_tables.products.forms.import_form.pricingTypeIndividual'] = 'Import Product With Individual Pricing';
$_LANG['admin.products.index.data_tables.products.forms.import_form.pricingTypePercent']    = 'Import Product With % Margin';
$_LANG['admin.products.index.data_tables.products.forms.import_form.productGroup']          = 'Product Group';
$_LANG['admin.products.index.data_tables.products.forms.import_form.productGroupName']      = 'Product Group Name';
$_LANG['admin.products.index.data_tables.products.forms.import_form.currency']              = 'Currency';
$_LANG['admin.products.index.data_tables.products.forms.import_form.rate']                  = 'Set The Rate';
$_LANG['admin.products.index.data_tables.products.forms.import_form.info']                  = 'Your WHMCS doesn\'t have a USD currency defined. Your default currency is :defaultCurrency. Please provide a USD to :defaultCurrency conversion rate.<br><br>For example, if rate is  1.20 and the product price is 1.00 USD, then in WHMCS, the price will be set to 1.20 :defaultCurrency.';


$_LANG['admin.products.index.data_tables.products.forms.import_form.profitMargin']             = 'Profit Margin';
$_LANG['admin.products.index.data_tables.products.forms.import_form.profitMargin_description'] = '% Margin will apply to the price of all the products. You can change it later on in the Pricing';
$_LANG['admin.products.index.data_tables.products.forms.import_form.description']              = 'Note: The price of all the products will be setup base on the "Base Conv. Rate" of the selected Currency Code and USD Currency Code. Make sure you have set up the correct "Base Conv. Rate" for each currency. (The default price of all the products from TheSSLStore API is in USD)';
$_LANG['admin.products.index.data_tables.products.forms.import_form.create_success']           = 'Import completed successfully';
$_LANG['admin.products.index.data_tables.products.forms.import_form.productCreationFailed']    = 'Import Failed';


//product configuration form
$_LANG['admin.products.index.data_tables.products.modals.configuration_modal.title']                  = 'Product Configuration';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.remoteProductName']        = 'Product';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.productName']              = 'Product Name';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.description']              = 'Description';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.autoSetup']                = 'Auto Setup';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.autoSetupBeforePayment'] = 'The certificate is bought at %%VENDOR%% as soon as the client places the order, before the invoice is paid. An order that is never paid still costs you. Choose the setup after the first payment to avoid this.';
$_LANG['admin.products.index.data_tables.products.providers.configuration_provider.autoSetupOrder']   = 'Automatically setup the product as soon as an order is placed';
$_LANG['admin.products.index.data_tables.products.providers.configuration_provider.autoSetupPayment'] = 'Automatically setup the product as soon as the first payment is received';
$_LANG['admin.products.index.data_tables.products.providers.configuration_provider.autoSetupOn']      = 'Automatically setup the product when you manually accept a pending order';
$_LANG['admin.products.index.data_tables.products.providers.configuration_provider.autoSetupOff']     = 'Do not automatically setup this product';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.hidden']                   = 'Product Hidden';

$_LANG['admin.products.index.data_tables.products.forms.configuration_form.enableSan']        = 'Enable SANs';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.includedSan']      = 'Included Single SANs';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.enableWildcard']   = 'Enable Wildcard SANs';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.includedWildcard'] = 'Included Wildcard SANs';


$_LANG['admin.products.index.data_tables.products.forms.configuration_form.update_success'] = 'Configuration updated successfully';

//default option
$_LANG['choseProductGroup']     = '--- Choose Product Group ---';
$_LANG['createNewProductGroup'] = '--- New Product Group ---';


//===[Pricing]==========================================================================================================

$_LANG['admin.breadcrumbs.Pricing'] = 'Pricing';
//Datatable
$_LANG['admin.pricing.index.data_tables.pricing.array_data_provider.data_table.id']          = 'No';
$_LANG['admin.pricing.index.data_tables.pricing.array_data_provider.data_table.productName'] = 'Product Name';
$_LANG['admin.pricing.index.data_tables.pricing.array_data_provider.data_table.brand']       = 'Brand';
$_LANG['admin.pricing.index.data_tables.pricing.array_data_provider.data_table.validation']  = 'Validation';
$_LANG['admin.pricing.index.data_tables.pricing.array_data_provider.data_table.provider']    = 'Provider';
$_LANG['admin.pricing.index.data_tables.pricing.array_data_provider.data_table.disabled']    = 'Disabled';

$_LANG['admin.pricing.index.data_tables.pricing.array_data_provider.data_table.annuallyPriceStrict'] = 'Annually';
$_LANG['admin.pricing.index.data_tables.pricing.array_data_provider.data_table.annuallyPrice']       = 'Annually/One-Time';
$_LANG['admin.pricing.index.data_tables.pricing.array_data_provider.data_table.bienniallyPrice']     = 'Biennially';
$_LANG['admin.pricing.index.data_tables.pricing.array_data_provider.data_table.trienniallyPrice']    = 'Triennially';

//pricing form


$_LANG['acme_order_requires_at_least_one_san'] = 'To order this product you must select at least 1 Additional Single domain SAN or Additional Wildcard SAN.';
$_LANG['csCartTermNeedsHsm'] = 'Code signing certificates for 2 or 3 years can be installed only on your own HSM. Choose "My own HSM" as the certificate delivery or a 1-year billing cycle.';




$_LANG['admin.configuration.shared.forms.legacy_choice_form.choice_ggs']   = 'GoGetSSL module (SSLCENTERWHMCS)';
$_LANG['admin.configuration.shared.forms.legacy_choice_form.choice_ggs_description'] = 'Migrate: products, orders, subscriptions and AutoInstall certificates move to this module after the next steps (backups first, rollback for 14 days). Standalone: the legacy module keeps running untouched.';
$_LANG['admin.configuration.shared.forms.legacy_choice_form.choice_tss']   = 'TheSSLStore module (thesslstorefullv2)';
$_LANG['admin.configuration.shared.forms.legacy_choice_form.choice_tss_description'] = 'Migrate: products, orders, subscriptions and AutoInstall certificates move to this module after the next steps (backups first, rollback for 14 days). Standalone: the legacy module keeps running untouched.';
$_LANG['admin.configuration.shared.forms.legacy_choice_form.next_step_btn'] = 'Next step';
$_LANG['admin.configuration.shared.providers.legacy_choice_provider.option_migrate'] = 'Migrate to this module';
$_LANG['admin.configuration.shared.providers.legacy_choice_provider.option_skip']    = 'Install as a new standalone module';
$_LANG['admin.configuration.shared.providers.legacy_choice_provider.saved']          = 'Saved';

//general settings
$_LANG['admin.settings.index.widgets.sidebar.generalSettings']                               = 'General';
$_LANG['admin.settings.index.widgets.general_settings_widget.title']                         = 'General Settings';
$_LANG['admin.settings.index.forms.general_settings_form.clientArea']                        = 'Client Area';
$_LANG['admin.settings.index.forms.general_settings_form.clientSummary']                     = 'SSL Summary';
$_LANG['admin.settings.index.forms.general_settings_form.clientSummary_description']         = 'Show the client\'s SSL orders (all, unpaid, processing, expiring soon) on the client area home page and in the sidebar';
$_LANG['admin.settings.index.forms.general_settings_form.expiresSoonDays']                   = 'Expires Soon (days)';
$_LANG['admin.settings.index.forms.general_settings_form.expiresSoonDays_description']       = 'A certificate is shown as "Expires Soon" this many days before its due date';
$_LANG['admin.settings.index.forms.general_settings_form.certificatesByDomain']              = 'SSL Certificates By Domain';
$_LANG['admin.settings.index.forms.general_settings_form.certificatesByDomain_description']  = 'Client area page listing every domain with its current certificate and the history of the earlier ones';
$_LANG['admin.settings.index.forms.general_settings_form.lifecycle']                         = 'Service Lifecycle';
$_LANG['admin.settings.index.forms.general_settings_form.terminateCancelsOrder']             = 'Cancel Vendor Order On Terminate';
$_LANG['admin.settings.index.forms.general_settings_form.terminateCancelsOrder_description'] = 'Terminating the service in WHMCS also cancels the certificate order / subscription at the vendor';
$_LANG['admin.settings.index.forms.general_settings_form.clientCancelsAtOnce'] = 'Clients Cancel Certificates At Once';
$_LANG['admin.settings.index.forms.general_settings_form.clientCancelsAtOnce_description'] = 'YES: the Cancel button of the client area cancels the certificate or subscription at the vendor immediately. NO: the button opens the WHMCS cancellation request, and the certificate is cancelled when the service is terminated. Needs the cancellation requests of WHMCS (General Settings > Other), without them clients see no Cancel button';
$_LANG['admin.settings.index.forms.general_settings_form.save']                              = 'Save';
$_LANG['admin.settings.index.providers.general_settings_provider.moduleTemplate']            = 'Module template (Send Certificate)';

//product configuration: per-product settings
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.payType']                  = 'Payment Type';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.months']                   = 'Certificate Term';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.margin']               = 'Profit Margin (%)';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.margin_placeholder']   = 'Global margin from Finance Settings';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.processingGuide']          = 'Processing Guide';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.issuedMessage']            = 'Issued SSL Message';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.processingGuide_description'] = 'Leave empty to use the Processing Guide from Settings > SSL Certificates. Text entered here replaces it for this product.';
$_LANG['admin.products.index.data_tables.products.forms.configuration_form.issuedMessage_description'] = 'Leave empty to use the message from Settings (the certificate authority message when it is switched on, otherwise the general one). Text entered here replaces it for this product.';
$_LANG['admin.products.index.data_tables.products.providers.configuration_provider.payTypeRecurring'] = 'Recurring';
$_LANG['admin.products.index.data_tables.products.providers.configuration_provider.payTypeOnetime']   = 'One Time';
$_LANG['admin.products.index.data_tables.products.providers.configuration_provider.payTypeFree']       = 'Free';
$_LANG['admin.products.index.data_tables.products.providers.configuration_provider.monthsBillingCycle'] = 'From the billing cycle';
$_LANG['admin.products.index.data_tables.products.providers.configuration_provider.monthsValue']      = ':months months';
$_LANG['admin.products.index.data_tables.products.providers.configuration_provider.monthsValueOneTime'] = ':months months (one-time payment only)';
$_LANG['admin.products.index.data_tables.products.providers.configuration_provider.monthsRecurringTooLong'] = 'Recurring products are billed at most every :max months (Triennially), so the certificate term can be up to :max months. Choose a shorter term, or set the Payment Type to One Time.';

//certificate log
$_LANG['admin.menu.certificateLog']                   = 'Certificate Log';
$_LANG['admin.breadcrumbs.CertificateLog_index']      = 'Certificate Log';
$_LANG['admin.certificate_log.service_id']             = 'Service ID';
$_LANG['admin.certificate_log.all_types']              = 'All events';
$_LANG['admin.certificate_log.type_success']           = 'Success';
$_LANG['admin.certificate_log.type_info']              = 'Info';
$_LANG['admin.certificate_log.type_error']             = 'Error';
$_LANG['admin.certificate_log.search']                 = 'Message or domain';
$_LANG['admin.certificate_log.filter']                 = 'Filter';
$_LANG['admin.certificate_log.clear_30']               = 'Clear older than 30 days';
$_LANG['admin.certificate_log.clear_all']              = 'Clear all';
$_LANG['admin.certificate_log.confirm_clear_30']       = 'Delete the events older than 30 days?';
$_LANG['admin.certificate_log.confirm_clear_all']      = 'Delete all certificate events? Clients will no longer see the activity of their certificates.';
$_LANG['admin.certificate_log.cleared']                = ':count events deleted.';
$_LANG['admin.certificate_log.date']                   = 'Date';
$_LANG['admin.certificate_log.service']                = 'Service';
$_LANG['admin.certificate_log.client']                 = 'Client';
$_LANG['admin.certificate_log.type']                   = 'Event';
$_LANG['admin.certificate_log.message']                = 'Message';
$_LANG['admin.certificate_log.empty']                  = 'No events found.';
$_LANG['admin.certificate_log.page']                   = 'Page :page of :pages (:total events)';

//import: map to an existing service
$_LANG['admin.import.index.forms.import_form.serviceId'] = 'Attach To Existing Service ID (optional)';
$_LANG['admin.settings.index.forms.general_settings_form.update_success']                    = 'Settings updated successfully';

//pricing grid
$_LANG['admin.pricing_grid.currency']          = 'Currency';
$_LANG['admin.pricing_grid.margin']            = 'Margin %';
$_LANG['admin.pricing_grid.scope_currency']    = 'this currency';
$_LANG['admin.pricing_grid.scope_all']         = 'all currencies';
$_LANG['admin.pricing_grid.apply_margin']      = 'Apply margin & save all';
$_LANG['admin.pricing_grid.confirm_margin']    = 'Set every enabled price to the reseller cost plus this margin?';
$_LANG['admin.pricing_grid.export']            = 'Export CSV';
$_LANG['admin.pricing_grid.import']            = 'Import CSV';
$_LANG['admin.pricing_grid.no_products']       = 'No products of this module yet - import them on the Products page.';
$_LANG['admin.pricing_grid.grid_help']         = 'Prices are in the client\'s billing currency. An empty price disables that billing cycle. Red fields are below your reseller cost. "Auto" products are repriced by the price update cron.';
$_LANG['admin.pricing_grid.product']           = 'Product';
$_LANG['admin.pricing_grid.auto']              = 'Auto';
$_LANG['admin.pricing_grid.auto_title']        = 'Update the price automatically from the reseller cost and the margin';
$_LANG['admin.pricing_grid.term_12']           = '1 year';
$_LANG['admin.pricing_grid.term_24']           = '2 years';
$_LANG['admin.pricing_grid.term_36']           = '3 years';
$_LANG['admin.pricing_grid.term']              = 'Months';
$_LANG['admin.pricing_grid.not_in_catalogue']  = 'not in the %%VENDOR%% catalogue';
$_LANG['admin.pricing_grid.item_base']         = 'Certificate';
$_LANG['admin.pricing_grid.item_sans']         = 'Additional SAN';
$_LANG['admin.pricing_grid.item_sans_wildcard'] = 'Additional wildcard SAN';
$_LANG['admin.pricing_grid.item']              = 'Item';
$_LANG['admin.pricing_grid.disabled']          = 'disabled';
$_LANG['admin.pricing_grid.no_cost']           = 'no reseller price';
$_LANG['admin.pricing_grid.markup_note']   = 'Markups are added on top of these base prices when a client orders. All clients: :global; client or product specific rules: :count.';
$_LANG['admin.pricing_grid.markup_edit']   = 'Edit markups';
$_LANG['admin.pricing_grid.client_price']      = 'client pays :price (:rate %)';
$_LANG['admin.pricing_grid.client_price_title'] = 'Price for clients without a client-specific rule';
$_LANG['admin.pricing_grid.cost']              = 'cost :cost';
$_LANG['admin.pricing_grid.below_cost']        = 'below cost';
$_LANG['admin.pricing_grid.vat_included'] = 'Reseller costs include :rate % VAT: your :vendor account pays VAT. Automatic prices and the below-cost checks use the cost with VAT.';
$_LANG['admin.pricing_grid.save_all']          = 'Save all';
$_LANG['admin.pricing_grid.preview_title']     = 'CSV import preview';
$_LANG['admin.pricing_grid.preview_summary']   = ':accepted price changes, :rejected rejected rows, :unchanged unchanged.';
$_LANG['admin.pricing_grid.old_price']         = 'Current';
$_LANG['admin.pricing_grid.new_price']         = 'New';
$_LANG['admin.pricing_grid.reseller_cost']     = 'Reseller cost';
$_LANG['admin.pricing_grid.rejected_title']    = 'Rejected rows';
$_LANG['admin.pricing_grid.line']              = 'Line';
$_LANG['admin.pricing_grid.data']              = 'Row';
$_LANG['admin.pricing_grid.reason']            = 'Reason';
$_LANG['admin.pricing_grid.import_confirm']    = 'Import :count changes';
$_LANG['admin.pricing_grid.import_cancel']     = 'Cancel';
$_LANG['admin.pricing_grid.notice_saved']      = ':count prices saved.';
$_LANG['admin.pricing_grid.notice_invalid'] = ':count values were not saved because they are not amounts (use digits and a decimal point, for example 49.90).';
$_LANG['admin.pricing_grid.notice_margin_applied'] = ':count prices updated from the reseller cost.';
$_LANG['admin.pricing_grid.notice_imported']   = ':count prices imported.';
$_LANG['admin.settings.index.forms.general_settings_form.interface']                       = 'Admin Area';
$_LANG['admin.settings.index.forms.general_settings_form.hideInfoMessages']                = 'Hide Info Messages';
$_LANG['admin.settings.index.forms.general_settings_form.hideInfoMessages_description']    = 'Removes the large information blocks under the page titles of the module. Warnings, errors and confirmations stay.';
$_LANG['admin.settings.index.forms.general_settings_form.dashboardPeriod'] = 'Dashboard Period';
$_LANG['admin.settings.index.forms.general_settings_form.dashboardPeriod_description'] = 'The period of the sales, profit and issued certificates on the Dashboard.';

//products: lifecycle
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.manage']                  = 'Manage';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.badge_imported']          = 'Imported';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.badge_not_imported']      = 'Not imported';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.badge_hidden']            = 'Hidden';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.badge_retired']           = 'Retired';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.badge_removed']           = 'Removed by %%VENDOR%%';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.badge_options']           = 'Check options';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.badge_before_payment'] = 'Bought before payment';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.action_hide']             = 'Hide';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.action_show']             = 'Show';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.action_retire']           = 'Retire';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.action_unretire']         = 'Un-retire';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.action_fixOptions']       = 'Fix options';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.action_cancelRenewals']   = 'Cancel all renewals';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.confirm_retire']          = 'Retire this product? It can no longer be ordered; existing services keep working.';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.confirm_cancel_renewals'] = 'Create a cancellation request (end of billing period) for every active service of this product?';
$_LANG['admin.products.index.products_container.notice_hidden']             = ':product is hidden from the order form.';
$_LANG['admin.products.index.products_container.notice_shown']              = ':product is visible on the order form.';
$_LANG['admin.products.index.products_container.notice_retired']            = ':product is retired.';
$_LANG['admin.products.index.products_container.notice_unretired']          = ':product is active again (still hidden - use Show to offer it).';
$_LANG['admin.products.index.products_container.notice_options_fixed']      = 'Configurable options of :product checked. Changes: :detail';
$_LANG['admin.products.index.products_container.notice_renewals_cancelled'] = 'Cancellation requests created for :detail services of :product.';

//markups
$_LANG['admin.menu.markups']                = 'Markups';
$_LANG['admin.breadcrumbs.Markups_index']   = 'Markups';
$_LANG['admin.markups.intro']               = 'A markup changes the price your clients pay, not the base prices set in Pricing. It adds a percentage to the product price when a client orders (+10 makes it 10 % higher, -5 gives a 5 % discount). The price is calculated from the Pricing value for each billing cycle and currency, and shown in the cart and at checkout on the standard and Lagom order forms. A rule for All clients and All SSL products raises or lowers every price for every client, so use it with care. More specific rules take priority: client + product, then client + all products, then all clients + product, then the rule for everybody. Existing services keep the price they were ordered at.';
$_LANG['admin.markups.client']              = 'Client';
$_LANG['admin.markups.product']             = 'Product';
$_LANG['admin.markups.markup']          = 'Markup %';
$_LANG['admin.markups.all_clients']         = 'All clients';
$_LANG['admin.markups.all_products']        = 'All SSL products';
$_LANG['admin.markups.save']                = 'Add / change';
$_LANG['admin.markups.updated']             = 'Updated';
$_LANG['admin.markups.delete']              = 'Delete';
$_LANG['admin.markups.confirm_delete']      = 'Delete this markup?';
$_LANG['admin.markups.empty']               = 'No markups.';
$_LANG['admin.markups.notice_saved']        = 'Markup saved.';
$_LANG['admin.markups.notice_deleted']      = 'Markup deleted.';

//emails
$_LANG['admin.menu.emails']                              = 'Emails';
$_LANG['admin.emails.intro']                             = 'The e-mails this module sends to your clients. They are stored as WHMCS e-mail templates, so sending, the e-mail history and your WHMCS hooks work as usual; here you only see and edit the SSL ones, per language.';
$_LANG['admin.emails.about_title']                       = 'What you will find here';
$_LANG['admin.emails.about_edit']                        = 'Pick an e-mail in the list, edit its subject and message per language, and save. Preview shows what a client receives.';
$_LANG['admin.emails.about_fields']                      = 'Merge fields are replaced with client and order data when the e-mail is sent. Click one to insert it.';
$_LANG['admin.emails.no_permission']                    = 'Your administrator role needs the WHMCS permission ":permission" to open this page.';
$_LANG['admin.emails.group_order']                       = 'Order';
$_LANG['admin.emails.group_validation']                  = 'Validation';
$_LANG['admin.emails.group_issued']                      = 'Issued certificate';
$_LANG['admin.emails.group_renewals']                    = 'Renewals and reminders';
$_LANG['admin.emails.group_problems']                    = 'Problems';
$_LANG['admin.emails.group_order_desc'] = 'Ordering and configuration - sent when the client must supply details';
$_LANG['admin.emails.group_validation_desc'] = 'Domain and organization checks by the certificate authority';
$_LANG['admin.emails.group_issued_desc'] = 'Delivery after successful issuance';
$_LANG['admin.emails.group_renewals_desc'] = 'Expiry notices, renewal invoices and reissue reminders';
$_LANG['admin.emails.group_problems_desc'] = 'Failures that need the client\'s attention';
$_LANG['admin.emails.group_count_one'] = '1 e-mail';
$_LANG['admin.emails.group_count'] = ':count e-mails';
$_LANG['admin.emails.badge_customised']                  = 'edited';
$_LANG['admin.emails.badge_disabled']                    = 'disabled';
$_LANG['admin.emails.badge_unused']                      = 'not sent';
$_LANG['admin.emails.badge_languages']                   = 'lang.';
$_LANG['admin.emails.whmcs_name']                        = 'WHMCS template:';
$_LANG['admin.emails.language']                          = 'Language';
$_LANG['admin.emails.language_default']                  = 'Default (every language without its own text)';
$_LANG['admin.emails.language_default_hint']             = 'Clients whose language has no text of its own receive this one.';
$_LANG['admin.emails.language_new']                      = 'There is no :language text yet - the default text is shown. Saving creates the :language version; clients with this language will get it.';
$_LANG['admin.emails.subject']                           = 'Subject';
$_LANG['admin.emails.message']                           = 'Text (HTML, Smarty merge fields)';
$_LANG['admin.emails.fields']                            = 'Merge fields (click to insert):';
$_LANG['admin.emails.save']                              = 'Save';
$_LANG['admin.emails.preview']                           = 'Preview';
$_LANG['admin.emails.test']                              = 'Send test to administrators';
$_LANG['admin.emails.confirm_test']                      = 'Send this text, filled with sample data, to the administrators who receive system e-mails? Clients receive nothing.';
$_LANG['admin.emails.reset']                             = 'Reset to default';
$_LANG['admin.emails.confirm_reset']                     = 'Replace the default text with the module\'s original text? Language versions stay as they are.';
$_LANG['admin.emails.enable']                            = 'Enable';
$_LANG['admin.emails.disable']                           = 'Disable';
$_LANG['admin.emails.remove_language']                   = 'Remove the :language version';
$_LANG['admin.emails.confirm_remove_language']           = 'Remove this language version? Clients with this language will receive the default text.';
$_LANG['admin.emails.preview_title']                     = 'Preview';
$_LANG['admin.emails.preview_hint']                      = 'Rendered by WHMCS with the data of the newest SSL service (client, product); the other fields are samples.';
$_LANG['admin.emails.notice_saved']                      = 'The e-mail was saved.';
$_LANG['admin.emails.notice_test_sent']                  = 'The test e-mail was sent to the administrators.';
$_LANG['admin.emails.notice_reset']                      = 'The default text was reset.';
$_LANG['admin.emails.notice_language_removed']           = 'The language version was removed.';
$_LANG['admin.emails.notice_disabled']                   = 'The e-mail is disabled: WHMCS will not send it.';
$_LANG['admin.emails.notice_enabled']                    = 'The e-mail is enabled.';
$_LANG['admin.emails.name_configuration_required']       = 'Configuration required';
$_LANG['admin.emails.when_configuration_required']       = 'Sent when a certificate is ordered and the client has to configure it (CSR, domains, validation).';
$_LANG['admin.emails.name_s_mime_configuration_required'] = 'S/MIME certificate - order details required';
$_LANG['admin.emails.when_s_mime_configuration_required'] = 'Sent when an S/MIME certificate is bought or renewed and the client has to enter the email address to secure.';
$_LANG['admin.emails.name_s_mime_mailbox_not_confirmed'] = 'S/MIME - mailbox not confirmed';
$_LANG['admin.emails.when_s_mime_mailbox_not_confirmed'] = 'Sent 2 and 7 days after an S/MIME order while the client has not confirmed the email from the certificate authority.';
$_LANG['admin.emails.name_s_mime_certificate_issued'] = 'S/MIME certificate issued';
$_LANG['admin.emails.when_s_mime_certificate_issued'] = 'Sent when an S/MIME certificate is issued: how the client gets the certificate (CSR or the email from the certificate authority).';
$_LANG['admin.emails.name_s_mime_expiration'] = 'S/MIME certificate expiring';
$_LANG['admin.emails.when_s_mime_expiration'] = 'Sent before an S/MIME certificate expires, on the days set for the expiration notices.';
$_LANG['admin.emails.name_code_signing_configuration_required'] = 'Code signing certificate - order details required';
$_LANG['admin.emails.when_code_signing_configuration_required'] = 'Sent when a code signing certificate is bought or renewed and the client has to enter the organization, administrator and delivery.';
$_LANG['admin.emails.name_code_signing_certificate_issued'] = 'Code signing certificate issued';
$_LANG['admin.emails.when_code_signing_certificate_issued'] = 'Sent when a code signing certificate is issued: how the client gets it (shipped token, existing token or HSM).';
$_LANG['admin.emails.name_code_signing_expiration'] = 'Code signing certificate expiring';
$_LANG['admin.emails.when_code_signing_expiration'] = 'Sent before a code signing certificate expires, on the days set for the expiration notices.';
$_LANG['admin.emails.name_acme_subscription_configuration'] = 'ACME subscription - configuration required';
$_LANG['admin.emails.when_acme_subscription_configuration'] = 'Sent when an ACME subscription is ordered and has to be configured.';
$_LANG['admin.emails.name_dns_validation_switched_to_email'] = 'DNS validation switched to email';
$_LANG['admin.emails.when_dns_validation_switched_to_email'] = 'Sent when DNS validation did not complete and AutoInstall switched the order to email validation.';
$_LANG['admin.emails.name_validation_warning']           = 'Validation problem (file method)';
$_LANG['admin.emails.when_validation_warning']           = 'Sent when the CA could not verify the validation file after several checks.';
$_LANG['admin.emails.name_organization_validation_required'] = 'Organization validation required';
$_LANG['admin.emails.when_organization_validation_required'] = 'Sent when an OV or EV order (SSL, S/MIME, code signing, document signing) is placed or renewed: the CA will verify the organization and contact the administrator.';
$_LANG['admin.emails.name_send_certificate']             = 'Send certificate';
$_LANG['admin.emails.when_send_certificate']             = 'Sent when the certificate is issued and when the client or an administrator sends it again; the certificate and the CA bundle are attached.';
$_LANG['admin.emails.name_certificate_installed']        = 'Certificate installed (AutoInstall)';
$_LANG['admin.emails.when_certificate_installed']        = 'Sent after the certificate was installed on the client\'s cPanel account.';
$_LANG['admin.emails.name_service_expiration']           = 'Service expiration';
$_LANG['admin.emails.when_service_expiration']           = 'Sent by the renewal cron on the days listed in SSL Settings (expiration notifications) before the service expires.';
$_LANG['admin.emails.name_reissue']                      = 'Reissue reminder';
$_LANG['admin.emails.when_reissue']                      = 'Sent 30 days before the certificate ends, asking the client to reissue it (not for AutoInstall services that reissue automatically).';
$_LANG['admin.emails.name_renewal_started']              = 'Renewal started (AutoInstall)';
$_LANG['admin.emails.when_renewal_started']              = 'Sent when the automatic renewal of an AutoInstall certificate was started.';
$_LANG['admin.emails.name_renewal_complete']             = 'Renewal complete (AutoInstall)';
$_LANG['admin.emails.when_renewal_complete']             = 'Sent after a renewed certificate was installed automatically.';
$_LANG['admin.emails.name_certificate_autorenewed']      = 'Certificate autorenewed';
$_LANG['admin.emails.when_certificate_autorenewed']      = 'Sent when the renewal order of a certificate was placed with the CA.';
$_LANG['admin.emails.name_acme_subscription_expiration'] = 'ACME subscription - renewal invoice';
$_LANG['admin.emails.when_acme_subscription_expiration'] = 'Sent when the renewal invoice of an ACME subscription was created (if enabled in SSL Settings).';
$_LANG['admin.emails.name_acme_subscription_renewal']    = 'ACME subscription - renewal paid';
$_LANG['admin.emails.when_acme_subscription_renewal']    = 'Sent when the renewal invoice of an ACME subscription was paid.';
$_LANG['admin.emails.name_auto_reissue_failed']          = 'Automatic reissue failed';
$_LANG['admin.emails.when_auto_reissue_failed']          = 'Sent when the automatic reissue before expiry failed after all attempts.';

$_LANG['admin.breadcrumbs.Emails_index']        = 'Emails';
$_LANG['admin.breadcrumbs.Emails']              = 'Emails';
$_LANG['admin.emails.language_tab_default']     = 'Default';
$_LANG['admin.emails.add_language']             = 'Add language';
$_LANG['admin.emails.fields_own']               = 'Fields of this e-mail (click to insert)';
$_LANG['admin.emails.fields_standard']          = 'Fields of every e-mail';
$_LANG['admin.emails.opt_from']                 = 'From';
$_LANG['admin.emails.opt_from_name']            = 'Name (empty: company name)';
$_LANG['admin.emails.opt_from_email']           = 'E-mail address (empty: the WHMCS default)';
$_LANG['admin.emails.opt_copy']                 = 'Copy to';
$_LANG['admin.emails.opt_blind']                = 'Blind copy to';
$_LANG['admin.emails.opt_list_hint']            = 'E-mail addresses separated by a comma';
$_LANG['admin.emails.opt_plain']                = 'Plain text';
$_LANG['admin.emails.opt_plain_hint']           = 'Send this e-mail in plain text only';
$_LANG['admin.emails.opt_disable']              = 'Disable';
$_LANG['admin.emails.opt_disable_hint']         = 'Do not send this e-mail';
$_LANG['admin.emails.rich_editor']              = 'Rich-text editor';
$_LANG['admin.emails.rich_failed']              = 'The visual editor could not be loaded (assets/js/tinymce of WHMCS); the text is edited as HTML source.';
$_LANG['admin.emails.name_renewal_invoice_created']  = 'Renewal invoice created';
$_LANG['admin.emails.when_renewal_invoice_created']  = 'Sent when this module creates a renewal invoice. Disabled by default: while it is disabled WHMCS sends its own invoice e-mail; enable it to send this text instead.';
$_LANG['admin.emails.name_product_discontinued']     = 'Product discontinued';
$_LANG['admin.emails.when_product_discontinued']     = 'Sent to the client with the renewal invoice when %%VENDOR%% no longer sells the service\'s product (retired or removed), so renewal under the same product may be refused.';
$_LANG['admin.settings.index.forms.general_settings_form.sslTools']             = 'SSL Tools For Clients';
$_LANG['admin.settings.index.forms.general_settings_form.sslTools_description'] = 'Client area page with a CSR / certificate decoder, key match, format converter, CSR generator and SSL checker. They run on this server and call no API.';
$_LANG['admin.settings.index.forms.general_settings_form.clientAreaWiki'] = 'To see examples of these client area pages and more details, read our Wiki on GitHub.';
$_LANG['admin.settings.index.forms.general_settings_form.clientAreaWikiLink'] = 'Open the Wiki';
$_LANG['admin.settings.index.forms.ssl_settings_form.ordering']                = 'Ordering And Agreement';
$_LANG['admin.settings.index.forms.ssl_settings_form.delivery']                = 'Certificate Delivery';
$_LANG['admin.settings.index.forms.ssl_settings_form.autoInstall']             = 'AutoInstall (cPanel)';
$_LANG['admin.settings.index.providers.ssl_settings_provider.moduleTemplate']  = 'Module template (Send Certificate)';
$_LANG['admin.settings.index.widgets.automated_settings_widget.title']         = 'Automated SSL (AutoInstall, ACME and plan subscriptions)';
$_LANG['admin.settings.index.widgets.sidebar.automatedSettings']               = 'Automated SSL';
$_LANG['admin.settings.index.forms.ssl_settings_form.processingGuide']                   = 'Processing Guide';
$_LANG['admin.settings.index.forms.ssl_settings_form.processingGuide_description']       = 'Shown to the client while the certificate is being validated (HTML allowed). Can be overridden per product';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessage']                     = 'Issued SSL Message';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessage_description']           = 'Shown to the client once the certificate is issued (HTML allowed) when no brand message applies: S/MIME, code signing, other brands, or a brand whose "Show this message" is off. Can be overridden per product';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessageFor']                    = 'Issued SSL Message for';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessageForGeneral']             = 'General (other certificates)';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessageFor_sectigo']            = 'Sectigo SSL';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessageFor_digicert']           = 'DigiCert SSL';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessageLanguage']               = 'Language';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessageOn_sectigo']             = 'Show this message';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessageOn_sectigo_description'] = 'On: clients get the Sectigo SSL message below, in their language. Off: the General message';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessageOn_digicert']            = 'Show this message';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessageOn_digicert_description'] = 'On: clients get the DigiCert SSL message below, in their language. Off: the General message';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessageText']                   = 'Issued SSL Message - {brand} ({language})';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessageText_description']       = 'Built-in text, change it as you like (HTML allowed). Left as it is, it follows the module\'s wording in future updates';
$_LANG['admin.settings.index.forms.ssl_settings_form.issuedMessageTextEnglish_description'] = 'The module has no translation for this language: translate this English text for your clients (HTML allowed). Left as it is, clients get your English text';
$_LANG['admin.settings.index.forms.ssl_settings_form.certificateEmailTemplate']          = 'Certificate Email Template';
$_LANG['admin.settings.index.forms.ssl_settings_form.certificateEmailTemplate_description'] = 'The e-mail that sends the issued certificate (attached as files). Besides the module template you can choose your own: create a Product/Service e-mail template in WHMCS (System Settings > Email Templates) and use {$crt_code} for the certificate and {$ssl_certyficate} for the CA bundle. A template that is not a Product/Service one is not used.';
$_LANG['admin.settings.index.forms.ssl_settings_form.requireAgreement']                  = 'Require Agreement';
$_LANG['admin.home.index.widgets.next_steps_widget.title']           = 'Next steps after module installation';
$_LANG['admin.home.index.widgets.next_steps_widget.chip']            = 'Finish setup';
$_LANG['admin.home.index.widgets.next_steps_widget.step_products']        = 'Setup products';
$_LANG['admin.home.index.widgets.next_steps_widget.step_products_detail'] = 'Create products and add a short description';
$_LANG['admin.home.index.widgets.next_steps_widget.step_pricing']         = 'Set pricing';
$_LANG['admin.home.index.widgets.next_steps_widget.step_pricing_detail']  = 'Choose your selling prices for certificates';
$_LANG['admin.home.index.widgets.next_steps_widget.step_renewals']        = 'Check renewal settings';
$_LANG['admin.home.index.widgets.next_steps_widget.step_renewals_detail'] = 'Review how certificate renewals are handled';

$_LANG['admin.home.index.widgets.system_check_widget.name_ProductPricingUpdate'] = 'Prices and catalogue update';
$_LANG['admin.home.index.widgets.system_check_widget.name_ReSyncProducts'] = 'Catalogue refresh';
$_LANG['admin.home.index.widgets.system_check_widget.name_SSLCertificates'] = 'Order status sync';
$_LANG['admin.home.index.widgets.system_check_widget.name_SSLCertificatesProcessing'] = 'Pending orders check';
$_LANG['admin.home.index.widgets.system_check_widget.name_RenewalNotifyCertificate'] = 'Renewals, reminders and expiry';
$_LANG['admin.home.index.widgets.system_check_widget.name_OrderDetails'] = 'Validation details';
$_LANG['admin.home.index.widgets.system_check_widget.name_SSLAutoInstall'] = 'AutoInstall queue (cPanel)';
$_LANG['admin.home.index.widgets.system_check_widget.name_cronScript'] = 'Module scheduler';
$_LANG['admin.settings.index.forms.cron_configuration_form.cron1_description'] = 'Recommended: every day.';
$_LANG['admin.settings.index.forms.cron_configuration_form.cron2_description'] = 'Recommended: every 5 minutes.';
$_LANG['admin.settings.index.forms.cron_configuration_form.cron3_description'] = 'Recommended: every day.';
$_LANG['admin.settings.index.forms.cron_configuration_form.cron4_description'] = 'Recommended: every 12 hours.';
$_LANG['admin.settings.index.forms.cron_configuration_form.cron4_description'] = 'Refreshes the product configuration (configurable options, SAN limits), the announcements shown on the dashboard and the details of your account manager. Recommended: once a day.';
$_LANG['admin.settings.index.forms.cron_configuration_form.cron5_description'] = 'Recommended: every 5 minutes.';
$_LANG['admin.settings.index.widgets.cron_settings_widget.oneLineTitle'] = '<b>One cron line for the whole module</b>';
$_LANG['admin.settings.index.widgets.cron_settings_widget.oneLineInfo'] = 'Schedule this single line (every 5 minutes). It starts every job of the module; each job runs only when it is due, as set below, so nothing else has to be scheduled. If you do not add it, the module starts its jobs from the WHMCS cron (where the server allows it).';
$_LANG['admin.settings.index.widgets.cron_settings_widget.liveRunning'] = 'Cron is running';
$_LANG['admin.settings.index.widgets.cron_settings_widget.liveDelayed'] = 'Cron runs with delays';
$_LANG['admin.settings.index.widgets.cron_settings_widget.liveStopped'] = 'Cron is not running';
$_LANG['admin.settings.index.widgets.cron_settings_widget.liveByWhmcs'] = 'Started by the WHMCS cron · last start :time';
$_LANG['admin.settings.index.widgets.cron_settings_widget.liveByOwn'] = 'Started by your own cron line · last job run :time';
$_LANG['admin.settings.index.widgets.cron_settings_widget.liveNextRun'] = 'Next run in';
$_LANG['admin.settings.index.widgets.cron_settings_widget.liveDueNow'] = 'any moment';
$_LANG['admin.settings.index.widgets.cron_settings_widget.liveHealthy'] = ':count healthy';
$_LANG['admin.settings.index.widgets.cron_settings_widget.liveAttentionOne'] = '1 job needs attention';
$_LANG['admin.settings.index.widgets.cron_settings_widget.liveAttention'] = ':count jobs need attention';
$_LANG['admin.settings.index.widgets.cron_settings_widget.lamp_ProductPricingUpdate'] = 'Prices';
$_LANG['admin.settings.index.widgets.cron_settings_widget.lamp_SSLCertificates'] = 'Order sync';
$_LANG['admin.settings.index.widgets.cron_settings_widget.lamp_RenewalNotifyCertificate'] = 'Renewals';
$_LANG['admin.settings.index.widgets.cron_settings_widget.lamp_OrderDetails'] = 'Validation';
$_LANG['admin.settings.index.widgets.cron_settings_widget.lamp_SSLAutoInstall'] = 'AutoInstall';
$_LANG['admin.settings.index.widgets.cron_settings_widget.statusWhmcsRare'] = 'The WHMCS cron last started the jobs at :time and does not seem to run every 5 minutes, so orders and certificates are updated late. Add the line below.';
$_LANG['admin.settings.index.widgets.cron_settings_widget.statusNoExec'] = 'The WHMCS cron cannot start the jobs because the PHP function exec() is disabled on this server. Add the line below.';
$_LANG['admin.settings.index.widgets.cron_settings_widget.statusWindows'] = 'The WHMCS cron cannot start the jobs on a Windows server. Schedule the command below in the Windows Task Scheduler.';
$_LANG['admin.settings.index.widgets.cron_settings_widget.statusStopped'] = 'The jobs last ran at :time. Check that the WHMCS cron runs (Setup > Automation Settings) or add the line below.';
$_LANG['admin.settings.index.widgets.cron_settings_widget.statusNever'] = 'No job of the module has run yet. Check that the WHMCS cron runs (Setup > Automation Settings) or add the line below.';
$_LANG['admin.settings.index.widgets.cron_settings_widget.jobsTitle'] = 'What the jobs do';
$_LANG['admin.settings.index.widgets.cron_settings_widget.advanced'] = 'To run one job on its own (for a test, or to schedule it separately) use';
$_LANG['admin.settings.index.widgets.cron_settings_widget.jobWord'] = 'job';
$_LANG['admin.settings.index.widgets.cron_settings_widget.name_ProductPricingUpdate'] = 'Prices and catalogue update';
$_LANG['admin.settings.index.widgets.cron_settings_widget.name_SSLCertificatesProcessing'] = 'Pending orders check';
$_LANG['admin.settings.index.widgets.cron_settings_widget.name_SSLCertificates'] = 'Order status sync';
$_LANG['admin.settings.index.widgets.cron_settings_widget.name_RenewalNotifyCertificate'] = 'Renewals, reminders and expiry';
$_LANG['admin.settings.index.widgets.cron_settings_widget.name_OrderDetails'] = 'Validation details';
$_LANG['admin.settings.index.widgets.cron_settings_widget.name_SSLAutoInstall'] = 'AutoInstall queue (cPanel)';
$_LANG['admin.settings.index.widgets.cron_settings_widget.lastRun'] = 'Last run:';
$_LANG['admin.settings.index.widgets.cron_settings_widget.neverRun'] = 'never';
$_LANG['admin.settings.index.widgets.cron_settings_widget.command'] = 'Run it now (for a test):';
$_LANG['admin.settings.index.widgets.cron_settings_widget.frequency'] = 'How often it runs:';
$_LANG['admin.settings.index.widgets.cron_settings_widget.everyStart'] = 'every time the module cron line above starts (every 5 minutes).';
$_LANG['admin.settings.index.forms.cron_configuration_form.name_ProductPricingUpdate'] = 'Prices and catalogue update';
$_LANG['admin.settings.index.forms.cron_configuration_form.about_ProductPricingUpdate'] = 'Reads the reseller catalogue and prices from %%VENDOR%%, refreshes the product configuration, announcements and your account manager, and updates the selling price of every product that has automatic pricing on (cost + your margin). Recommended: once a day.';
$_LANG['admin.settings.index.forms.cron_configuration_form.name_SSLCertificatesProcessing'] = 'Pending orders check';
$_LANG['admin.settings.index.forms.cron_configuration_form.about_SSLCertificatesProcessing'] = 'Follows the orders that were submitted and wait for the certificate authority. When a certificate is issued it is stored, the due date is set and the certificate e-mail is sent. Issued orders are not checked here again. Recommended: every 5 minutes, so clients get their certificate quickly.';
$_LANG['admin.settings.index.forms.cron_configuration_form.name_SSLCertificates'] = 'Order status sync';
$_LANG['admin.settings.index.forms.cron_configuration_form.about_SSLCertificates'] = 'The main order status sync. Asks %%VENDOR%% which orders changed since the last run (issued, renewed, reissued, expired, cancelled, revoked) and updates only those services. Orders that still hold the old order ID are read once to store their certificate ID. Recommended: every 5 minutes.';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantTitle'] = 'Instant updates from GoGetSSL';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantAbout'] = 'GoGetSSL tells this WHMCS the moment a certificate is issued or a domain is validated, and the module updates that order at once instead of at the next order status sync. Keep the order status sync running: it still catches every change, also one whose message did not arrive. GoGetSSL must be able to reach the address below, so it cannot have a password or an IP restriction.';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantAddress'] = 'Address:';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantSince'] = 'Turned on:';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantOn'] = 'On';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantOff'] = 'Off';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantMoved'] = 'WHMCS address changed - turn on again';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantTurnOn'] = 'Turn on';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantTurnOff'] = 'Turn off';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantTurnedOn'] = 'Instant updates are on. GoGetSSL reached this WHMCS.';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantTurnedOff'] = 'Instant updates are off.';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantAuto'] = 'While a GoGetSSL order waits for its certificate, the order status sync turns instant updates on by itself.';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantDisabled'] = 'You turned instant updates off: they stay off until you turn them on.';
$_LANG['admin.settings.index.forms.cron_configuration_form.instantAutoFailed'] = 'Turning on by itself failed at';
$_LANG['admin.settings.index.forms.cron_configuration_form.name_RenewalNotifyCertificate'] = 'Renewals, reminders and expiry';
$_LANG['admin.settings.index.forms.cron_configuration_form.about_RenewalNotifyCertificate'] = 'Once a day: expiry and reissue reminder e-mails, automatic renewal invoices, ACME / AutoInstall subscription invoices, and the termination (with vendor cancellation) of services that were not paid by their expiry date. Do not disable it if you bill renewals automatically.';
$_LANG['admin.settings.index.forms.cron_configuration_form.name_OrderDetails'] = 'Validation details';
$_LANG['admin.settings.index.forms.cron_configuration_form.about_OrderDetails'] = 'A few times a day: reads every open certificate order again for what the order status sync does not report - the validation status of each domain and, for OV / EV certificates, of the organization. Recommended: every 12 hours.';
$_LANG['admin.settings.index.forms.cron_configuration_form.name_SSLAutoInstall'] = 'AutoInstall queue (cPanel)';
$_LANG['admin.settings.index.forms.cron_configuration_form.about_SSLAutoInstall'] = 'Works through the AutoInstall queue: domain validation, installation on cPanel, renewals and automatic reissue. It runs whenever the module cron runs (every 5 minutes).';
$_LANG['admin.settings.index.forms.cron_configuration_form.lastRun'] = 'Last run:';
$_LANG['admin.settings.index.forms.cron_configuration_form.neverRun'] = 'never';
$_LANG['admin.settings.index.forms.cron_configuration_form.runNow'] = 'Run it now (for a test):';
$_LANG['admin.settings.index.forms.cron_configuration_form.frequency'] = 'How often it runs:';
$_LANG['admin.settings.index.forms.cron_configuration_form.everyStart'] = 'every time the module cron line above starts (every 5 minutes).';$_LANG['admin.settings.index.forms.cron_configuration_form.healthy'] = 'Healthy';
$_LANG['admin.settings.index.forms.cron_configuration_form.failing'] = 'Failing';
$_LANG['admin.settings.index.forms.cron_configuration_form.neverRunBadge'] = 'Not run yet';
$_LANG['admin.settings.index.forms.cron_configuration_form.seeLog'] = 'details in the module log';
$_LANG['admin.settings.index.forms.cron_configuration_form.howOften'] = 'How often it runs';
$_LANG['admin.settings.index.widgets.cron_settings_widget.subtitle'] = 'Scheduled tasks that keep prices, orders and certificates up to date';
$_LANG['admin.settings.index.widgets.cron_settings_widget.copy'] = 'Copy';
$_LANG['admin.settings.index.widgets.cron_settings_widget.copied'] = 'Copied';
$_LANG['admin.settings.index.forms.cron_configuration_form.saveChanges'] = 'Save changes';
$_LANG['admin.settings.index.forms.cron_configuration_form.noUnsaved'] = 'No unsaved changes';
$_LANG['admin.settings.index.forms.cron_configuration_form.unsaved'] = 'Unsaved changes';
$_LANG['admin.breadcrumbs.CertificateLog'] = 'Certificate Log';
$_LANG['admin.breadcrumbs.Markups'] = 'Markups';
$_LANG['admin.breadcrumbs.Migration'] = 'Migration';
$_LANG['admin.home.index.widgets.system_check_widget.never'] = 'Never run';
$_LANG['admin.home.index.widgets.system_check_widget.failing'] = 'Failing';
$_LANG['admin.home.index.widgets.system_check_widget.review'] = 'Cron settings';
$_LANG['admin.home.index.widgets.gateway_widget.title'] = '%%VENDOR%% API connection';
$_LANG['admin.home.index.widgets.gateway_widget.connected'] = 'Connected';
$_LANG['admin.home.index.widgets.gateway_widget.unreachable'] = 'Unreachable';
$_LANG['admin.home.index.widgets.gateway_widget.response'] = 'Response time';
$_LANG['admin.home.index.widgets.gateway_widget.none'] = 'No API account configured';
$_LANG['admin.home.index.widgets.gateway_widget.credentials'] = 'API credentials';
$_LANG['admin.home.index.widgets.gateway_widget.credentials_detail'] = 'Stored encrypted';
$_LANG['admin.home.index.widgets.gateway_widget.manage'] = 'Manage';
$_LANG['admin.home.index.widgets.gateway_widget.recheck'] = 'Check the connection again';
$_LANG['admin.home.index.widgets.attention_widget.title'] = 'Needs your attention';
$_LANG['admin.home.index.widgets.attention_widget.count'] = ':n items';
$_LANG['admin.home.index.widgets.attention_widget.count_one'] = '1 item';
$_LANG['admin.home.index.widgets.attention_widget.none'] = 'Nothing needs your attention';
$_LANG['admin.home.index.widgets.attention_widget.none_detail'] = 'All scheduled tasks ran without errors and %%VENDOR%% is reachable.';
$_LANG['admin.home.index.widgets.attention_widget.never_title'] = ':task has never run';
$_LANG['admin.home.index.widgets.attention_widget.never_text'] = 'Add the module cron line from CRON Settings, or check that the WHMCS cron runs.';
$_LANG['admin.home.index.widgets.attention_widget.cron'] = 'Cron settings';
$_LANG['admin.home.index.widgets.attention_widget.failing_title'] = ':task is failing';
$_LANG['admin.home.index.widgets.attention_widget.log'] = 'Open log';
$_LANG['admin.home.index.widgets.attention_widget.gateway_title'] = ':gateway cannot be reached';
$_LANG['admin.home.index.widgets.attention_widget.api'] = 'API settings';
$_LANG['admin.home.index.widgets.attention_widget.configure_title'] = ':n orders are waiting for the client';
$_LANG['admin.home.index.widgets.attention_widget.configure_title_one'] = '1 order is waiting for the client';
$_LANG['admin.home.index.widgets.attention_widget.configure_text'] = 'The client has not sent a CSR for these orders yet.';
$_LANG['admin.home.index.widgets.attention_widget.orders'] = 'View orders';
$_LANG['admin.home.index.widgets.attention_widget.name_ProductPricingUpdate'] = 'Prices and catalogue update';
$_LANG['admin.home.index.widgets.attention_widget.name_SSLCertificatesProcessing'] = 'Pending orders check';
$_LANG['admin.home.index.widgets.attention_widget.name_SSLCertificates'] = 'Order status sync';
$_LANG['admin.home.index.widgets.attention_widget.name_RenewalNotifyCertificate'] = 'Renewals, reminders and expiry';
$_LANG['admin.home.index.widgets.attention_widget.name_OrderDetails'] = 'Validation details';
$_LANG['admin.home.index.widgets.attention_widget.name_SSLAutoInstall'] = 'AutoInstall queue (cPanel)';
$_LANG['admin.home.index.widgets.pipeline_widget.title'] = 'Certificate pipeline';
$_LANG['admin.home.index.widgets.pipeline_widget.open'] = 'Open certificate list';
$_LANG['admin.home.index.widgets.pipeline_widget.configure'] = 'Awaiting configuration';
$_LANG['admin.home.index.widgets.pipeline_widget.configure_detail'] = 'The client has not sent a CSR';
$_LANG['admin.home.index.widgets.pipeline_widget.validation'] = 'Validation';
$_LANG['admin.home.index.widgets.pipeline_widget.validation_detail'] = 'With the certificate authority';
$_LANG['admin.home.index.widgets.pipeline_widget.issued'] = 'Issued';
$_LANG['admin.home.index.widgets.pipeline_widget.issued_detail'] = 'Ready or installed';
$_LANG['admin.home.index.widgets.pipeline_widget.expiring'] = 'Expiring in 90 days';
$_LANG['admin.home.index.widgets.pipeline_widget.expiring_detail'] = 'Renewal due soon';
$_LANG['admin.home.index.widgets.pipeline_widget.unpaid'] = ':n waiting for payment';
$_LANG['admin.home.index.widgets.pipeline_widget.unpaid_detail'] = 'Orders not paid yet';
$_LANG['admin.home.index.widgets.pipeline_widget.expired'] = ':n expired';
$_LANG['admin.home.index.widgets.pipeline_widget.expired_detail'] = 'Past their end date';
$_LANG['admin.home.index.widgets.pipeline_widget.renewals'] = 'Renewal report';
$_LANG['admin.home.index.widgets.pipeline_widget.renewals_detail'] = 'Upcoming renewals';
$_LANG['admin.home.index.widgets.overview_widget.title'] = 'Sales and margin';
$_LANG['admin.home.index.widgets.overview_widget.invoiced'] = 'Invoiced';
$_LANG['admin.home.index.widgets.overview_widget.cost'] = 'Reseller cost';
$_LANG['admin.home.index.widgets.overview_widget.profit'] = 'Gross profit';
$_LANG['admin.home.index.widgets.overview_widget.margin'] = 'Margin on cost';
$_LANG['admin.home.index.widgets.overview_widget.split'] = ':period: paid :paid, unpaid :unpaid, overdue :overdue.';
$_LANG['admin.home.index.widgets.overview_widget.low'] = 'The margin is below :margin%: raise it on the Pricing page.';
$_LANG['admin.home.index.widgets.overview_widget.pricing'] = 'Adjust prices and margin';
$_LANG['admin.home.index.widgets.announcements_widget.latest'] = 'From the certificate authorities';
$_LANG['admin.home.index.widgets.migration_widget.run_short'] = 'Run #:id :status';
$_LANG['admin.home.index.widgets.support_widget.title'] = 'Help';
$_LANG['admin.home.index.widgets.support_widget.phone'] = 'Support line';
$_LANG['admin.home.index.widgets.support_widget.email'] = 'E-mail support';
$_LANG['admin.home.index.widgets.support_widget.write'] = 'Write';
$_LANG['admin.home.index.widgets.support_widget.docs'] = 'Documentation';
$_LANG['admin.home.index.widgets.support_widget.docs_detail'] = 'Install, configure, troubleshoot';
$_LANG['admin.home.index.widgets.support_widget.open'] = 'Open';
$_LANG['admin.home.index.widgets.support_widget.manager'] = 'Your partner growth manager';
$_LANG['admin.home.index.widgets.support_widget.report'] = 'Module logs for support';
$_LANG['admin.home.index.widgets.support_widget.report_detail'] = 'Send the activity report to support';
$_LANG['admin.home.index.widgets.support_widget.report_button'] = 'Send report';
$_LANG['admin.home.index.widgets.next_steps_widget.lead'] = 'Finish setting up';
$_LANG['admin.home.index.widgets.system_check_widget.yesterday'] = 'Yesterday :time';
$_LANG['admin.home.index.widgets.migration_widget.removed_on'] = 'This panel is removed on :date, :days days after the migration.';
$_LANG['admin.home.index.widgets.support_widget.phone_detail'] = 'Telephone support';
$_LANG['admin.home.index.widgets.gateway_widget.not_configured'] = 'Not configured';
$_LANG['admin.home.index.widgets.gateway_widget.not_configured_detail'] = 'Enter the API credentials';
$_LANG['admin.home.index.widgets.attention_widget.gateway_missing_title'] = ':gateway API credentials are missing';
$_LANG['admin.home.index.widgets.attention_widget.gateway_missing_text'] = 'Without them the module cannot order or check certificates. Enter them in API Settings.';
$_LANG['admin.home.index.widgets.automated_ssl_banner.label'] = 'Automated SSL promotion';
$_LANG['admin.home.index.widgets.automated_ssl_banner.eyebrow'] = 'New · Automated SSL · ACME & AIS';
$_LANG['admin.home.index.widgets.automated_ssl_banner.title'] = 'Start offering Automated SSL to your clients';
$_LANG['admin.home.index.widgets.automated_ssl_banner.message_1'] = 'Certificates issue themselves in minutes';
$_LANG['admin.home.index.widgets.automated_ssl_banner.message_2'] = 'Renewals happen before expiry — every time';
$_LANG['admin.home.index.widgets.automated_ssl_banner.message_3'] = 'No more manual CSRs or validation files';
$_LANG['admin.home.index.widgets.automated_ssl_banner.message_4'] = 'Zero downtime from expired certificates';
$_LANG['admin.home.index.widgets.automated_ssl_banner.chip_issue'] = 'Auto-Issue';
$_LANG['admin.home.index.widgets.automated_ssl_banner.chip_renew'] = 'Auto-Renew';
$_LANG['admin.home.index.widgets.automated_ssl_banner.chip_install'] = 'Auto-Install';
$_LANG['admin.home.index.widgets.automated_ssl_banner.cta'] = 'Enable Automated SSL';
$_LANG['admin.home.index.widgets.automated_ssl_banner.note'] = 'Powered by the ACME and AIS protocols — set it up once, it runs forever.';
$_LANG['admin.certificate_log.about_title'] = 'What you will find here';
$_LANG['admin.certificate_log.about_intro'] = 'What the module did with each certificate order: ordering, validation, issuing, cPanel installation, reissue, renewal, extra SANs and admin changes.';
$_LANG['admin.certificate_log.about_service'] = 'Filter by service ID, or search a domain or any word of the message.';
$_LANG['admin.certificate_log.about_steps'] = 'The tag at the start of a message is the step: [Order], [Validate], [Install], [Reissue], [AutoReissue], [Renew].';
$_LANG['admin.certificate_log.about_types'] = 'Success: step done. Info: progress. Error: step failed, some are retried automatically. Entries stay until you clear them.';
$_LANG['admin.certificate_log.about_other'] = '%%VENDOR%% API errors and cron failures are not recorded here. See the :logs page.';
$_LANG['admin.certificate_log.logs_page'] = 'Logs';
$_LANG['admin.settings.index.widgets.sidebar.logsSettings'] = 'Logs';
$_LANG['admin.settings.index.widgets.logs_settings_widget.title'] = 'Logs';
$_LANG['admin.settings.index.forms.logs_settings_form.logs'] = 'Logs';
$_LANG['admin.settings.index.forms.logs_settings_form.logs_desc'] = 'What the module records. Certificate Log, Technical log and Events are kept in the module; the two WHMCS logs are written into WHMCS and read there. Switching a log off stops new entries; stored entries stay.';
$_LANG['admin.settings.index.providers.general_settings_provider.whmcsModuleLogNoPermission'] = 'The Module Log is switched off in WHMCS and your administrator role cannot turn it on (WHMCS permission ":permission"). Ask an administrator with that permission, or leave WHMCS Module Log on No.';
$_LANG['admin.settings.index.forms.logs_settings_form.certificateLog'] = 'Certificate Log';
$_LANG['admin.settings.index.forms.logs_settings_form.certificateLog_description'] = 'The history of each certificate order (order, validation, issue, installation, reissue, renewal, extra SANs, administrator changes), on the Certificate Log page';
$_LANG['admin.settings.index.forms.logs_settings_form.internalLog'] = 'Technical log (Logs page)';
$_LANG['admin.settings.index.forms.logs_settings_form.internalLog_description'] = 'Technical messages of the module (%%VENDOR%% API and cron errors, notices), on the Logs page. With it off, failures are harder to trace';
$_LANG['admin.settings.index.forms.logs_settings_form.apiLog'] = 'API requests in Module Log';
$_LANG['admin.settings.index.forms.logs_settings_form.apiLog_description'] = 'Add every request to %%VENDOR%% and its answer to the Module Log, so a failed order or sync can be traced. Needs Module Log on. Keys and passwords are masked. Turn it off if the log grows too fast';
$_LANG['admin.settings.index.forms.logs_settings_form.apiLogReads'] = 'Also log successful read requests';
$_LANG['admin.settings.index.forms.logs_settings_form.apiLogReads_description'] = 'By default only failed requests and requests that change something are logged. The crons read every pending order every few minutes, so logging every successful read fills the log quickly. Turn it on only while debugging';
$_LANG['admin.settings.index.forms.logs_settings_form.whmcsActivityLog'] = 'WHMCS Activity Log';
$_LANG['admin.settings.index.forms.logs_settings_form.whmcsActivityLog_description'] = 'Write certificate events (order placed, reissue, validation, installation, cancellation) to the WHMCS Activity Log. WHMCS always keeps that log; this only decides whether the module writes to it';
$_LANG['admin.settings.index.forms.logs_settings_form.moduleLog'] = 'WHMCS Module Log';
$_LANG['admin.settings.index.forms.logs_settings_form.moduleLog_description'] = 'Write the requests to %%VENDOR%% and cPanel and their answers to the WHMCS Module Log (Logs > Module Log). Shows No while the Module Log is switched off in WHMCS. Yes also turns it on in WHMCS, where it records every module; No stops only this module and leaves the WHMCS setting as it is. Which requests are written follows API requests. Passwords and keys are never written';
$_LANG['admin.settings.index.forms.logs_settings_form.save'] = 'Save';
$_LANG['admin.settings.index.forms.logs_settings_form.update_success'] = 'Settings updated successfully';

$_LANG['admin.switcher.yes'] = 'Yes';
$_LANG['admin.switcher.no']  = 'No';

/* ---- Settings screens: page subtitles, section descriptions, the sticky save bar ---- */
$_LANG['admin.savebar.saveChanges']  = 'Save changes';
$_LANG['admin.savebar.noUnsaved']    = 'No unsaved changes';
$_LANG['admin.savebar.unsaved']      = 'Unsaved changes';
$_LANG['admin.savebar.notSaved']     = 'Not saved. Check the highlighted fields and try again.';
$_LANG['admin.savebar.leaveConfirm'] = 'You have unsaved changes. Leave this page and discard them?';

$_LANG['admin.settings.index.widgets.api_settings_widget.subtitle']       = 'Credentials of the certificate authorities you resell';
$_LANG['admin.settings.index.widgets.general_settings_widget.subtitle']   = 'Client area, admin area, service lifecycle and pricing behaviour';
$_LANG['admin.settings.index.widgets.ssl_settings_widget.subtitle']       = 'Certificate validation, ordering, delivery and renewal preferences';
$_LANG['admin.settings.index.widgets.automated_settings_widget.subtitle'] = 'AutoInstall (cPanel), ACME and plan subscriptions';
$_LANG['admin.settings.index.widgets.logs_settings_widget.subtitle']      = 'Choose which logs the module keeps';

$_LANG['admin.settings.index.forms.api_settings_form.tss_desc'] = 'Partner code and auth token of your The SSL Store account. Sandbox values are used in test mode.';
$_LANG['admin.settings.index.forms.api_settings_form.ggs_desc'] = 'Partner code and auth token of your GoGetSSL account.';
$_LANG['admin.settings.index.forms.api_settings_form.connect_ggs'] = 'Connect GoGetSSL products';
$_LANG['admin.settings.index.forms.api_settings_form.connect_ggs_desc'] = 'Also sell GoGetSSL-brand DV, OV and EV certificates, GoGetSSL code signing and LEI codes with your GoGetSSL account. Products TheSSLStore also sells are not offered, so nothing is imported twice.';
$_LANG['admin.settings.index.forms.api_settings_form.connect_tss'] = 'Connect TheSSLStore products';
$_LANG['admin.settings.index.forms.api_settings_form.connect_tss_desc'] = 'Also sell SiteLock, cWatch, CodeGuard and mark certificates (VMC / CMC) with your TheSSLStore account. Products GoGetSSL also sells are not offered, so nothing is imported twice.';
$_LANG['admin.settings.index.forms.api_settings_form.connectOther'] = 'Connect';
$_LANG['admin.settings.index.forms.api_settings_form.connectOther_description'] = 'On: the products above appear on the Products page for import. Off: they are hidden again (only possible while none of them is a WHMCS product).';
$_LANG['admin.settings.index.forms.api_settings_form.buttonsScope'] = 'Save changes and Test Connection work on both accounts on this page: :primary, and :other while Connect is on. The result shows each API separately.';
$_LANG['admin.settings.index.providers.api_settings_provider.disconnectHasProducts'] = '%1$s can not be disconnected: %2$d WHMCS product(s) still use it. Delete or retire them first.';

$_LANG['admin.settings.index.forms.general_settings_form.clientArea_desc'] = 'What clients see on their certificate pages.';
$_LANG['admin.settings.index.forms.general_settings_form.interface_desc']  = 'How the module looks for administrators.';
$_LANG['admin.settings.index.forms.general_settings_form.lifecycle_desc']  = 'What happens to a service when it is terminated or not paid.';
$_LANG['admin.settings.index.forms.general_settings_form.lei'] = 'LEI Codes';
$_LANG['admin.settings.index.forms.general_settings_form.lei_desc'] = 'Company search of the LEI order form.';
$_LANG['admin.settings.index.forms.general_settings_form.openCorporatesToken'] = 'OpenCorporates API Token';
$_LANG['admin.settings.index.forms.general_settings_form.openCorporates'] = 'Company Register Search';
$_LANG['admin.settings.index.forms.general_settings_form.openCorporates_description'] = 'Yes: the LEI order form also searches the company registers of most countries (OpenCorporates, needs an API token). No: it finds only entities that have or had an LEI (GLEIF, free); a saved token is removed.';
$_LANG['admin.settings.index.forms.general_settings_form.openCorporatesToken_description'] = 'Leave empty to keep the saved token.';
$_LANG['admin.settings.index.providers.general_settings_provider.openCorporatesTokenMissing'] = 'Enter the OpenCorporates API token, or switch Company Register Search off.';



$_LANG['admin.settings.index.forms.ssl_settings_form.sslValidation_desc']        = 'Choose how client and contact details are used for validation.';
$_LANG['admin.settings.index.forms.ssl_settings_form.csrGenerator_desc']         = 'Set the defaults for certificate signing requests.';
$_LANG['admin.settings.index.forms.ssl_settings_form.clientMessages']            = 'Client Messages';
$_LANG['admin.settings.index.forms.ssl_settings_form.clientMessages_desc']       = 'Manage the guidance and messages shown to clients.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewals_desc']             = 'Control renewal availability and order processing.';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringAndOneTime']       = 'Recurring and One-time Orders';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringAndOneTime_desc'] = 'Additional SAN pricing for every order, then renewal invoices and expiry reminders for recurring and one-time orders.';
$_LANG['admin.settings.index.forms.ssl_settings_form.autoInstall_desc']          = 'DNS wait, TLS check of the cPanel servers and automatic reissue.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewalsSubscription_desc'] = 'Renewal invoices and reminders for ACME and plan subscriptions and CodeGuard licences.';
$_LANG['admin.log_policy.apiMode_off'] = 'Don\'t log';
$_LANG['admin.log_policy.apiMode_errors'] = 'Failures only';
$_LANG['admin.log_policy.apiMode_changes'] = 'Failures and changes (recommended)';
$_LANG['admin.log_policy.apiMode_all'] = 'Everything, including reads (debugging)';
$_LANG['admin.log_policy.hours_1'] = '1 hour';
$_LANG['admin.log_policy.hours_4'] = '4 hours';
$_LANG['admin.log_policy.hours_12'] = '12 hours';
$_LANG['admin.log_policy.hours_24'] = '24 hours';
$_LANG['admin.log_policy.hours_72'] = '3 days';
$_LANG['admin.settings.index.forms.logs_settings_form.apiLogMode'] = 'API requests';
$_LANG['admin.settings.index.forms.logs_settings_form.apiLogMode_description'] = 'Requests to %%VENDOR%% and its answers. Failures = %%VENDOR%% returned an error or did not answer. Changes = orders, validations, reissues, cancellations. Reads = the crons asking for the status of every pending order every few minutes: they fill the log, so use Everything only while debugging. The same choice decides what is written to the WHMCS Module Log';
$_LANG['admin.settings.index.forms.logs_settings_form.eventLog'] = 'Events';
$_LANG['admin.settings.index.forms.logs_settings_form.eventLog_description'] = 'What the crons and order actions did: status changes, notifications, renewal invoices, price updates. Errors are always recorded';
$_LANG['admin.settings.index.forms.logs_settings_form.debugLogs'] = 'Debug one order';
$_LANG['admin.settings.index.forms.logs_settings_form.debugLogs_desc'] = 'Tracing a problem with an order? Record everything for that service for a limited time, whatever the settings above say, then it returns to normal by itself.';
$_LANG['admin.settings.index.forms.logs_settings_form.debugServices'] = 'Service IDs';
$_LANG['admin.settings.index.forms.logs_settings_form.debugServices_description'] = 'Service numbers separated by commas, for example 71, 58 (the number after # in Related Item). Every %%VENDOR%% request, including reads, and every event of these services is recorded. Leave empty to turn debug mode off';
$_LANG['admin.settings.index.forms.logs_settings_form.debugHours'] = 'Record for';
$_LANG['admin.settings.index.forms.logs_settings_form.debugHours_description'] = 'Saving starts this period again. Debug mode ends by itself afterwards';

// Settings > Finance (FinancePolicy, RenewalPrices)
$_LANG['admin.settings.index.widgets.finance_settings_widget.subtitle'] = 'Prices, margins, renewals, currency and billing rules';
$_LANG['admin.settings.index.forms.finance_settings_form.pricing'] = 'Pricing';
$_LANG['admin.settings.index.forms.finance_settings_form.profitMargin'] = 'Default margin';
$_LANG['admin.settings.index.forms.finance_settings_form.minProfit'] = 'Minimum profit per certificate';
$_LANG['admin.settings.index.forms.finance_settings_form.minProfit_description'] = 'In USD (or your default currency when WHMCS has no USD). A certificate always earns at least this much over its cost, whatever the margin says: 30% of a 6.00 certificate is only 1.80. Not applied to SAN options. 0 = off';
$_LANG['admin.settings.index.forms.finance_settings_form.termMarginStep'] = 'Lower margin per extra year';
$_LANG['admin.settings.index.forms.finance_settings_form.termMarginStep_description'] = 'The margin of 2 and 3 year terms is lowered by this much per extra year (margin 30, step 5: 1 year 30%, 2 years 25%, 3 years 20%), so long terms stay competitive. Never below 0. 0 = the same margin for every term';
$_LANG['admin.settings.index.forms.finance_settings_form.priceRounding'] = 'Price rounding';
$_LANG['admin.settings.index.forms.finance_settings_form.priceRounding_description'] = 'Rounds every calculated price up to a clean ending. Rounding never lowers a price';
$_LANG['admin.settings.index.forms.finance_settings_form.keepMarginOnSync'] = 'Keep margin when costs change';
$_LANG['admin.settings.index.forms.finance_settings_form.keepMarginOnSync_description'] = 'Products with manual prices (Auto off on the Pricing page) follow reseller cost changes, so their margin stays the same';
$_LANG['admin.settings.index.providers.finance_settings_provider.rounding_none'] = 'No rounding (13.37)';
$_LANG['admin.settings.index.providers.finance_settings_provider.rounding_99'] = 'Up to .99 (13.99)';
$_LANG['admin.settings.index.providers.finance_settings_provider.rounding_95'] = 'Up to .95 (13.95)';
$_LANG['admin.settings.index.providers.finance_settings_provider.rounding_whole'] = 'Up to a whole number (14.00)';
$_LANG['admin.settings.index.providers.finance_settings_provider.rounding_half'] = 'Up to the next half (13.50)';
$_LANG['admin.settings.index.forms.finance_settings_form.belowCost'] = 'Below-cost protection';
$_LANG['admin.settings.index.forms.finance_settings_form.belowCost_desc'] = 'A price can fall below your reseller cost after a vendor price increase or an exchange rate move. Checked after every price update.';
$_LANG['admin.settings.index.forms.finance_settings_form.belowCostAction'] = 'When a price is below cost';
$_LANG['admin.settings.index.forms.finance_settings_form.belowCostAction_description'] = 'Raise the price: the price is set to the normal price of the product (cost + its margin, minimum profit and rounding). Manual and automatic prices alike';
$_LANG['admin.settings.index.forms.finance_settings_form.belowCostEmail'] = 'E-mail the administrators';
$_LANG['admin.settings.index.forms.finance_settings_form.belowCostEmail_description'] = 'List of the prices below cost (or of the prices raised), sent once per change';
$_LANG['admin.settings.index.providers.finance_settings_provider.belowCost_notify'] = 'Tell me only';
$_LANG['admin.settings.index.providers.finance_settings_provider.belowCost_raise'] = 'Raise the price automatically';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPrices'] = 'Renewal prices of existing services';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPriceMode'] = 'Existing services renew at';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPriceClientEmail'] = 'E-mail the client before a price goes up';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPriceClientEmail_description'] = 'Sent when the renewal price of a service is raised. Lowered prices are not announced';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPriceEmailText'] = 'Price change e-mail';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPriceEmailText_description'] = 'WHMCS product e-mail merge fields work ({$client_first_name}, {$service_product_name}, {$service_domain}, {$service_next_due_date}, {$signature}), plus {$old_price} and {$new_price}';
$_LANG['admin.settings.index.forms.finance_settings_form.currency'] = 'Currency';
$_LANG['admin.settings.index.forms.finance_settings_form.currency_desc'] = 'The reseller cost is in USD. Other currencies are converted with the WHMCS exchange rates (Setup > Payments > Currencies).';
$_LANG['admin.settings.index.forms.finance_settings_form.rateSource'] = 'Exchange rate USD to your default currency';
$_LANG['admin.settings.index.forms.finance_settings_form.rateSource_description'] = 'WHMCS has no USD currency, so the module converts the cost itself. Daily rate: updated from the European Central Bank before every price update';
$_LANG['admin.settings.index.forms.finance_settings_form.rate'] = 'Rate';
$_LANG['admin.settings.index.forms.finance_settings_form.rate_description'] = '1 USD = this many units of your default currency. With the daily rate it is filled in automatically';
$_LANG['admin.settings.index.forms.finance_settings_form.currencyBuffer'] = 'Currency safety buffer';
$_LANG['admin.settings.index.forms.finance_settings_form.currencyBuffer_description'] = 'Added to prices in currencies other than USD, so an exchange rate move between two price updates does not eat your margin. 0 = off';
$_LANG['admin.settings.index.providers.finance_settings_provider.rateSource_manual'] = 'Fixed rate (entered below)';
$_LANG['admin.settings.index.providers.finance_settings_provider.rateSource_ecb'] = 'Daily rate (European Central Bank)';
$_LANG['admin.settings.index.forms.finance_settings_form.billing'] = 'Billing';
$_LANG['admin.settings.index.forms.finance_settings_form.billing_desc'] = 'Unpaid certificates are not terminated by the module: WHMCS does it with its own rule (Setup > Automation Settings > Suspension & Termination, "Terminate after X days"), and terminating a service also cancels its order at the vendor (Settings > General > Service Lifecycle). Unpaid ACME and plan subscriptions are cancelled before they renew: Settings > Automated SSL. Renewal invoices and expiry reminders are on Settings > SSL Certificates and Automated SSL.';
$_LANG['admin.settings.index.forms.finance_settings_form.balance'] = 'Reseller balance';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPrices_desc'] = 'When you change a price, WHMCS keeps charging existing services the price they were ordered with. Choose what existing services pay at their next renewal (checked after every price update; invoices that already exist do not change):';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPoint_never'] = 'Keep the ordered price:';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPoint_never_text'] = 'clients always renew at the price they first paid. Safe for clients, but if your cost goes up you can end up selling below cost.';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPoint_belowCost'] = 'Update only when below cost (recommended):';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPoint_belowCost_text'] = 'a service keeps its price until that price no longer covers your reseller cost, then it moves to the current price. Loyal clients keep their price, you never lose money.';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPoint_always'] = 'Always the current price:';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPoint_always_text'] = 'every service renews at today\'s price list, up and down, including services you gave a special price.';
$_LANG['admin.settings.index.forms.finance_settings_form.renewalPriceMode_description'] = 'The current price is the product price, its SAN options and promotion today, with the client\'s markup';
$_LANG['admin.settings.index.providers.finance_settings_provider.renewal_never'] = 'Keep the ordered price';
$_LANG['admin.settings.index.providers.finance_settings_provider.renewal_belowCost'] = 'Update only when below cost';
$_LANG['admin.settings.index.providers.finance_settings_provider.renewal_always'] = 'Always the current price';
$_LANG['admin.settings.index.forms.finance_settings_form.balance_desc'] = 'Certificate orders are paid from your balance at the certificate vendor. If the balance runs out, paid orders can not be issued and your clients wait for their certificates.';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceAlert'] = 'E-mail me when an order fails for lack of funds';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceAlert_description'] = 'You get an e-mail as soon as the vendor refuses an order because the balance is too low, so you can top up and send the order again. At most one e-mail every 6 hours';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceThreshold'] = 'Warn me when the money left is below (:currency)';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceThresholdBrand'] = ':brand account: warn me when the money left is below (:currency)';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceThreshold_description'] = 'The balance is read every hour. Below this amount the WHMCS administrators get an e-mail, at most one a day while it stays low. Prepaid accounts: the balance counts; credit accounts: the credit left (balance + credit limit); monthly invoice accounts are never stopped by the balance. You also get an e-mail when the account is no longer active. 0 = off';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceNow'] = ':brand account: balance :balance (prepaid).';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceNowCredit'] = ':brand account: you have a credit line available: :left (credit limit :limit, balance :balance).';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceNowCreditNoLimit'] = ':brand account: balance :balance, credit without a limit - nothing to warn about.';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceNowInvoice'] = ':brand account: balance :balance, paid by monthly invoice - a low balance does not stop orders, so there is no warning.';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceUpdated'] = 'Updated at :time';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceNotChecked'] = ':brand account: the balance has not been read yet. It is read when you save this page and then every hour.';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceError'] = ':brand account: the balance could not be read: :error';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceErrorLast'] = 'The last reading failed: :error';
$_LANG['admin.settings.index.forms.finance_settings_form.balanceInactive'] = 'Account status: :status - orders are refused until the account is active again.';
$_LANG['admin.settings.index.forms.finance_settings_form.pricing_desc'] = 'The default rules for turning your reseller cost into a selling price. They apply to products with automatic pricing, to Apply margin on the Pricing page, to the product import and to new SAN options.';
$_LANG['admin.settings.index.forms.finance_settings_form.rulesIntro'] = 'Other settings also change what clients pay. What is set there now:';
$_LANG['admin.settings.index.forms.finance_settings_form.rulesAuto'] = 'Pricing page:';
$_LANG['admin.settings.index.forms.finance_settings_form.rulesProducts'] = 'Products page:';
$_LANG['admin.settings.index.forms.finance_settings_form.rulesMarkups'] = 'Markups:';
$_LANG['admin.settings.index.forms.finance_settings_form.rulesMarkupsGlobal'] = 'Markups:';
$_LANG['admin.settings.index.forms.finance_settings_form.rulesMarkupsNone'] = 'Markups:';
$_LANG['admin.settings.index.forms.finance_settings_form.rulesMarkupsNone_text'] = 'no markups, clients pay the prices calculated here.';
$_LANG['admin.settings.index.forms.finance_settings_form.openPricing'] = 'Open Pricing';
$_LANG['admin.settings.index.forms.finance_settings_form.openProducts'] = 'Open Products';
$_LANG['admin.settings.index.forms.finance_settings_form.openMarkups'] = 'Open Markups';
$_LANG['admin.settings.index.forms.finance_settings_form.profitMargin_description'] = 'Added on top of the reseller cost for products with automatic pricing that have no margin of their own. 0 sells at cost';
$_LANG['admin.settings.index.forms.finance_settings_form.rulesAuto_text'] = 'automatic pricing (uses the margin below): :auto, manual prices (not changed by this margin): :manual.';
$_LANG['admin.settings.index.forms.finance_settings_form.rulesProducts_text'] = 'products with their own margin, which replaces the default margin below: :count.';
$_LANG['admin.settings.index.forms.finance_settings_form.rulesMarkups_text'] = 'markups that add a percentage on top of the price for chosen clients or products, at checkout and on renewals: :count.';
$_LANG['admin.settings.index.forms.finance_settings_form.rulesMarkupsGlobal_text'] = '+:global% for all clients on all products (rules in total: :count). It is added on top of every price at checkout and on renewals, so clients pay more than the prices calculated here.';
$_LANG['admin.settings.index.forms.ssl_settings_form.useDefaultWebServer'] = 'Skip the web server question';
$_LANG['admin.settings.index.forms.ssl_settings_form.useDefaultWebServer_description'] = 'Yes: clients are not asked which web server they use when they configure the certificate (Other is recorded). No: clients choose their web server (Apache, IIS, cPanel ...) from the WHMCS list during configuration; the choice is shown on the service. The certificate is the same either way';
$_LANG['admin.settings.index.forms.ssl_settings_form.ordering_desc'] = 'Whether clients are asked about their web server, and the subscriber agreement they accept before the order is placed.';
$_LANG['admin.settings.index.forms.ssl_settings_form.requireAgreement_description'] = 'The client has to accept the subscriber agreement of the product\'s certificate authority before the order is placed. The agreement below is chosen automatically from the product\'s brand';
$_LANG['admin.settings.index.forms.ssl_settings_form.dcvScopeChoice'] = 'Let clients choose the DCV scope';
$_LANG['admin.settings.index.forms.ssl_settings_form.dcvScopeChoice_description'] = 'Single-domain TheSSLStore DigiCert products only (TheSSLStore does not accept a scope on products with SANs). Yes: when configuring the certificate, the client chooses whether DigiCert validates the base domain (one validation also covers the names under it) or only the exact name ordered. No: the DigiCert account default applies. GoGetSSL and Sectigo products are not affected.';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreement_sectigo'] = 'Sectigo agreement (Sectigo, Comodo, PositiveSSL, InstantSSL, EssentialSSL)';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreement_digicert'] = 'DigiCert agreement (DigiCert, GeoTrust, RapidSSL, Thawte)';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreement_gogetssl'] = 'GoGetSSL agreement';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreement_other'] = 'Other certificate authorities';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementUrl_sectigo'] = 'Agreement link';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementUrl_digicert'] = 'Agreement link';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementUrl_gogetssl'] = 'Agreement link';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementUrl_sectigo_description'] = 'Opened from the checkbox the client ticks. Empty = the agreement name without a link';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementUrl_digicert_description'] = 'Opened from the checkbox the client ticks. Empty = the agreement name without a link';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementUrl_gogetssl_description'] = 'Opened from the checkbox the client ticks. Empty = the agreement name without a link';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementText_sectigo'] = 'Text above the checkbox';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementText_digicert'] = 'Text above the checkbox';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementText_gogetssl'] = 'Text above the checkbox';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementText_sectigo_description'] = 'Optional, HTML allowed. Empty = the text for other certificate authorities below';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementText_digicert_description'] = 'Optional, HTML allowed. Empty = the text for other certificate authorities below';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementText_gogetssl_description'] = 'Optional, HTML allowed. Empty = the text for other certificate authorities below';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementText'] = 'Text above the checkbox';
$_LANG['admin.settings.index.forms.ssl_settings_form.agreementText_description'] = 'Optional, HTML allowed. Shown for products of any other certificate authority, and for the authorities above that have no text of their own';
$_LANG['admin.settings.index.forms.ssl_settings_form.delivery_desc'] = 'The download buttons clients see once their certificate is issued. Each one gives the same certificate, packed the way a type of server expects. Turn off the ones your clients do not need; if all are off, the ZIP with everything is offered.';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_zip'] = 'Everything in one ZIP';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_zip_description'] = 'One ZIP with all the files below (certificate, CA bundle, chained certificate, .p7b). The safe choice when you do not know the client\'s server';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_crt'] = 'Certificate only';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_crt_description'] = 'The client\'s certificate alone (.crt), without the intermediate certificates. For control panels that ask for the certificate and the CA bundle in separate fields (cPanel, Plesk, DirectAdmin)';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_ca'] = 'Intermediate certificates (CA bundle)';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_ca_description'] = 'Only the certificate authority\'s intermediate certificates (.ca-bundle). Installed together with the certificate; browsers show errors when they are missing';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_fullchain'] = 'Certificate with intermediates (full chain)';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_fullchain_description'] = 'Certificate and intermediates in one file (.fullchain.crt). For most modern servers and tools: HAProxy, load balancers, Caddy, newer Apache';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_nginx'] = 'Nginx';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_nginx_description'] = 'Same content as the full chain, named for Nginx (.chained.crt), the file the ssl_certificate line points to';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_apache'] = 'Apache';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_apache_description'] = 'A ZIP with the certificate and the CA bundle as two files, for Apache\'s SSLCertificateFile and SSLCertificateChainFile';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_pkcs7'] = 'Windows IIS / Tomcat';
$_LANG['admin.settings.index.forms.ssl_settings_form.downloadFormat_pkcs7_description'] = 'Certificate and intermediates in one PKCS#7 file (.p7b), the format Windows (IIS, Exchange) and Java servers (Tomcat) import';
$_LANG['admin.settings.index.forms.general_settings_form.sidebarTemplates'] = 'Show the SSL menu on';
$_LANG['admin.settings.index.forms.general_settings_form.sidebarTemplates_description'] = 'The SSL Certificates menu in the client area sidebar (certificates by status, by domain, SSL tools). Choose the pages it appears on; leave empty to show it on every page except the client home page, which has its own SSL panel. A page that is not in the list can be added by typing its WHMCS template name';
$_LANG['admin.settings.index.forms.general_settings_form.sidebarTemplates_placeholder'] = 'Every page except the client home page';
$_LANG['admin.settings.index.providers.general_settings_provider.page_clientareahome'] = 'Client home page';
$_LANG['admin.settings.index.providers.general_settings_provider.page_clientareaproducts'] = 'My Services';
$_LANG['admin.settings.index.providers.general_settings_provider.page_clientareaproductdetails'] = 'Service details';
$_LANG['admin.settings.index.providers.general_settings_provider.page_clientareadomains'] = 'My Domains';
$_LANG['admin.settings.index.providers.general_settings_provider.page_clientareadomaindetails'] = 'Domain details';
$_LANG['admin.settings.index.providers.general_settings_provider.page_clientareainvoices'] = 'My Invoices';
$_LANG['admin.settings.index.providers.general_settings_provider.page_supportticketslist'] = 'My Tickets';
$_LANG['admin.settings.index.providers.general_settings_provider.page_viewticket'] = 'Ticket details';
$_LANG['admin.settings.index.providers.general_settings_provider.page_clientareadetails'] = 'Account details';
$_LANG['admin.settings.index.providers.general_settings_provider.page_knowledgebase'] = 'Knowledgebase';
$_LANG['admin.settings.index.providers.general_settings_provider.page_announcements'] = 'Announcements';
$_LANG['admin.configuration.content.step2.hint_storage'] = 'PHP must be able to write to the module\'s storage folder (:subject) and its subfolders app, crons and logs. Usually the files were unpacked or uploaded with permissions that only let their owner write, while PHP runs as another user.';
$_LANG['admin.configuration.content.step2.command_hint'] = 'Run this on the server (SSH, as the file owner or root), then reload this page:';

$_LANG['admin.settings.index.forms.ssl_settings_form.terminateUnpaidSubscriptions'] = 'Terminate Unpaid Subscriptions';
$_LANG['admin.settings.index.forms.ssl_settings_form.terminateUnpaidSubscriptions_description'] = 'When the renewal invoice is still unpaid after its due date, the subscription is cancelled at the vendor before it renews and the service is terminated. The renewal invoice is due the day before the subscription renews.';
$_LANG['admin.settings.index.forms.ssl_settings_form.sanUpgradePricing'] = 'Additional SAN Pricing';
$_LANG['admin.settings.index.forms.ssl_settings_form.sanUpgradePricing_description'] = 'Price of SANs a client adds after the order. Full price: the SAN price for the whole billing period. Prorated: only the time left until the next due date. One-time orders always pay the full SAN price.';
$_LANG['admin.settings.index.providers.ssl_settings_provider.sanUpgradePricing_full'] = 'Full price for the billing period';
$_LANG['admin.settings.index.providers.ssl_settings_provider.sanUpgradePricing_prorated'] = 'Prorated to the next due date';
$_LANG['admin.settings.index.forms.ssl_settings_form.autoInstallReportEmail'] = 'AutoInstall Report E-mail';
$_LANG['admin.settings.index.forms.ssl_settings_form.autoInstallReportEmail_description'] = 'A daily e-mail to the administrators: the certificates AutoInstall installed on cPanel (new orders, renewals, automatic reissues), the ones that failed and must be installed manually, and the ones still waiting for validation after 3 days. Nothing new, no e-mail';
$_LANG['admin.settings.index.forms.ssl_settings_form.subscriptionSlotPricing'] = '"Buy More Domains" Price';
$_LANG['admin.settings.index.forms.ssl_settings_form.subscriptionSlotPricing_description'] = 'Price of domains (slots) a client buys during the subscription period. Prorated: the yearly price for the days left until the next renewal. Full price: the yearly price, whenever they are bought. The renewal always charges the full yearly price for all domains.';
$_LANG['admin.settings.index.providers.ssl_settings_provider.subscriptionSlotPricing_prorated'] = 'Prorated to the next renewal';
$_LANG['admin.settings.index.providers.ssl_settings_provider.subscriptionSlotPricing_full'] = 'Full yearly price';

// renewal invoices and renewals (1.5.0)
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringDaysBeforeExpiry_description'] = 'The renewal invoice is created this many days before the order ends - never the certificate\'s own expiry. At most 30: a CA carries over no more than 30 days of the old certificate, so a client who renewed earlier would lose the difference.';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringPaymentTerm'] = 'Payment Term (Days)';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringPaymentTerm_description'] = 'The renewal invoice falls due this many days after it is created.';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringDaysBeforeExpirySubscription_description'] = 'The renewal invoice is created this many days before the vendor renews the subscription (at most 30).';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringPaymentTermSubscription'] = 'Payment Term (Days)';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringPaymentTermSubscription_description'] = 'The renewal invoice falls due this many days after it is created. An unpaid renewal is cancelled at the vendor the day before it would renew, so the client keeps the year already paid and you are not charged for the next one.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewOrderViaExistingOrder_description'] = 'On: the renewal stays on the same WHMCS service. Off: it gets a new service and the old one is closed.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewReuseOrderDetails'] = 'Renew With The Same Order Details';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewReuseOrderDetails_description'] = 'On: a paid renewal is ordered at once with the previous CSR, domains and contacts. Off: the client is asked to send them again.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewalCheckCertificateBefore'] = 'Invoice created :lead days before the order ends and due :term days later: :days days before the end.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewalCheckCertificateOn'] = 'Invoice created :lead days before the order ends and due :term days later: on the day the order ends.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewalCheckCertificateAfter'] = 'Invoice created :lead days before the order ends and due :term days later: :days days after the end.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewalCheckSubscriptionBefore'] = 'Invoice created :lead days before the subscription renews and due :term days later: :days days before the renewal.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewalCheckSubscriptionOn'] = 'Invoice created :lead days before the subscription renews and due :term days later: on the day it renews.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewalCheckSubscriptionAfter'] = 'Invoice created :lead days before the subscription renews and due :term days later: :days days after the renewal.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewalDueAfterCertificateEnds'] = 'The invoice falls due :days days after the order ends. A client who pays on the due date renews after the certificate has expired, so the site runs without a valid certificate for up to :days days. It costs you nothing: the renewal is ordered only once it is paid. Suggested: a payment term of :safe days or less.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewalDueDayBeforeRenewal'] = 'The invoice falls due the day before the subscription renews. An unpaid renewal is then cancelled on the renewal day itself, which can be too late to stop the vendor renewing it and charging you. Suggested: a payment term of :safe days or less.';
$_LANG['admin.settings.index.forms.ssl_settings_form.renewalDueAfterSubscriptionRenews'] = 'Risk: the invoice falls due on or after the day the vendor renews the subscription. You are charged for the next year before your client has paid, and an unpaid renewal can only be cancelled after that. Suggested: a payment term of :safe days or less.';
$_LANG['admin.settings.index.forms.ssl_settings_form.recurringCreateAutomaticRenewalInvoice_description'] = 'On: the module creates the renewal invoices, from the days set below, and WHMCS\'s own invoicing is held back for these services - one invoice per renewal. Off: WHMCS invoices renewals by its own Invoice Generation setting, without the 30-day limit.';
$_LANG['admin.emails.name_renewal_details_required'] = 'Renewal details required';
$_LANG['admin.emails.when_renewal_details_required'] = 'Sent when a renewal is paid and the client has to submit the details again (CSR, domains, contacts) - "Renew With The Same Order Details" is off, or the vendor refused the previous details.';

// renewal paid but still pending (1.5.2)
$_LANG['admin.settings.index.forms.ssl_settings_form.pendingPaymentWaitSubscription'] = 'Renewal Paid But Still Pending';
$_LANG['admin.settings.index.forms.ssl_settings_form.pendingPaymentWaitSubscription_description'] = 'A renewal the client paid whose payment has not cleared yet ("Payment Pending") when its invoice falls due. Treat as unpaid: the subscription is cancelled the day before the vendor renews it, as for an unpaid renewal. Wait: it is not cancelled for that many days. A "Payment Pending" invoice is never cancelled by the module.';
$_LANG['admin.settings.index.forms.ssl_settings_form.pendingWaitSubscriptionRisk'] = 'Waiting for pending payments: the vendor renews the subscription and charges you before a pending payment has cleared. If the payment then fails, the charge stays with you.';
$_LANG['admin.settings.index.providers.ssl_settings_provider.pendingWait_0'] = 'Treat as unpaid';
$_LANG['admin.settings.index.providers.ssl_settings_provider.pendingWait_3'] = 'Wait 3 days for it to clear';
$_LANG['admin.settings.index.providers.ssl_settings_provider.pendingWait_7'] = 'Wait 7 days for it to clear';
$_LANG['admin.settings.index.providers.ssl_settings_provider.pendingWait_14'] = 'Wait 14 days for it to clear';
$_LANG['admin.settings.index.providers.ssl_settings_provider.pendingWait_30'] = 'Wait 30 days for it to clear';

// migration: products without a gateway match, automatic rollback (1.7.0)
$_LANG['admin.migration.map_title'] = ':n legacy products have no equivalent at the certificate provider';
$_LANG['admin.migration.map_intro'] = 'Choose for each one before starting: an alternative product (existing certificates keep working and are renewed as the new product), or keep its certificates as records. The legacy module is not kept for them.';
$_LANG['admin.migration.map_col_legacy'] = 'Legacy product';
$_LANG['admin.migration.map_col_services'] = 'Services';
$_LANG['admin.migration.map_col_choice'] = 'Migrate as';
$_LANG['admin.migration.map_services'] = ':active active, :awaiting awaiting configuration, :other other';
$_LANG['admin.migration.map_choose'] = '- choose -';
$_LANG['admin.migration.map_record'] = 'Keep as a record only (no renewal)';
$_LANG['admin.migration.map_same_brand'] = 'Same brand';
$_LANG['admin.migration.map_all_products'] = 'All products';
$_LANG['admin.migration.map_unsupported'] = 'This product type is not supported by the module: its certificates can only be kept as records.';
$_LANG['admin.migration.map_record_hint'] = 'Record only: the certificate and its order details stay visible to the client and to you, but it can not be renewed, reissued or configured, it is never invoiced for a renewal, and the product can not be ordered again. Certificates awaiting configuration can never be configured then - map those products to an alternative where you can.';
$_LANG['admin.migration.auto_rollback'] = 'This migration stopped and was rolled back automatically: :reason. The legacy module works as before. Download the error report and send it to support.';
$_LANG['admin.migration.btn_error_report'] = 'Download error report';
$_LANG['admin.migration.map_quiet'] = ':n more legacy products without an equivalent have no active or unconfigured certificates: they are kept as retired records (nothing to choose)';

// setup wizard: migration step (1.7.0)
$_LANG['instalation.wizard.step7_name'] = 'Migration';
$_LANG['instalation.wizard.step7_desc'] = 'Move the legacy module';
$_LANG['admin.configuration.content.step7.step7_title'] = 'Migration';
$_LANG['admin.migration.wizard_done'] = 'The migration is complete: the certificates of the legacy module are now managed here, and the legacy module is switched off.';
$_LANG['admin.migration.wizard_continue'] = 'Continue';
$_LANG['admin.migration.wizard_later_hint'] = 'You can also run the migration later from Addons > Migration; until then the legacy module keeps working.';
$_LANG['admin.migration.wizard_later'] = 'Migrate later';
$_LANG['admin.configuration.content.step6.migration_pending'] = 'The migration of the legacy module has not been run yet: both modules are active until you run it from <b>Addons > Migration</b>.';
$_LANG['admin.migration.nothing_left'] = 'Nothing left to migrate: the products and certificates of this legacy module were moved by the migration above.';
$_LANG['admin.migration.hero_title'] = 'Move your certificates to :module';
$_LANG['admin.migration.hero_done_title'] = 'Your certificates are on :module';
$_LANG['admin.migration.hero_from'] = 'From :legacy · :services active services, :subscriptions subscriptions, :autoinstall AutoInstall sites';
$_LANG['admin.migration.hero_promise'] = 'Your clients keep their certificates: nothing is ordered or charged again, and you can undo the move for :days days.';
$_LANG['admin.migration.choose_below'] = 'Choose below';
$_LANG['admin.migration.btn_preview'] = 'Preview report (CSV)';
$_LANG['admin.migration.more_options'] = 'More options';
$_LANG['admin.migration.more_nokeys_hint'] = 'For cPanel servers this WHMCS cannot reach: AutoInstall sites are moved without their private keys.';
$_LANG['admin.migration.more_keeplegacy_hint'] = 'The old module stays turned on after the move. Turn it off later under System Settings > Addon Modules.';
$_LANG['admin.migration.more_skip_hint'] = 'Nothing is moved: both modules work side by side. You can still migrate later.';
$_LANG['admin.migration.steps_title'] = 'What happens when you click Start migration';
$_LANG['admin.migration.steps_hint'] = 'Keep this page open until it finishes. Clients can still see their certificates; changes to them are paused until the move is done.';
$_LANG['admin.migration.step_pause'] = 'Pause the old module';
$_LANG['admin.migration.step_pause_text'] = 'Its crons, hooks and buttons stop, so nothing changes during the move.';
$_LANG['admin.migration.step_backup'] = 'Back up';
$_LANG['admin.migration.step_backup_text'] = 'Its tables and every WHMCS row the move changes. Kept :days days.';
$_LANG['admin.migration.step_move'] = 'Move services';
$_LANG['admin.migration.step_move_text'] = 'Products, orders and subscriptions.';
$_LANG['admin.migration.step_move_text_keys'] = 'Products, orders, subscriptions and AutoInstall keys from cPanel.';
$_LANG['admin.migration.step_switch'] = 'Switch and check';
$_LANG['admin.migration.step_switch_text'] = 'Orders placed meanwhile are added, then every service is checked.';
$_LANG['admin.migration.step_off'] = 'Turn off the old module';
$_LANG['admin.migration.step_off_text'] = 'Its tables stay, so you can roll back.';
$_LANG['admin.migration.step_keep'] = 'Old module stays on';
$_LANG['admin.migration.step_keep_text'] = 'You chose to keep it active.';
$_LANG['admin.migration.safe_title'] = 'Stays the same';
$_LANG['admin.migration.safe_1'] = 'Certificates keep working; nothing is reordered';
$_LANG['admin.migration.safe_2'] = 'Prices clients pay, invoices and due dates';
$_LANG['admin.migration.safe_3'] = 'Other SSL modules are not touched';
$_LANG['admin.migration.undo_title'] = 'If something goes wrong';
$_LANG['admin.migration.undo_1'] = 'A run that fails undoes itself';
$_LANG['admin.migration.undo_2'] = 'Roll back with one click for :days days, until the first new order or renewal';
$_LANG['admin.migration.undo_3'] = 'Log and error report to download';
$_LANG['admin.migration.details_title'] = 'What will be moved';
$_LANG['admin.migration.history_title'] = 'Earlier runs (:n)';
$_LANG['admin.migration.cron_todo'] = 'One thing left: add one cron line on your server';
$_LANG['admin.migration.cron_ok_title'] = 'Cron jobs: nothing to add';
$_LANG['admin.migration.cron_own_whmcs'] = 'The module\'s jobs run from the WHMCS cron that is already set up. They need no cron line of their own.';
$_LANG['admin.migration.cron_own_line'] = 'The WHMCS cron cannot start the module\'s jobs every 5 minutes on this server. Add this one line; it runs all of them:';
$_LANG['admin.migration.cron_legacy_retired'] = 'The old module\'s cron line no longer does anything: every service has moved, so the module stops it. Remove it when convenient:';
$_LANG['admin.migration.cron_legacy_kept'] = 'Keep the old module\'s cron line: some services are still on the old module and need it:';

// main domain choice of FLEX products
$_LANG['admin.pricing_grid.item_main_wildcard'] = 'Wildcard main domain (extra)';

// Settings > Email notifications
$_LANG['admin.settings.index.widgets.sidebar.emailSettings'] = 'Email notifications';
$_LANG['admin.settings.index.widgets.email_settings_widget.title'] = 'Email notifications';
$_LANG['admin.settings.index.widgets.email_settings_widget.subtitle'] = 'Every e-mail the module sends to clients: switch each one on or off. Texts are edited on the Emails page.';
$_LANG['admin.settings.index.widgets.email_settings_widget.col_email'] = 'E-mail';
$_LANG['admin.settings.index.widgets.email_settings_widget.col_when'] = 'Sent when';
$_LANG['admin.settings.index.widgets.email_settings_widget.col_status'] = 'Status';
$_LANG['admin.settings.index.widgets.email_settings_widget.enabled'] = 'enabled';
$_LANG['admin.settings.index.widgets.email_settings_widget.edit'] = 'Edit';
$_LANG['admin.emails.name_document_signing_configuration_required'] = 'Document signing: order details required';
$_LANG['admin.emails.when_document_signing_configuration_required'] = 'Sent when a document signing service is created: the client enters the organization, administrator and token choice.';
$_LANG['admin.emails.name_document_signing_certificate_issued'] = 'Document signing certificate issued';
$_LANG['admin.emails.when_document_signing_certificate_issued'] = 'Sent when the certificate authority issues the document signing certificate.';
$_LANG['admin.emails.name_lei_configuration_required'] = 'LEI: order details required';
$_LANG['admin.emails.when_lei_configuration_required'] = 'Sent when an LEI service is created or its renewal needs the client: the client enters the legal entity and the signing person.';
$_LANG['admin.emails.name_lei_issued'] = 'LEI issued';
$_LANG['admin.emails.when_lei_issued'] = 'Sent when the LEI issuer issues or renews the LEI code.';
$_LANG['admin.emails.name_codeguard_licence_ready'] = 'CodeGuard licence ready';
$_LANG['admin.emails.when_codeguard_licence_ready'] = 'Sent when a CodeGuard licence is set up, with the way to its dashboard.';
$_LANG['admin.emails.name_hackerguardian_pci_configuration_required'] = 'HackerGuardian PCI: order details required';
$_LANG['admin.emails.when_hackerguardian_pci_configuration_required'] = 'Sent when a HackerGuardian PCI service is created: the client enters the organization and the administrator of the scan account.';
$_LANG['admin.emails.name_hackerguardian_pci_scan_account_ready'] = 'HackerGuardian PCI scan account ready';
$_LANG['admin.emails.when_hackerguardian_pci_scan_account_ready'] = 'Sent when the scan account is created, with its username and the sign-in page (the password is on the service page only).';
$_LANG['admin.emails.name_mark_certificate_enrolment'] = 'Mark certificate: enrolment link';
$_LANG['admin.emails.when_mark_certificate_enrolment'] = 'Sent when a mark certificate (VMC / CMC) is ordered after payment: the link to the enrolment page of the certificate authority, where the client enters the organization, the logo and the trademark.';

// certificate revoked / expired e-mails
$_LANG['admin.emails.name_certificate_revoked'] = 'Certificate revoked';
$_LANG['admin.emails.when_certificate_revoked'] = 'Sent when the sync finds the certificate revoked by the certificate authority; the service is cancelled.';
$_LANG['admin.emails.name_certificate_expired'] = 'Certificate expired';
$_LANG['admin.emails.when_certificate_expired'] = 'Sent when the sync finds the certificate expired and not renewed; the service is terminated.';

// certificates sold as product addons
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.action_sellAsAddon'] = 'Sell as product addon';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.confirm_sell_as_addon'] = 'Create a WHMCS product addon that sells this certificate (same name and prices)? Product addons can not carry configurable options: extra SANs and the FLEX wildcard choice are not sold with it. You choose the products it is offered with on the next page.';
$_LANG['admin.products.index.data_tables.products.array_data_provider.data_table.product_addon'] = 'Product addon #:id';

// Catalogue sync (M-16)
$_LANG['admin.settings.index.forms.products_settings_form.catalogueSync'] = 'Catalogue sync';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueSync_desc'] = 'Every night the module compares the provider\'s product list with the previous one. Every change is listed on the Products page (tab "Catalogue changes"). The mode decides what the module changes by itself:';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueMode_manual'] = 'Manually:';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueMode_manual_text'] = 'nothing is changed, every change is only reported.';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueMode_alterations'] = 'Only alterations:';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueMode_alterations_text'] = 'products that changed are updated (SAN options, product settings); new and discontinued products are only reported.';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueMode_alterations_removal'] = 'Alterations and removal:';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueMode_alterations_removal_text'] = 'also retires products the provider stopped selling (missing on two different days). A product with active services is only hidden from the order form; its services keep working.';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueMode_all'] = 'All:';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueMode_all_text'] = 'also imports new products, hidden and with the default margin, into a hidden group for you to review before they go on sale.';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueSyncMode'] = 'Sync mode';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueSyncMode_description'] = 'What the nightly sync may change by itself. The Re-sync button on the Products page always updates the products.';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueChangesEmail'] = 'E-mail the administrators';
$_LANG['admin.settings.index.forms.products_settings_form.catalogueChangesEmail_description'] = 'A summary of the changes and of what the module did, sent after the nightly sync. No changes, no e-mail';
$_LANG['admin.settings.index.providers.products_settings_provider.catalogueSync_manual'] = 'Manually';
$_LANG['admin.settings.index.providers.products_settings_provider.catalogueSync_alterations'] = 'Only alterations';
$_LANG['admin.settings.index.providers.products_settings_provider.catalogueSync_alterations_removal'] = 'Alterations and removal';
$_LANG['admin.settings.index.providers.products_settings_provider.catalogueSync_all'] = 'All (also import new products)';
$_LANG['admin.products.productsTab'] = 'Products';
$_LANG['admin.products.catalogueTab'] = 'Catalogue changes';
$_LANG['admin.products.show_label'] = 'Show';
$_LANG['admin.products.show_all'] = 'All';
$_LANG['admin.products.show_imported'] = 'Imported';
$_LANG['admin.products.show_not_imported'] = 'Not imported';
$_LANG['admin.products.type_label'] = 'Validation';
$_LANG['admin.products.type_all'] = 'All types';
$_LANG['admin.products.type_dv'] = 'DV';
$_LANG['admin.products.type_ov'] = 'OV';
$_LANG['admin.products.type_ev'] = 'EV';
$_LANG['admin.products.type_other'] = 'Other';
$_LANG['admin.products.catalogue_intro'] = 'Changes in the provider\'s product list over the last :days days, newest first, and what the module did about them.';
$_LANG['admin.products.catalogue_mode'] = 'Sync mode: :mode.';
$_LANG['admin.products.catalogue_settings'] = 'Change the sync mode';
$_LANG['admin.products.catalogue_empty'] = 'No changes in the provider\'s product list yet. The nightly sync records every new, changed and discontinued product here.';
$_LANG['admin.products.catalogue_date'] = 'Date';
$_LANG['admin.products.catalogue_type'] = 'Type';
$_LANG['admin.products.catalogue_product'] = 'Product';
$_LANG['admin.products.catalogue_change'] = 'Change';
$_LANG['admin.products.catalogue_before'] = 'Before';
$_LANG['admin.products.catalogue_now'] = 'Now';
$_LANG['admin.products.catalogue_action'] = 'What the module did / what to do';

// Module update (App\Libs\Update)
$_LANG['admin.module_update.title'] = 'Module update';
$_LANG['admin.module_update.notice_checked'] = 'Checked for a new release.';
$_LANG['admin.module_update.notice_installed'] = 'The module was updated to version :version.';
$_LANG['admin.module_update.notice_rolled_back'] = 'Version :version is back in place.';
$_LANG['admin.module_update.installing'] = 'Installing version :version';
$_LANG['admin.module_update.step_prepare'] = 'Download and verify the release';
$_LANG['admin.module_update.step_backup'] = 'Back up the running version';
$_LANG['admin.module_update.step_install'] = 'Install, upgrade and check';
$_LANG['admin.module_update.installing_wait'] = 'Keep this page open. Each step continues on its own; the module stays usable until the last one, which takes a few seconds.';
$_LANG['admin.module_update.never'] = 'never';
$_LANG['admin.module_update.installed'] = 'Installed version';
$_LANG['admin.module_update.newest'] = 'Newest release';
$_LANG['admin.module_update.release_page'] = 'Release notes';
$_LANG['admin.module_update.checked'] = 'Last checked';
$_LANG['admin.module_update.check_now'] = 'Check now';
$_LANG['admin.module_update.available'] = 'Version :version is available';
$_LANG['admin.module_update.checks'] = 'Server checks';
$_LANG['admin.module_update.check_signing'] = 'Release signature can be verified';
$_LANG['admin.module_update.check_verified'] = 'Release verified';
$_LANG['admin.module_update.check_manual'] = 'Release can be installed automatically';
$_LANG['admin.module_update.check_php'] = 'PHP version';
$_LANG['admin.module_update.check_whmcs'] = 'WHMCS version';
$_LANG['admin.module_update.check_extensions'] = 'PHP extensions';
$_LANG['admin.module_update.check_os'] = 'Operating system';
$_LANG['admin.module_update.check_writable'] = 'Module folders writable';
$_LANG['admin.module_update.check_disk'] = 'Module folders on one disk';
$_LANG['admin.module_update.check_space'] = 'Free disk space';
$_LANG['admin.module_update.check_opcache'] = 'OPcache';
$_LANG['admin.module_update.check_idle'] = 'No other update running';
$_LANG['admin.module_update.check_loopback'] = 'Server can check the new version';
$_LANG['admin.module_update.check_changes'] = 'No files changed by hand';
$_LANG['admin.module_update.install_info'] = 'The release is signed and checked file by file before anything is replaced. The running version is backed up first; if the new one does not start, the previous one is put back by itself.';
$_LANG['admin.module_update.install'] = 'Install version :version';
$_LANG['admin.module_update.install_confirm'] = 'Install version :version now? The module pauses for a few seconds.';
$_LANG['admin.module_update.full_admin_only'] = 'Only a full administrator can start the update.';
$_LANG['admin.module_update.manual_only'] = 'Automatic update is not possible on this server (see the checks above). Update by hand:';
$_LANG['admin.module_update.cli_hint'] = 'Or update from the command line on the server: it checks the new version itself.';
$_LANG['admin.module_update.download'] = 'download version :version';
$_LANG['admin.module_update.up_to_date'] = 'The module is up to date.';
$_LANG['admin.module_update.rollback_title'] = 'Previous version';
$_LANG['admin.module_update.rollback_unsafe'] = 'This version changed the database in a way the previous version can not work with, so it can not be rolled back automatically.';
$_LANG['admin.module_update.rollback_info'] = 'A backup of version :version is kept. Rolling back puts its files back; settings and data stay as they are.';
$_LANG['admin.module_update.rollback'] = 'Roll back to :version';
$_LANG['admin.module_update.rollback_confirm'] = 'Put version :version back now?';
$_LANG['admin.module_update.history'] = 'Update history';
$_LANG['admin.module_update.h_date'] = 'Date';
$_LANG['admin.module_update.h_change'] = 'Change';
$_LANG['admin.module_update.h_result'] = 'Result';
$_LANG['admin.module_update.recover_hint'] = 'If an update ever stops half way and the module is missing, run on the server: php :path';
$_LANG['admin.module_update.banner'] = 'Version :version of the module is available (installed: :installed).';
$_LANG['admin.module_update.banner_link'] = 'Review and install';
$_LANG['admin.breadcrumbs.ModuleUpdate'] = 'Module update';
$_LANG['admin.breadcrumbs.ModuleUpdate_index'] = 'Module update';
$_LANG['admin.module_update.rollback_cli'] = 'Rolling back is not possible from this page here (see the server checks). Run on the server: :command';
$_LANG['admin.module_update.continue'] = 'Continue';

// Settings > Products (catalogue sync moved here from Finance)
$_LANG['admin.settings.index.widgets.sidebar.productsSettings'] = 'Products';
$_LANG['admin.settings.index.widgets.products_settings_widget.title'] = 'Products';
$_LANG['admin.settings.index.widgets.products_settings_widget.subtitle'] = 'How your product list follows the provider\'s catalogue';

// pages on the module's own kernel
$_LANG['admin.kernel.notFound']     = 'This page does not exist.';
$_LANG['admin.kernel.tokenExpired'] = 'Your session token has expired. Reload the page and try again.';
$_LANG['admin.kernel.error']        = 'The page could not be shown: :message';
$_LANG['admin.kernel.search'] = 'Search...';
$_LANG['admin.kernel.noRecords'] = 'No records found';
$_LANG['admin.kernel.confirm'] = 'Confirm';
$_LANG['admin.kernel.cancel'] = 'Cancel';
$_LANG['admin.kernel.yes'] = 'Yes';
$_LANG['admin.kernel.no'] = 'No';
$_LANG['admin.kernel.noFile'] = 'No file chosen';
$_LANG['admin.kernel.browse'] = 'Browse';
$_LANG['admin.import.choose_file'] = 'Choose a CSV file.';
$_LANG['admin.import.fill_required'] = 'Enter the order ID and choose the client and the payment method.';
$_LANG['admin.import.api_not_configured'] = 'The API is not connected yet. Finish the module setup first.';
$_LANG['admin.kernel.submit'] = 'Submit';
$_LANG['admin.kernel.selected'] = 'Items Selected';
$_LANG['admin.products.not_imported'] = 'This product is not imported yet.';
$_LANG['admin.products.replacement'] = 'Replacement product';
$_LANG['admin.products.replacement_none'] = 'None - renew as this product';
$_LANG['admin.products.replacement_cost'] = 'cost :cost / 12 months';
$_LANG['admin.products.replacement_description'] = 'This product is discontinued. Renewals and new orders of its services are ordered as the product chosen here; clients keep this WHMCS product and its price. Used only while the replacement is still sold.';
$_LANG['admin.products.replacement_warning'] = 'The client may notice these differences:';
$_LANG['admin.products.replacement_validation'] = 'Validation changes from :from to :to';
$_LANG['admin.products.replacement_wildcard'] = 'The main domain can not be a wildcard (*.domain.tld)';
$_LANG['admin.products.replacement_san'] = 'Additional domains (SANs) are not supported';
$_LANG['admin.products.replacement_san_max'] = 'At most :to additional domains instead of :from';
$_LANG['admin.products.replacement_san_wildcard'] = 'Wildcard additional domains are not supported';
$_LANG['admin.products.replacement_terms'] = 'Not sold for :months months';
$_LANG['admin.products.replacement_not_allowed'] = 'The chosen replacement is not sold by the same provider in the same category any more. Choose another one.';
$_LANG['admin.products.select_first'] = 'Tick the products to import first.';
$_LANG['admin.products.choose_group'] = 'Choose a product group, or give the new group a name.';
$_LANG['admin.home.index.forms.reporting_form.details_required'] = 'Describe the issue so support knows what to look for.';
$_LANG['admin.kernel.saved'] = 'Settings saved.';
$_LANG['admin.settings.index.providers.ssl_settings_provider.fixedDetailsRequired'] = 'Fixed technical details are switched on: fill in every field of the technical contact, including the country.';
$_LANG['admin.logs.col_id'] = 'ID';
$_LANG['admin.logs.col_related_item'] = 'Related Item';
$_LANG['admin.logs.col_message'] = 'Message';
$_LANG['admin.logs.col_type'] = 'Type';
$_LANG['admin.logs.col_date'] = 'Date';
$_LANG['admin.logs.related_order'] = 'Order';
$_LANG['admin.logs.related_invoice'] = 'Invoice';
$_LANG['admin.logs.related_ticket'] = 'Ticket';
$_LANG['admin.logs.type_alert'] = 'Alert';
$_LANG['admin.logs.type_critical'] = 'Critical';
$_LANG['admin.logs.type_debug'] = 'Debug';
$_LANG['admin.logs.type_emergency'] = 'Emergency';
$_LANG['admin.logs.type_error'] = 'Error';
$_LANG['admin.logs.type_info'] = 'Info';
$_LANG['admin.logs.type_notice'] = 'Notice';
$_LANG['admin.logs.type_warning'] = 'Warning';
$_LANG['admin.logs.aboutTitle'] = 'What you will find here';
$_LANG['admin.logs.aboutIntro'] = 'The technical log of the module: what the crons and the order actions did, and every request sent to the certificate gateway with its answer. Use it to find out why an order, validation or sync failed.';
$_LANG['admin.logs.aboutApi'] = 'API requests: each call to the certificate gateway is logged as API, with the method, URL, HTTP code and duration.';
$_LANG['admin.logs.aboutError'] = 'Error entries are failures: an API answer with an error code, an exception in a cron, or an action that could not finish.';
$_LANG['admin.logs.aboutDetails'] = 'Show details opens the full request and response (keys and passwords are masked), the service and client concerned, and the other entries of the same service around that time.';
$_LANG['admin.logs.aboutRelated'] = 'Related Item links to the service the entry is about. To see everything logged for one service, search for its number (#71), its domain, a product or client name, or the vendor order ID.';
$_LANG['admin.logs.aboutLevels'] = 'What is recorded is set in Actions > Settings: gateway requests (off, failures only, failures and changes, or everything), events, and a debug mode that records everything for chosen services for a few hours.';
$_LANG['admin.logs.aboutSettings'] = 'Entries are kept for the period set under Actions > Settings, then removed automatically; Clean log empties the log at once. For the order history of one certificate see the Certificate Log page.';
$_LANG['admin.logs.infoNote'] = 'Completed actions and successful API calls.';
$_LANG['admin.logs.errorNote'] = 'Failures. Open Show details to see the request, the answer and the cause.';
$_LANG['admin.logs.warningNote'] = 'Things that worked but need attention.';
$_LANG['admin.logs.debugNote'] = 'Extra technical detail.';
$_LANG['admin.logs.totalNote'] = 'All entries in the log. Click Show to list them.';
$_LANG['admin.logs.show'] = 'Show';
$_LANG['admin.logs.alertTitle'] = 'Alerts';
$_LANG['admin.logs.criticalTitle'] = 'Critical';
$_LANG['admin.logs.debugTitle'] = 'Debug';
$_LANG['admin.logs.emergencyTitle'] = 'Emergency';
$_LANG['admin.logs.errorTitle'] = 'Error';
$_LANG['admin.logs.warningTitle'] = 'Warning';
$_LANG['admin.logs.noticeTitle'] = 'Notice';
$_LANG['admin.logs.infoTitle'] = 'Info';
$_LANG['admin.logs.totalTitle'] = 'Total';
$_LANG['admin.logs.debugOn'] = 'Debug mode is on.';
$_LANG['admin.logs.debugText'] = 'Everything is being recorded for services :services until :until, including every gateway request and event. This can fill the log quickly.';
$_LANG['admin.logs.debugStop'] = 'Stop now';
$_LANG['admin.logs.actions'] = 'Actions';
$_LANG['admin.logs.showDetails'] = 'Show Details';
$_LANG['admin.logs.detailsTitle'] = 'Details';
$_LANG['admin.logs.detailsData'] = 'Log Insights';
$_LANG['admin.logs.detailsMissing'] = 'This entry is not in the log any more.';
$_LANG['admin.logs.delete'] = 'Delete';
$_LANG['admin.logs.deleteTitle'] = 'Delete Log';
$_LANG['admin.logs.deleteConfirm'] = 'Are you sure that you want to delete this log?';
$_LANG['admin.logs.deleted'] = 'The selected log has been deleted successfully';
$_LANG['admin.logs.deleteManyTitle'] = 'Delete Logs';
$_LANG['admin.logs.deleteManyConfirm'] = 'Are you sure that you want to delete the selected logs?';
$_LANG['admin.logs.deletedMany'] = 'The selected logs have been deleted successfully';
$_LANG['admin.logs.clean'] = 'Clean log';
$_LANG['admin.logs.cleanConfirm'] = 'Delete all entries of the module log? This cannot be undone. The Certificate Log and the WHMCS logs are not affected.';
$_LANG['admin.logs.cleaned'] = 'The log has been cleaned';
$_LANG['admin.logs.wrongValues'] = 'Please enter correct values';
$_LANG['admin.logs.pruneTitle'] = 'Delete Logs Manually';
$_LANG['admin.logs.pruneTypes'] = 'Log Types';
$_LANG['admin.logs.pruneTypes_description'] = 'Choose log types for deletion. Leave the field empty to delete all types.';
$_LANG['admin.logs.pruneOlderThan'] = 'Delete Logs Older Than';
$_LANG['admin.logs.pruneOlderThan_description'] = 'Enter the number of days after which the logs will be deleted.';
$_LANG['admin.logs.settings'] = 'Settings';
$_LANG['admin.logs.settingsTitle'] = 'Edit Settings';
$_LANG['admin.logs.settingsSaved'] = 'Settings have been saved successfully';
$_LANG['admin.logs.set_logging'] = 'Module Log';
$_LANG['admin.logs.set_logging_description'] = 'Record the technical events of the module (cron results, errors, order actions). With it off, nothing new is written here.';
$_LANG['admin.logs.set_api_mode'] = 'API requests';
$_LANG['admin.logs.set_api_mode_description'] = 'Failures = the gateway returned an error. Changes = orders, validations, reissues, cancellations. Reads = the crons checking every pending order every few minutes (they flood the log; use Everything only while debugging).';
$_LANG['admin.logs.set_events'] = 'Events';
$_LANG['admin.logs.set_events_description'] = 'Status changes, notifications, renewal invoices, price updates. Errors are always recorded.';
$_LANG['admin.logs.set_debug_services'] = 'Debug one order: service IDs';
$_LANG['admin.logs.set_debug_services_description'] = 'For example 71, 58. Everything is recorded for these services, including reads, whatever the settings above say. Empty = off.';
$_LANG['admin.logs.set_debug_hours'] = 'Record for';
$_LANG['admin.logs.set_debug_hours_description'] = 'Saving starts this period again. Debug mode ends by itself.';
$_LANG['admin.logs.set_types'] = 'Log Types';
$_LANG['admin.logs.set_types_description'] = 'Choose the types of logs to include. If no types are selected, all log types will be recorded by default.';
$_LANG['admin.logs.set_auto_prune'] = 'Clear Automatically';
$_LANG['admin.logs.set_auto_prune_description'] = 'Enable to clear logs automatically after the defined number of days.';
$_LANG['admin.logs.set_auto_prune_older_than'] = 'Delete Logs Older Than';
$_LANG['admin.logs.set_auto_prune_older_than_description'] = 'Enter the number of days after which the logs will be deleted.';
$_LANG['admin.logs.exportCsv'] = 'Export CSV';
$_LANG['admin.logs.exportConfirm'] = 'Confirm';
$_LANG['admin.logs.exportFrom'] = 'From';
$_LANG['admin.logs.exportFrom_description'] = 'Choose the starting date for log export.';
$_LANG['admin.logs.exportTo'] = 'To';
$_LANG['admin.logs.exportTo_description'] = 'Select the ending date for logs export.';
$_LANG['admin.logs.exportTypes'] = 'Log Types';
$_LANG['admin.logs.exportTypes_description'] = 'Choose log types for export. Leave the field empty to export all types.';
$_LANG['admin.logs.exportAllTypes'] = 'All Types';
$_LANG['admin.logs.exportEmpty'] = 'No logs found for the specified time frame. Please choose another time frame.';
$_LANG['admin.menu.logs'] = 'Logs';
$_LANG['admin.breadcrumbs.Logs'] = 'Logs';
$_LANG['admin.products.config_group.name'] = 'Configurable options for :productName product';
$_LANG['admin.products.config_group.description'] = 'Auto generated by module :moduleName';

// OV / EV organisations of the client (M-08)
$_LANG['admin.organizations.title'] = 'OV / EV organizations';
$_LANG['admin.organizations.name'] = 'Organization';
$_LANG['admin.organizations.location'] = 'City, country';
$_LANG['admin.organizations.digicertId'] = 'DigiCert ID';
$_LANG['admin.organizations.validations'] = 'Validations';
$_LANG['admin.organizations.notSubmitted'] = 'not submitted yet';
// OV / EV organisations: link a DigiCert organization (M-08)
$_LANG['admin.organizations.noTss'] = 'TheSSLStore is not connected: DigiCert organizations can only be linked with TheSSLStore credentials.';
$_LANG['admin.organizations.noClient'] = 'The client was not found.';
$_LANG['admin.organizations.idRequired'] = 'Enter the DigiCert organization ID.';
$_LANG['admin.organizations.alreadyLinked'] = 'The client already has DigiCert organization #:id.';
$_LANG['admin.organizations.notAtDigicert'] = 'DigiCert organization #:id could not be read: :error';
$_LANG['admin.organizations.linked'] = '":name" was added to the client\'s organizations.';
$_LANG['admin.organizations.alsoLinked'] = 'The same organization is also in the list of client :clients.';
$_LANG['admin.organizations.removed'] = 'The organization was removed from the client\'s list. It stays at DigiCert.';
$_LANG['admin.organizations.notFound'] = 'The organization was not found.';
$_LANG['admin.organizations.remove'] = 'Remove';
$_LANG['admin.organizations.removeConfirm'] = 'Remove this organization from the client\'s list? It stays at DigiCert.';
$_LANG['admin.organizations.linkLabel'] = 'Link a DigiCert organization (TheSSLStore :mode), ID:';
$_LANG['admin.organizations.link'] = 'Link';
$_LANG['admin.organizations.linkHelp'] = 'Adds an organization that already exists at DigiCert to this client\'s list, for example when a new organization with the same name is refused. The client then picks it on OV and EV orders.';

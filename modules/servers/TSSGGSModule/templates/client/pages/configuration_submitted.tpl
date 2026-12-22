<div class="validate-ssl-unified tssggs-cert">
    {if $processing_guide}
        <div class="alert alert-info tssggs-processing-guide" role="alert">{$processing_guide nofilter}</div>
    {/if}
    {if $autoinstall}
        {assign var=aiDomain value=$autoinstall.domain|escape}
        <div class="alert {if $autoinstall.status == 'installed'}alert-success{elseif $autoinstall.status == 'failed'}alert-danger{elseif $autoinstall.status == 'disabled'}alert-warning{else}alert-info{/if}" role="alert">
            <strong>{$text->t('autoinstallBoxTitle')}:</strong>
            {if $autoinstall.status == 'installed'}{$text->t('autoinstallBoxInstalled')|sprintf:$aiDomain}{elseif $autoinstall.status == 'failed'}{$text->t('autoinstallBoxFailed')|sprintf:$aiDomain}{elseif $autoinstall.status == 'disabled'}{$text->t('autoinstallBoxDisabled')}{else}{$text->t('autoinstallBoxAwaiting')|sprintf:$aiDomain}{/if}
            {if $autoinstall.status != 'installed' && $autoinstall.status != 'disabled' && $autoinstall.last_error}<br><small>{$text->t('autoinstallBoxLastError')} {$autoinstall.last_error|escape}</small>{/if}
            {if $autoinstall.logs}
                <details style="margin-top:8px;">
                    <summary style="cursor:pointer;">{$text->t('autoinstallBoxLogs')}</summary>
                    <ul style="margin:6px 0 0;padding-left:18px;font-size:12px;">
                        {foreach $autoinstall.logs as $aiLog}
                            <li{if $aiLog.type == 'error'} style="color:#c0392b;"{/if}>{$aiLog.date|escape} - {$aiLog.message|escape}</li>
                        {/foreach}
                    </ul>
                </details>
            {/if}
        </div>
    {/if}
    {* ---------- Hero: the certificate authority is validating the order ---------- *}
    <section class="tssggs-card tssggs-hero tssggs-hero--wait">
        <div class="tssggs-hero__head">
            <span class="tssggs-hero__icon">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="M12 8v4M12 16h.01"/></svg>
            </span>
            <div class="tssggs-hero__title">
                <span class="tssggs-badge tssggs-badge--wait">{if $status == 'pending' || $status == 'processing'}{$text->t('validation_page', 'Validating')}{elseif $statusLabel}{$statusLabel|escape:'html':'UTF-8':false}{else}{$status|replace:'_':' '|escape|capitalize}{/if}</span>
                <h3>{$product_name|escape}</h3>
                {if $domain}
                    <p class="tssggs-hero__domain">
                        <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/><path d="M2 12h20"/></svg>
                        {$domain|escape}
                    </p>
                {/if}
            </div>
        </div>
        <div class="tssggs-hero__foot">
            {* a failed order can not be validated: only cancelled *}
            {if $status != 'failed'}<p>{$product_title nofilter}</p>{/if}
            <div class="tssggs-actions">
                {if $serviceOpen}
                    {* only with the WHMCS cancellation request (setting): a link to it, nothing when WHMCS takes none *}
                    {if !$cancelButton.byRequest}
                        <button type="button" data-toggle="modal" data-target="#myModalCancel" class="tssggs-btn">
                            <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>
                            {$text->t('validation_page', 'CancelCertificate')}
                        </button>
                    {elseif $cancelButton.url !== ''}
                        <a class="tssggs-btn" href="{$cancelButton.url|escape}">
                            <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>
                            {$text->t('validation_page', 'CancelCertificate')}
                        </a>
                    {/if}
                {/if}
            </div>
            {if !$serviceOpen}
                <p class="tssggs-note tssggs-note--plain">{$text->t('validation_page', 'Certificate not available')}</p>
            {/if}
        </div>
    </section>

    {* the order waits at the vendor side: failed, unpaid or not sent yet (CertificateSyncHelpers::NOTICE_STATUSES) *}
    {if $vendorNotice}
        <div class="alert alert-warning tssggs-vendor-notice" role="alert">{$vendorNotice|escape:'html':'UTF-8':false}</div>
    {/if}

    {* a CAA DNS record keeps the certificate authority from issuing (App\Libs\Certificates\CaaCheck) *}
    {if $caa_warning}{$caa_warning nofilter}{/if}

    <div class="tssggs-grid">
        <section class="tssggs-card">
            <h4 class="tssggs-card__title">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8M16 13H8M16 17H8"/></svg>
                {$text->t('validation_page', 'cardCertificate')}
            </h4>
            <dl class="tssggs-dl">
                <dt>{$text->t('validation_page', 'DomainName')}</dt><dd>{if $domain}{$domain|escape}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                <dt>{$text->t('validation_page', 'ValidFrom')}</dt><dd>{if $valid_from}{$valid_from|escape}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                <dt>{$text->t('validation_page', 'ValidTill')}</dt><dd>{if $valid_till}{$valid_till|escape}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                <dt>{$text->t('validation_page', 'SubscribtionStarts')}</dt><dd>{if $subscribtion_starts}{$subscribtion_starts|escape:'html':'UTF-8':false}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                <dt>{$text->t('validation_page', 'SubscribtionsEnds')}</dt><dd>{if $subscribtion_ends}{$subscribtion_ends|escape:'html':'UTF-8':false}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                <dt>{$text->t('validation_page', 'NextReissue')}</dt><dd>{if $next_reissue}{$next_reissue|escape:'html':'UTF-8':false}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                {if $signature_hash|default:''}<dt>{$text->t('validation_page', 'SignatureHash')}</dt><dd>{$signature_hash|escape}</dd>{/if}
                {if $dcv_scope|default:''}<dt>{$text->t('validation_page', 'DcvScope')}</dt><dd>{if $dcv_scope == 'base_domain'}{$text->t('sslConfigScopeBase')}{elseif $dcv_scope == 'fqdn'}{$text->t('sslConfigScopeFqdn')}{else}{$text->t('sslConfigScopeDefault')}{/if}</dd>{/if}
                <dt>{$text->t('validation_page', 'StoreAPIOrder')}</dt><dd class="tssggs-mono">{$api_order_id|escape}</dd>
                <dt>{$text->t('validation_page', 'VendorOrderID')}</dt><dd class="tssggs-mono">{$vendor_order_id|escape}</dd>
            </dl>
        </section>

        <section class="tssggs-card">
            <h4 class="tssggs-card__title">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/></svg>
                {$text->t('validation_page', 'cardBilling')}
            </h4>
            <dl class="tssggs-dl">
                <dt>{$text->t('validation_page', 'RegistrationDate')}</dt><dd>{$order_details.registration_date|escape}</dd>
                <dt>{$text->t('validation_page', 'OrderExpires')}</dt><dd>{$order_details.expiration_date|escape}</dd>
                <dt>{$text->t('validation_page', 'ReccuringAmount')}</dt><dd>{$order_details.reccuring_amount|escape:'html':'UTF-8':false}</dd>
                <dt>{$text->t('validation_page', 'BillingCycle')}</dt><dd>{$order_details.billing_cycle|escape:'html':'UTF-8':false}</dd>
                <dt>{$text->t('validation_page', 'PaymentMethod')}</dt><dd>{$order_details.payment_method|escape:'html':'UTF-8':false}</dd>
            </dl>
        </section>
    </div>
</div>


<div class="tab-unified-validation-details">

    <h3>{$text->t('validation_page', 'Order validation')}</h3>
    <p>{$text->t('validation_page', 'Order validation_desc')}</p>

    {if $previousValidTill}
        <div class="alert alert-success">
            {$previousNotice|escape:'html':'UTF-8':false}
            <div class="btn-group" style="margin-left:8px;">
                <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">{$text->t('validation_page', 'Download')} <span class="caret"></span></button>
                <ul class="dropdown-menu">
                    {foreach $download_formats as $format}
                        <li><a class="dropdown-item" href="clientarea.php?action=productdetails&id={$serviceid}&mod-action=download&format={$format|escape}">{$text->t('download_formats', $format)}</a></li>
                    {/foreach}
                </ul>
            </div>
        </div>
    {/if}

    {if $validationPreparing}
        <div class="alert alert-info" id="validation-preparing">{$text->t('validation_page', 'Validation details preparing')}</div>
        <script>
            (function () {
                // the gateway adds the file / DNS values a few seconds after the order - reload a few times to show them
                var key = 'validationPreparing{$serviceid}', tries = 0;
                try { tries = parseInt(sessionStorage.getItem(key) || '0', 10); } catch (e) {}
                if (tries < 6) {
                    try { sessionStorage.setItem(key, String(tries + 1)); } catch (e) {}
                    setTimeout(function () { window.location.reload(); }, 10000);
                }
            })();
        </script>
    {else}
        <script>try { sessionStorage.removeItem('validationPreparing{$serviceid}'); } catch (e) {}</script>
    {/if}

    <table class="table-validation-details">
        <tbody>
        <tr class="title-table">
            <td colspan="3">{$text->t('validation_page', 'Authentification Statuses')}</td>
        </tr>
        <tr>
            <td>{$text->t('validation_page', 'Authentification Step')}</td>
            <td>{$text->t('validation_page', 'Authentification Status')}</td>
            <td>{$text->t('validation_page', 'Last Updated')}</td>
        </tr>
        <tr>
            <td>{$text->t('validation_page', 'CSR Status')}</td>
            <td class="green-bold"><i class="fa fa-check" aria-hidden="true"></i> {$text->t('validation_page', 'Completed')}</td>
            <td>{$order_details.csr_status_updated|escape}</td>
        </tr>
        <tr>
            <td>{$text->t('validation_page', 'DCV Status')}</td>
            {if $mainDomainApproved}
                <td class="green-bold"><i class="fa fa-check" aria-hidden="true"></i> {$text->t('validation_page', 'Completed')}</td>
            {else}
                <td class="gold-bold"><i class="fa fa-cog" aria-hidden="true"></i> {$text->t('validation_page', 'Pending')}</td>
            {/if}
            <td>-</td>
        </tr>
        {if $validation_product == 'OV' || $validation_product == 'EV'}
            <tr>
                <td>{$text->t('validation_page', 'Organization Status')}</td>
                {if $org_status.tone|default:'' == 'completed'}
                    <td class="green-bold"><i class="fa fa-check" aria-hidden="true"></i> {$text->t('validation_page', 'Completed')}</td>
                {elseif $org_status.tone|default:'' == 'failed'}
                    <td class="red-bold" style="color:#c9302c;font-weight:bold"><i class="fa fa-times" aria-hidden="true"></i> {$text->t('validation_page', 'Organization Rejected')}</td>
                {else}
                    <td class="gold-bold"><i class="fa fa-cog" aria-hidden="true"></i> {$text->t('validation_page', 'Pending')}</td>
                {/if}
                <td>{$org_status.updated|default:'-'|escape}</td>
            </tr>
        {/if}
        <tr>
            <td>{$text->t('validation_page', 'Vendor Status')}</td>
            <td>{if $vendor_status}{$vendor_status|escape|capitalize}{else}{$text->t('validation_page', 'awaiting validation (full)')}{/if}</td>
            <td></td>
        </tr>
        <tr>
            <td>{$text->t('validation_page', 'CN validation method')}</td>
            <td>
                {if $mainDomainMethodLabel}
                    {$mainDomainMethodLabel|escape}
                {elseif $order_details_api.orderData.common_name.validation_method == 'dns' || $order_details_api.orderData.common_name.validation_method == 'http' || $order_details_api.orderData.common_name.validation_method == 'https'}
                    {$order_details_api.orderData.common_name.validation_method|upper|escape}
                {else}
                    {$order_details_api.orderData.common_name.validation_method|escape}
                {/if}
            </td>
            <td></td>
        </tr>

        {if ($mainDomainMethod == 'http' || $mainDomainMethod == 'https') && $mainDomainValidation.file_name}
            <tr>
                <td>{$text->t('validation_page', 'File Url')}</td>
                <td colspan="2">{$mainDomainMethod|escape}://{$domain|escape}/.well-known/pki-validation/{$mainDomainValidation.file_name|escape}</td>
            </tr>
            <tr>
                <td>{$text->t('validation_page', 'File Content')}</td>
                <td class="break-all" colspan="2">{$mainDomainValidation.value|escape}</td>
            </tr>
        {/if}

        {if $mainDomainDns}
            {if $mainDomainDns.type}
            <tr>
                <td>{$text->t('validation_page', 'DNS Record Type')}</td>
                <td colspan="2">{$mainDomainDns.type|escape}</td>
            </tr>
            {/if}
            <tr>
                <td>{$text->t('validation_page', 'DNS Host')}</td>
                <td class="break-all" colspan="2">{$mainDomainDns.host|escape}</td>
            </tr>
            <tr>
                <td>{$text->t('validation_page', 'DNS Content')}</td>
                <td class="break-all" colspan="2">{if $mainDomainDns.value}{$mainDomainDns.value|escape}{else}<i>{$text->t('validation_page', 'DNS value pending')}</i>{/if}</td>
            </tr>
        {/if}

        {* every other domain the gateway validates: SANs and the www name some authorities add *}
        {if $additional_names}

            <tr>
                <td style="vertical-align: top">{$text->t('validation_page', 'SAN validation')}</td>
                <td colspan="2" style="padding: 0">
                    <table class="table-validation-domains">
                        <tbody>
                        {foreach $additional_names as $san}
                            <tr class="title-domain">
                                <td colspan="2">{$san.name|escape}</td>
                            </tr>
                            <tr>
                                <td style="word-break: break-all;" class="break-all">
                                    {if $san.dns}
                                        {$san.methodLabel|escape}<br>
                                        {if $san.dns.type}{$text->t('validation_page', 'DNS Record Type')}: {$san.dns.type|escape}<br>{/if}
                                        {$text->t('validation_page', 'DNS Host')}: {$san.dns.host|escape}<br>
                                        {$text->t('validation_page', 'DNS Content')}: {if $san.dns.value}{$san.dns.value|escape}{else}<i>{$text->t('validation_page', 'DNS value pending')}</i>{/if}
                                    {elseif $san.method == 'http' || $san.method == 'https'}
                                        {$san.method|upper|escape}<br>{$san.validation.file_name|escape}<br>{$san.validation.value|escape}
                                    {else}
                                        {$san.method|upper|escape}<br>{$san.validation.value|escape}
                                    {/if}
                                </td>
                                {if $san.approved}
                                    <td class="green-bold"><i class="fa fa-check" aria-hidden="true"></i> {$text->t('validation_page', 'Completed')}</td>
                                {else}
                                    <td class="gold-bold"><i class="fa fa-cog" aria-hidden="true"></i> {$text->t('validation_page', 'Pending')}</td>
                                {/if}
                            </tr>
                        {/foreach}
                        </tbody>
                    </table>

                </td>
            </tr>

        {/if}

        </tbody>
    </table>

    <a href="clientarea.php?action=productdetails&id={$serviceid}&mod-action=downloadCSR" class="btn btn-default">{$text->t('validation_page', 'Download CSR')}</a>
    {if $serviceOpen}
    {if $mainDomainMethod == 'http' || $mainDomainMethod == 'https'}
        <a href="clientarea.php?action=productdetails&id={$serviceid}&mod-action=downloadAuthFile" class="btn btn-default">{$text->t('validation_page', 'Download Auth File')}</a>
    {/if}
    <a href="clientarea.php?action=productdetails&id={$serviceid}&mod-action=changeApprovalMethod" class="btn btn-default">{$text->t('validation_page', 'Change Approval Method')}</a>
    {if $status == 'pending' || $status == 'processing'}
        <form method="POST" style="display:inline;">
            <input type="hidden" name="mod-action" value="revalidate">
            <input type="hidden" name="token" value="{$csrfToken}">
            <button type="submit" class="btn btn-primary" title="{$text->t('validation_page', 'RevalidateDesc')}">{$text->t('validation_page', 'Revalidate')}</button>
        </form>
    {/if}
    {if $hasEmailValidation && ($status == 'pending' || $status == 'processing')}
        <form method="POST" style="display:inline;">
            <input type="hidden" name="mod-action" value="resendValidationEmail">
            <input type="hidden" name="token" value="{$csrfToken}">
            <button type="submit" class="btn btn-default" title="{$text->t('validation_page', 'ResendDcvEmailDesc')}">{$text->t('validation_page', 'Resend DCV email')}</button>
        </form>
    {/if}
    {/if}

    {if $configurableOptions.sans || $configurableOptions.sans_wildcard}

        <table style="margin-top: 30px;" class="table-validation-details">
            <tbody>
            <tr class="title-table">
                <td colspan="2">{$text->t('validation_page', 'Additional domains (SAN Items)')}</td>
            </tr>
            {if $configurableOptions.sans}
                <tr>
                    <td>{$text->t('validation_page', 'Single SAN items')}</td>
                    <td>{$configurableOptions.sans|escape} ({$countSAN|escape} {$text->t('validation_page', 'used')})</td>
                </tr>
            {/if}
            {if $configurableOptions.sans_wildcard}
                <tr>
                    <td>{$text->t('validation_page', 'Wildcard SAN items')}</td>
                    <td>{$configurableOptions.sans_wildcard|escape} ({$countSANWildcard|escape} {$text->t('validation_page', 'used')})</td>
                </tr>
            {/if}
            </tbody>
        </table>

        <a href="{$whmcs_url|escape}/upgrade.php?type=configoptions&id={$serviceid}" style="margin-bottom: 10px;" class="btn btn-default">{$text->t('validation_page', 'Purchase additional SANs')}</a>

    {/if}


    {if $order_details_api.orderData.contacts.organization}

    <table style="margin-top: 30px;" class="table-validation-details">
        <tbody>
        <tr class="title-table">
            <td colspan="2">{$text->t('validation_page', 'Organization Details')}</td>
        </tr>
        <tr>
            <td>{$text->t('validation_page', 'Name')}</td>
            <td>{$order_details_api.orderData.contacts.organization.name|default:''|escape}</td>
        </tr>
        <tr>
            <td>{$text->t('validation_page', 'DUNS Number')}</td>
            <td>{$order_details_api.orderData.contacts.organization.duns|default:''|escape}</td>
        </tr>
        <tr>
            <td>{$text->t('validation_page', 'Division')}</td>
            <td>{$order_details_api.orderData.contacts.organization.division|default:''|escape}</td>
        </tr>
        <tr>
            <td>{$text->t('validation_page', 'Country')}</td>
            <td>{$order_details_api.orderData.contacts.organization.country|default:''|escape}</td>
        </tr>
        <tr>
            <td>{$text->t('validation_page', 'City')}</td>
            <td>{$order_details_api.orderData.contacts.organization.city|default:''|escape}</td>
        </tr>
        <tr>
            <td>{$text->t('validation_page', 'Street Address')}</td>
            <td>{assign var=orgDetails value=$order_details_api.orderData.contacts.organization|default:[]}{$orgDetails.address_line_1|default:$orgDetails.address|default:''|escape}{if $orgDetails.address_line_2|default:''}, {$orgDetails.address_line_2|escape}{/if}</td>
        </tr>
        <tr>
            <td>{$text->t('validation_page', 'Postal Code')}</td>
            <td>{$orgDetails.postal_code|default:$orgDetails.postalcode|default:''|escape}</td>
        </tr>
        </tbody>
    </table>

    {/if}

    <div style="margin-top: 30px;" class="row">
        <div class="col-md-6 col-sm-12">
            <table class="table-validation-details">
                <tbody>
                <tr class="title-table">
                    <td colspan="2">{$text->t('validation_page', 'Admin Details')}</td>
                </tr>
                <tr>
                    <td>{$text->t('validation_page', 'First Name')}</td>
                    <td>{$order_details_api.orderData.contacts.administrator.first_name|escape}</td>
                </tr>
                <tr>
                    <td>{$text->t('validation_page', 'Last Name')}</td>
                    <td>{$order_details_api.orderData.contacts.administrator.last_name|escape}</td>
                </tr>
                <tr>
                    <td>{$text->t('validation_page', 'Email')}</td>
                    <td>{$order_details_api.orderData.contacts.administrator.email|escape}</td>
                </tr>
                <tr>
                    <td>{$text->t('validation_page', 'Title')}</td>
                    <td>{$order_details_api.orderData.contacts.administrator.title|escape}</td>
                </tr>
                <tr>
                    <td>{$text->t('validation_page', 'Phone')}</td>
                    <td>{$order_details_api.orderData.contacts.administrator.phone|escape}</td>
                </tr>
                </tbody>
            </table>
        </div>
        <div class="col-md-6 col-sm-12">
            <table class="table-validation-details">
                <tbody>
                <tr class="title-table">
                    <td colspan="2">{$text->t('validation_page', 'Technical Details')}</td>
                </tr>
                <tr>
                    <td>{$text->t('validation_page', 'First Name')}</td>
                    <td>{$order_details_api.orderData.contacts.technical.first_name|escape}</td>
                </tr>
                <tr>
                    <td>{$text->t('validation_page', 'Last Name')}</td>
                    <td>{$order_details_api.orderData.contacts.technical.last_name|escape}</td>
                </tr>
                <tr>
                    <td>{$text->t('validation_page', 'Email')}</td>
                    <td>{$order_details_api.orderData.contacts.technical.email|escape}</td>
                </tr>
                <tr>
                    <td>{$text->t('validation_page', 'Title')}</td>
                    <td>{$order_details_api.orderData.contacts.technical.title|escape}</td>
                </tr>
                <tr>
                    <td>{$text->t('validation_page', 'Phone')}</td>
                    <td>{$order_details_api.orderData.contacts.technical.phone|escape}</td>
                </tr>
                </tbody>
            </table>
        </div>
    </div>

</div>


<div class="modal fade" id="myModalCancel" tabindex="-1" role="dialog" aria-labelledby="myModalCancelLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="mod-action" value="cancel">
                <input type="hidden" name="token" value="{$csrfToken}">
                <input type="hidden" name="remoteid" value="{$api_order_id|escape}">
                <div class="modal-header" style="display: block;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" style="text-align: left;" id="myModalCancelLabel">{$text->t('validation_page', 'Cancel Certificate')}</h4>
                </div>
                <div class="modal-body" style="text-align: left;">
                    {$text->t('validation_page', 'cancelDialogBody')}
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{$text->t('validation_page', 'cancelDialogKeep')}</button>
                    <button type="submit" class="btn btn-danger">{$text->t('validation_page', 'cancelDialogConfirm')}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>

    $(document).ready(function (){
        let clone_element = $('.validate-ssl-unified').clone();
        $('.product-details').html(clone_element);
        $('.mod-module .validate-ssl-unified').remove();
        // the rest of the page and the messages go along (main.tpl)
        modPageRestToOverview();
        // the module's stylesheet lives in the block below and has to survive it
        $('head').append($('link[href*="theme.css"]').first());
        // WHMCS's own tab strip under the page: the module shows everything above it
        $('.product-details').closest('.tab-pane').find('> .nav-tabs, > .tab-content').remove();
    });

</script>

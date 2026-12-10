<div class="validate-ssl-unified tssggs-cert">
    {if $processing_guide}
        <div class="tssggs-note tssggs-note--block tssggs-processing-guide" role="status">{$processing_guide}</div>
    {/if}
    {if $autoinstall}
        {assign var=aiDomain value=$autoinstall.domain|escape}
        <div class="tssggs-note tssggs-note--block{if $autoinstall.status == 'failed'} tssggs-note--bad{elseif $autoinstall.status == 'disabled'} tssggs-note--warn{/if}" role="status">
            <strong>{$text->t('autoinstallBoxTitle')}:</strong>
            {if $autoinstall.status == 'installed'}{$text->t('autoinstallBoxInstalled')|sprintf:$aiDomain}{elseif $autoinstall.status == 'failed'}{$text->t('autoinstallBoxFailed')|sprintf:$aiDomain}{elseif $autoinstall.status == 'disabled'}{$text->t('autoinstallBoxDisabled')}{else}{$text->t('autoinstallBoxAwaiting')|sprintf:$aiDomain}{/if}
            {if $autoinstall.status != 'installed' && $autoinstall.status != 'disabled' && $autoinstall.last_error}<br><small>{$text->t('autoinstallBoxLastError')} {$autoinstall.last_error|escape}</small>{/if}
            {if $autoinstall.logs}
                <details style="margin-top:8px;">
                    <summary style="cursor:pointer;">{$text->t('autoinstallBoxLogs')}</summary>
                    <ul style="margin:6px 0 0;padding-left:18px;font-size:12px;">
                        {foreach $autoinstall.logs as $aiLog}
                            <li{if $aiLog.type == 'error'} class="tssggs-red"{/if}>{$aiLog.date|escape} - {$aiLog.message|escape}</li>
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
                <span class="tssggs-badge tssggs-badge--wait">{if $status == 'pending' || $status == 'processing'}{$text->t('validation_page', 'Validating')}{elseif $statusLabel}{$statusLabel|escape}{else}{$status|replace:'_':' '|escape|capitalize}{/if}</span>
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
            {if $status != 'failed'}<p>{$product_title}</p>{/if}
            <div class="tssggs-actions">
                {* the client's next task is proving the domains: lead there first, cancelling stays second *}
                {if $serviceOpen && ($status == 'pending' || $status == 'processing')}
                    <a href="#" class="tssggs-btn tssggs-btn--primary" onclick="var t=document.getElementById('tssggs-domain-validation'); if(t){ t.scrollIntoView({ behavior: 'smooth' }); } return false;">
                        <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
                        {$text->t('validation_page', 'goToValidation')}
                    </a>
                {/if}
                {if $serviceOpen}
                    <button type="button" data-toggle="modal" data-target="#myModalCancel" class="tssggs-btn">
                        <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>
                        {$text->t('validation_page', 'CancelCertificate')}
                    </button>
                {/if}
            </div>
            {if !$serviceOpen}
                <p class="tssggs-note tssggs-note--plain">{$text->t('validation_page', 'Certificate not available')}</p>
            {/if}
        </div>
    </section>

    {* the order waits at the vendor side: failed, unpaid or not sent yet (CertificateSyncHelpers::NOTICE_STATUSES) *}
    {if $vendorNotice}
        <div class="tssggs-note tssggs-note--block tssggs-note--warn tssggs-vendor-notice" role="alert">{$vendorNotice|escape}</div>
    {/if}

    {* a CAA DNS record keeps the certificate authority from issuing (App\Libs\Certificates\CaaCheck) *}
    {if $caa_warning}{$caa_warning}{/if}

    <div class="tssggs-grid">
        <section class="tssggs-card">
            <h4 class="tssggs-card__title">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8M16 13H8M16 17H8"/></svg>
                {$text->t('validation_page', 'cardCertificate')}
            </h4>
            <dl class="tssggs-dl">
                <dt>{$text->t('validation_page', 'DomainName')}</dt><dd>{if $domain}{$domain|escape}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                {if $valid_from}<dt>{$text->t('validation_page', 'ValidFrom')}</dt><dd>{$valid_from}</dd>{/if}
                {if $valid_till}<dt>{$text->t('validation_page', 'ValidTill')}</dt><dd>{$valid_till}</dd>{/if}
                {if $subscribtion_starts}<dt>{$text->t('validation_page', 'SubscribtionStarts')}</dt><dd>{$subscribtion_starts}</dd>{/if}
                {if $subscribtion_ends}<dt>{$text->t('validation_page', 'SubscribtionsEnds')}</dt><dd>{$subscribtion_ends}</dd>{/if}
                {if $next_reissue}<dt>{$text->t('validation_page', 'NextReissue')}</dt><dd>{$next_reissue}</dd>{/if}
                {if $signature_hash|default:''}<dt>{$text->t('validation_page', 'SignatureHash')}</dt><dd>{$signature_hash|escape}</dd>{/if}
                {* only a scope the client chose is worth a row; "account default" tells them nothing *}{if $dcv_scope|default:'' == 'base_domain' || $dcv_scope|default:'' == 'fqdn'}<dt>{$text->t('validation_page', 'DcvScope')}</dt><dd>{if $dcv_scope == 'base_domain'}{$text->t('sslConfigScopeBase')}{elseif $dcv_scope == 'fqdn'}{$text->t('sslConfigScopeFqdn')}{else}{$text->t('sslConfigScopeDefault')}{/if}</dd>{/if}
                <dt>{$text->t('validation_page', 'StoreAPIOrder')}</dt><dd class="tssggs-mono">{$api_order_id}</dd>
                <dt>{$text->t('validation_page', 'VendorOrderID')}</dt><dd class="tssggs-mono">{$vendor_order_id}</dd>
            </dl>
        </section>

        <section class="tssggs-card">
            <h4 class="tssggs-card__title">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/></svg>
                {$text->t('validation_page', 'cardBilling')}
            </h4>
            <dl class="tssggs-dl">
                <dt>{$text->t('validation_page', 'RegistrationDate')}</dt><dd>{$order_details.registration_date}</dd>
                <dt>{$text->t('validation_page', 'OrderExpires')}</dt><dd>{$order_details.expiration_date}</dd>
                <dt>{$text->t('validation_page', 'ReccuringAmount')}</dt><dd>{$order_details.reccuring_amount}</dd>
                <dt>{$text->t('validation_page', 'BillingCycle')}</dt><dd>{$order_details.billing_cycle}</dd>
                <dt>{$text->t('validation_page', 'PaymentMethod')}</dt><dd>{$order_details.payment_method}</dd>
            </dl>
        </section>
    </div>
</div>


{* ---------- Validation: what the certificate authority checks, and how the client proves the domains ---------- *}
<div class="tab-unified-validation-details tssggs-cert">

    {if $previousValidTill}
        <div class="tssggs-note tssggs-note--block tssggs-previous">
            <span>{$previousNotice|escape}</span>
            <div class="btn-group">
                <button type="button" class="tssggs-btn dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">{$text->t('validation_page', 'Download')} <span class="caret"></span></button>
                <ul class="dropdown-menu">
                    {foreach $download_formats as $format}
                        <li><a class="dropdown-item" href="clientarea.php?action=productdetails&id={$serviceid}&mod-action=download&format={$format}">{$text->t('download_formats', $format)}</a></li>
                    {/foreach}
                </ul>
            </div>
        </div>
    {/if}

    {if $validationPreparing}
        <p class="tssggs-note tssggs-note--block" id="validation-preparing">{$text->t('validation_page', 'Validation details preparing')}</p>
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

    <section class="tssggs-card">
        <h4 class="tssggs-card__title">
            <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
            {$text->t('validation_page', 'Order validation')}
        </h4>
        <p class="tssggs-card__lead">{$text->t('validation_page', 'Order validation_desc')}</p>
        <div class="tssggs-scroll">
            <table class="tssggs-table">
                <thead>
                <tr>
                    <th>{$text->t('validation_page', 'Authentification Step')}</th>
                    <th>{$text->t('validation_page', 'Authentification Status')}</th>
                    <th>{$text->t('validation_page', 'Last Updated')}</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>{$text->t('validation_page', 'CSR Status')}</td>
                    <td><span class="tssggs-chip tssggs-chip--ok">{$text->t('validation_page', 'Completed')}</span></td>
                    <td>{$order_details.csr_status_updated}</td>
                </tr>
                <tr>
                    <td>{$text->t('validation_page', 'DCV Status')}</td>
                    <td>{if $mainDomainApproved}<span class="tssggs-chip tssggs-chip--ok">{$text->t('validation_page', 'Completed')}</span>{else}<span class="tssggs-chip">{$text->t('validation_page', 'Pending')}</span>{/if}</td>
                    <td>-</td>
                </tr>
                {if $validation_product == 'OV' || $validation_product == 'EV'}
                    <tr>
                        <td>{$text->t('validation_page', 'Organization Status')}</td>
                        <td>
                            {if $org_status.tone|default:'' == 'completed'}<span class="tssggs-chip tssggs-chip--ok">{$text->t('validation_page', 'Completed')}</span>{elseif $org_status.tone|default:'' == 'failed'}<span class="tssggs-chip tssggs-chip--bad">{$text->t('validation_page', 'Organization Rejected')}</span>{else}<span class="tssggs-chip">{$text->t('validation_page', 'Pending')}</span>{/if}
                        </td>
                        <td>{$org_status.updated|default:'-'}</td>
                    </tr>
                {/if}
                <tr>
                    <td>{$text->t('validation_page', 'Vendor Status')}</td>
                    <td colspan="2">{if $vendor_status}{$vendor_status|escape|capitalize}{else}{$text->t('validation_page', 'awaiting validation (full)')}{/if}</td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="tssggs-card" id="tssggs-domain-validation">
        <h4 class="tssggs-card__title">
            <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/><path d="M2 12h20"/></svg>
            {$text->t('validation_page', 'cardDomainValidation')}
        </h4>
        <dl class="tssggs-dl">
            <dt>{$text->t('validation_page', 'CN validation method')}</dt>
            <dd>
                {if $mainDomainMethodLabel}
                    {$mainDomainMethodLabel|escape}
                {elseif $order_details_api.orderData.common_name.validation_method == 'dns' || $order_details_api.orderData.common_name.validation_method == 'http' || $order_details_api.orderData.common_name.validation_method == 'https'}
                    {$order_details_api.orderData.common_name.validation_method|upper}
                {else}
                    {$order_details_api.orderData.common_name.validation_method|escape}
                {/if}
            </dd>
            {if ($mainDomainMethod == 'http' || $mainDomainMethod == 'https') && $mainDomainValidation.file_name}
                <dt>{$text->t('validation_page', 'File Url')}</dt>
                <dd class="tssggs-mono">{$mainDomainMethod}://{$domain}/.well-known/pki-validation/{$mainDomainValidation.file_name}</dd>
                <dt>{$text->t('validation_page', 'File Content')}</dt>
                <dd class="tssggs-mono">{$mainDomainValidation.value}</dd>
            {/if}
            {if $mainDomainDns}
                {if $mainDomainDns.type}
                    <dt>{$text->t('validation_page', 'DNS Record Type')}</dt>
                    <dd>{$mainDomainDns.type|escape}</dd>
                {/if}
                <dt>{$text->t('validation_page', 'DNS Host')}</dt>
                <dd class="tssggs-mono">{$mainDomainDns.host|escape}</dd>
                <dt>{$text->t('validation_page', 'DNS Content')}</dt>
                <dd class="tssggs-mono">{if $mainDomainDns.value}{$mainDomainDns.value|escape}{else}<i>{$text->t('validation_page', 'DNS value pending')}</i>{/if}</dd>
            {/if}
        </dl>

        {* every other domain the gateway validates: SANs and the www name some authorities add *}
        {if $additional_names}
            <div class="tssggs-scroll">
                <table class="tssggs-table tssggs-table--sans">
                    <thead>
                    <tr>
                        <th>{$text->t('validation_page', 'SAN validation')}</th>
                        <th>{$text->t('validation_page', 'SAN validation method')}</th>
                        <th>{$text->t('validation_page', 'Authentification Status')}</th>
                    </tr>
                    </thead>
                    <tbody>
                    {foreach $additional_names as $san}
                        <tr>
                            <td><strong>{$san.name|escape}</strong></td>
                            <td class="tssggs-break">
                                {if $san.dns}
                                    {$san.methodLabel|escape}<br>
                                    {if $san.dns.type}{$text->t('validation_page', 'DNS Record Type')}: {$san.dns.type|escape}<br>{/if}
                                    {$text->t('validation_page', 'DNS Host')}: <span class="tssggs-mono">{$san.dns.host|escape}</span><br>
                                    {$text->t('validation_page', 'DNS Content')}: <span class="tssggs-mono">{if $san.dns.value}{$san.dns.value|escape}{else}<i>{$text->t('validation_page', 'DNS value pending')}</i>{/if}</span>
                                {elseif $san.method == 'http' || $san.method == 'https'}
                                    {* where the file goes on this name; the content is written out only when it differs from the main domain's *}
                                    {$san.method|upper}<br><span class="tssggs-mono">{$san.method}://{$san.name|replace:'*.':''|escape}/.well-known/pki-validation/{$san.validation.file_name|escape}</span>
                                    {if $mainDomainValidation.value|default:'' && $san.validation.value == $mainDomainValidation.value}<br><small class="text-muted">{$text->t('validation_page', 'sameFileContent')}</small>{else}<br><span class="tssggs-mono">{$san.validation.value|escape}</span>{/if}
                                {else}
                                    {$san.method|upper}<br>{$san.validation.value|escape}
                                {/if}
                            </td>
                            <td>{if $san.approved}<span class="tssggs-chip tssggs-chip--ok">{$text->t('validation_page', 'Completed')}</span>{else}<span class="tssggs-chip">{$text->t('validation_page', 'Pending')}</span>{/if}</td>
                        </tr>
                    {/foreach}
                    </tbody>
                </table>
            </div>
        {/if}

        <div class="tssggs-card__foot tssggs-actions">
            <a href="clientarea.php?action=productdetails&id={$serviceid}&mod-action=downloadCSR" class="tssggs-btn">{$text->t('validation_page', 'Download CSR')}</a>
            {if $serviceOpen}
                {if $mainDomainMethod == 'http' || $mainDomainMethod == 'https'}
                    <a href="clientarea.php?action=productdetails&id={$serviceid}&mod-action=downloadAuthFile" class="tssggs-btn">{$text->t('validation_page', 'Download Auth File')}</a>
                {/if}
                <a href="clientarea.php?action=productdetails&id={$serviceid}&mod-action=changeApprovalMethod" class="tssggs-btn">{$text->t('validation_page', 'Change Approval Method')}</a>
                {if $hasEmailValidation && ($status == 'pending' || $status == 'processing')}
                    <form method="POST">
                        <input type="hidden" name="mod-action" value="resendValidationEmail">
                        <input type="hidden" name="token" value="{$csrfToken}">
                        <button type="submit" class="tssggs-btn" title="{$text->t('validation_page', 'ResendDcvEmailDesc')}">{$text->t('validation_page', 'Resend DCV email')}</button>
                    </form>
                {/if}
                {if $status == 'pending' || $status == 'processing'}
                    <form method="POST">
                        <input type="hidden" name="mod-action" value="revalidate">
                        <input type="hidden" name="token" value="{$csrfToken}">
                        <button type="submit" class="tssggs-btn tssggs-btn--primary" title="{$text->t('validation_page', 'RevalidateDesc')}">{$text->t('validation_page', 'Revalidate')}</button>
                    </form>
                {/if}
            {/if}
        </div>
    </section>

    {if $configurableOptions.sans || $configurableOptions.sans_wildcard}
        <section class="tssggs-card">
            <h4 class="tssggs-card__title">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                {$text->t('validation_page', 'Additional domains (SAN Items)')}
            </h4>
            <dl class="tssggs-dl">
                {if $configurableOptions.sans}
                    <dt>{$text->t('validation_page', 'Single SAN items')}</dt>
                    <dd>{$configurableOptions.sans} ({$countSAN} {$text->t('validation_page', 'used')})</dd>
                {/if}
                {if $configurableOptions.sans_wildcard}
                    <dt>{$text->t('validation_page', 'Wildcard SAN items')}</dt>
                    <dd>{$configurableOptions.sans_wildcard} ({$countSANWildcard} {$text->t('validation_page', 'used')})</dd>
                {/if}
            </dl>
            <div class="tssggs-card__foot tssggs-actions">
                <a href="{$whmcs_url}/upgrade.php?type=configoptions&id={$serviceid}" class="tssggs-btn">{$text->t('validation_page', 'Purchase additional SANs')}</a>
            </div>
        </section>
    {/if}

    {if $order_details_api.orderData.contacts.organization}
        {assign var=orgDetails value=$order_details_api.orderData.contacts.organization|default:[]}
        <section class="tssggs-card">
            <h4 class="tssggs-card__title">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2M10 6h4M10 10h4M10 14h4M10 18h4"/></svg>
                {$text->t('validation_page', 'Organization Details')}
            </h4>
            <dl class="tssggs-dl">
                <dt>{$text->t('validation_page', 'Name')}</dt><dd>{$orgDetails.name|default:''|escape}</dd>
                {if $orgDetails.duns|default:''}<dt>{$text->t('validation_page', 'DUNS Number')}</dt><dd>{$orgDetails.duns|escape}</dd>{/if}
                {if $orgDetails.division|default:''}<dt>{$text->t('validation_page', 'Division')}</dt><dd>{$orgDetails.division|escape}</dd>{/if}
                <dt>{$text->t('validation_page', 'Street Address')}</dt><dd>{$orgDetails.address_line_1|default:$orgDetails.address|default:''|escape}{if $orgDetails.address_line_2|default:''}, {$orgDetails.address_line_2|escape}{/if}</dd>
                <dt>{$text->t('validation_page', 'City')}</dt><dd>{$orgDetails.city|default:''|escape}</dd>
                <dt>{$text->t('validation_page', 'Postal Code')}</dt><dd>{$orgDetails.postal_code|default:$orgDetails.postalcode|default:''|escape}</dd>
                <dt>{$text->t('validation_page', 'Country')}</dt><dd>{$orgDetails.country|default:''|escape}</dd>
            </dl>
        </section>
    {/if}

    {* administrator and technical contact as sent with the order; a contact the order has none of is left out *}
    <div class="tssggs-grid">
        {assign var=contactRoles value=['administrator' => 'Admin Details', 'technical' => 'Technical Details']}
        {foreach $contactRoles as $role => $roleTitle}
            {assign var=contact value=$order_details_api.orderData.contacts.$role|default:[]}
            {if $contact.email|default:'' || $contact.first_name|default:''}
                <section class="tssggs-card">
                    <h4 class="tssggs-card__title">
                        <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        {$text->t('validation_page', $roleTitle)}
                    </h4>
                    <dl class="tssggs-dl">
                        <dt>{$text->t('validation_page', 'First Name')}</dt><dd>{$contact.first_name|default:''|escape}</dd>
                        <dt>{$text->t('validation_page', 'Last Name')}</dt><dd>{$contact.last_name|default:''|escape}</dd>
                        <dt>{$text->t('validation_page', 'Email')}</dt><dd>{$contact.email|default:''|escape}</dd>
                        {if $contact.title|default:''}<dt>{$text->t('validation_page', 'Title')}</dt><dd>{$contact.title|escape}</dd>{/if}
                        {if $contact.phone|default:''}<dt>{$text->t('validation_page', 'Phone')}</dt><dd>{$contact.phone|escape}</dd>{/if}
                    </dl>
                </section>
            {/if}
        {/foreach}
    </div>

</div>


<div class="modal fade tssggs-modal" id="myModalCancel" tabindex="-1" role="dialog" aria-labelledby="myModalCancelLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="mod-action" value="cancel">
                <input type="hidden" name="token" value="{$csrfToken}">
                <input type="hidden" name="remoteid" value="{$api_order_id}">
                <div class="modal-header" style="display: block;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" style="text-align: left;" id="myModalCancelLabel">{$text->t('validation_page', 'Cancel Certificate')}</h4>
                </div>
                <div class="modal-body" style="text-align: left;">
                    {$text->t('validation_page', 'cancelDialogBody')}
                </div>
                <div class="modal-footer">
                    <button type="button" class="tssggs-btn" data-dismiss="modal">{$text->t('validation_page', 'cancelDialogKeep')}</button>
                    <button type="submit" class="tssggs-btn tssggs-btn--danger">{$text->t('validation_page', 'cancelDialogConfirm')}</button>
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

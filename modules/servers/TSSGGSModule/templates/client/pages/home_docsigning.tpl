{if $allOk === true}
<div class="validate-ssl-unified tssggs-cert tssggs-smime">

    <div id="tssggs-ds-alerts">
        {if $flashSuccess}
            <div class="alert alert-success" role="alert">{$flashSuccess nofilter}</div>
        {/if}
        {if $flashError}
            <div class="alert alert-danger" role="alert">{$flashError|escape:'html':'UTF-8':false}</div>
        {/if}
        {if $refreshError}
            <div class="alert alert-warning" role="alert">{$text->t('smimeRefreshFailed')} {$refreshError|escape:'html':'UTF-8':false}</div>
        {/if}
    </div>

    <section class="tssggs-card tssggs-hero tssggs-hero--{$dsTone|escape}">
        <div class="tssggs-hero__head">
            <span class="tssggs-hero__icon">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="m18 16 4-4-4-4M6 8l-4 4 4 4M14.5 4l-5 16"/></svg>
            </span>
            <div class="tssggs-hero__title">
                <span class="tssggs-badge tssggs-badge--{$dsTone|escape}">{$dsStatusText|escape:'html':'UTF-8':false}</span>
                <h3>{$productName|escape}</h3>
                {if $dsOrganization}
                    <p class="tssggs-hero__domain">
                        <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M10 6h4M10 10h4M10 14h4M10 18h4"/></svg>
                        {$dsOrganization|escape}
                    </p>
                {/if}
            </div>
        </div>
        <div class="tssggs-hero__foot">
            <p>
                {if $dsEnrollmentLink}{$text->t('dsInfoEnroll')}
                {elseif $dsStatus == 'invited'}{$text->t('dsInfoEnrollEmail')}
                {elseif $dsTokenSetupLink}{$text->t('dsInfoTokenSetup')}
                {elseif $dsStatus == 'active'}
                    {if $dsMethod == 'ship-token'}{$text->t('dsInfoActiveShipToken')}{else}{$text->t('dsInfoActiveExistingToken')}{/if}
                {elseif $dsTone == 'wait'}{$text->t('dsInfoPending')}
                {elseif $dsTone == 'off'}{$text->t('smimeInfoClosed')}
                {else}{$text->t('smimeInfoContactSupport')}{/if}
            </p>
            <div class="tssggs-actions">
                {if $dsEnrollmentLink || $dsTokenSetupLink}
                    <a class="tssggs-btn tssggs-btn--primary" href="{if $dsEnrollmentLink}{$dsEnrollmentLink|escape}{else}{$dsTokenSetupLink|escape}{/if}" target="_blank" rel="noopener">
                        <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3h6v6M10 14 21 3M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>
                        {if $dsEnrollmentLink}{$text->t('smimeEnrollButton')}{else}{$text->t('dsTokenSetupButton')}{/if}
                    </a>
                {/if}
                {if $renewOpen}
                    <button type="button" class="tssggs-btn tssggs-btn--primary" data-toggle="modal" data-target="#tssggsRenewModal">
                        <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
                        {$text->t('renewButton')}
                    </button>
                {/if}
                <button id="tssggs-ds-refresh" type="button" class="tssggs-btn{if $dsTone == 'wait' && !$dsEnrollmentLink} tssggs-btn--primary{/if}">
                    <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
                    <span>{$text->t('smimeRefreshDetails')}</span>
                </button>
            </div>
        </div>
    </section>

    <div class="tssggs-grid">
        <section class="tssggs-card">
            <h4 class="tssggs-card__title">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8M16 13H8M16 17H8"/></svg>
                {$text->t('validation_page', 'cardCertificate')}
            </h4>
            <dl class="tssggs-dl">
                <dt>{$text->t('dsOrganization')}</dt><dd>{if $dsOrganization}{$dsOrganization|escape}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                <dt>{$text->t('dsDelivery')}</dt><dd>{if $dsDelivery}{$dsDelivery|escape:'html':'UTF-8':false}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                {if $dsTrackingUrl}<dt>{$text->t('csTracking')}</dt><dd><a href="{$dsTrackingUrl|escape}" target="_blank" rel="noopener">{$text->t('csTrackingOpen')}</a></dd>{/if}
                <dt>{$text->t('validation_page', 'ValidFrom')}</dt><dd>{if $dsValidFrom}{$dsValidFrom|escape}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                <dt>{$text->t('validation_page', 'ValidTill')}</dt><dd>{if $dsValidTill}{$dsValidTill|escape}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                <dt>{$text->t('smimeOrderedAt')}</dt><dd>{if $dsOrderedAt}{$dsOrderedAt|escape}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                <dt>{$text->t('validation_page', 'StoreAPIOrder')}</dt><dd class="tssggs-mono">{$dsItemId|escape}</dd>
                <dt>{$text->t('validation_page', 'VendorOrderID')}</dt><dd class="tssggs-mono">{if $dsVendorOrderId}{$dsVendorOrderId|escape}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
            </dl>
        </section>

        <section class="tssggs-card">
            <h4 class="tssggs-card__title">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/></svg>
                {$text->t('validation_page', 'cardBilling')}
            </h4>
            <dl class="tssggs-dl">
                <dt>{$text->t('validation_page', 'RegistrationDate')}</dt><dd>{if $billing.registration}{$billing.registration|escape:'html':'UTF-8':false}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                <dt>{$text->t('smimeNextDue')}</dt><dd>{if $billing.nextDue}{$billing.nextDue|escape:'html':'UTF-8':false}{else}{$text->t('validation_page', 'NA')}{/if}</dd>
                <dt>{$text->t('validation_page', 'ReccuringAmount')}</dt><dd>{$billing.amount|escape:'html':'UTF-8':false}</dd>
                <dt>{$text->t('validation_page', 'BillingCycle')}</dt><dd>{$billing.cycle|escape}</dd>
            </dl>
        </section>
    </div>
    {if $renewOpen}
    <div class="modal fade" id="tssggsRenewModal" tabindex="-1" role="dialog" aria-labelledby="tssggsRenewLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form method="post" action="clientarea.php?action=productdetails&id={$serviceid}">
                    <input type="hidden" name="mod-action" value="renewOrder">
                    <input type="hidden" name="token" value="{$csrfToken}">
                    <div class="modal-header" style="display:block;">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="tssggsRenewLabel" style="text-align:left;">{$text->t('renewTitle')}</h4>
                    </div>
                    <div class="modal-body tssggs-cert" style="text-align:left;">
                        <p>{$text->t('renewIntro')}</p>
                        {if $renewSame}
                            <label class="tssggs-check">
                                <input type="radio" name="renew_same" value="1" checked data-tssggs-renew>
                                <span><strong>{$text->t('renewSame')}</strong><br><small>{if $renewIsDs}{$text->t('renewSameHintCs')}{else}{$text->t('renewSameHintSmime')}{/if}</small></span>
                            </label>
                            {if $renewNeedsModel}
                                <div class="tssggs-field" data-tssggs-renew-same style="margin:8px 0 0 24px;">
                                    <label for="tssggs-renew-model">{$text->t('renewModelLabel')} <span class="tssggs-req">*</span></label>
                                    <select id="tssggs-renew-model" name="renew_model" class="form-control" required>
                                        <option value="">-</option>
                                        {foreach from=$renewModels key=code item=name}<option value="{$code|escape:'htmlall'}">{$name|escape}</option>{/foreach}
                                    </select>
                                </div>
                            {/if}
                            {if $renewAgreement}
                                <label class="tssggs-check" data-tssggs-renew-same style="margin:8px 0 0 24px;">
                                    <input type="checkbox" name="agreement" value="1" required>
                                    <span>{$text->t('sslConfigAgreement')} {if $renewAgreement.url}<a href="{$renewAgreement.url|escape}" target="_blank" rel="noopener">{$renewAgreement.name|escape}</a>{else}{$renewAgreement.name|escape}{/if}</span>
                                </label>
                            {/if}
                            <label class="tssggs-check" style="margin-top:12px;">
                                <input type="radio" name="renew_same" value="0" data-tssggs-renew>
                                <span><strong>{$text->t('renewNew')}</strong><br><small>{$text->t('renewNewHint')}</small></span>
                            </label>
                        {else}
                            <input type="hidden" name="renew_same" value="0">
                            <p class="tssggs-note tssggs-note--plain">{if $renewIsDs}{$text->t('renewNoSameCs')}{else}{$text->t('renewNewHint')}{/if}</p>
                        {/if}
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">{$text->t('validation_page', 'Close')}</button>
                        <button type="submit" class="btn btn-success">{$text->t('renewCreateInvoice')}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    {/if}
</div>

<script type="text/javascript">
    // Renew dialog: the token model and agreement belong to "same details"
    $(document).on('change', '[data-tssggs-renew]', function () {
        var same = $(this).closest('form').find('[data-tssggs-renew]:checked').val() === '1';
        $(this).closest('form').find('[data-tssggs-renew-same]').toggle(same).find(':input').prop('disabled', !same);
    });
    $(document).ready(function () {
        var clone = $('.validate-ssl-unified').clone();
        $('.product-details').html(clone);
        $('.mod-module .validate-ssl-unified').remove();
        // the rest of the page and the messages go along (main.tpl)
        modPageRestToOverview();
        // the module's stylesheet lives in the block below and has to survive it
        $('head').append($('link[href*="theme.css"]').first());
        // WHMCS's own tab strip under the page: the module shows everything above it
        $('.product-details').closest('.tab-pane').find('> .nav-tabs, > .tab-content').remove();
    });

    $(document).on('click', '#tssggs-ds-refresh', function () {
        var btn = $(this), alerts = $('#tssggs-ds-alerts');
        btn.prop('disabled', true);
        $.post('clientarea.php?action=productdetails&id={$serviceid}&json=1', {ldelim}'mod-action': 'refreshDocumentSigningDetails', token: '{$csrfToken}'{rdelim}, function (ret) {
            var payload;
            try {
                payload = typeof ret === 'object' ? ret : JSON.parse(String(ret).replace('<JSONRESPONSE#', '').replace('#ENDJSONRESPONSE>', ''));
            } catch (e) {
                payload = {ldelim}result: 'error'{rdelim};
            }
            if (payload.result === 'error') {
                alerts.html($('<div class="alert alert-danger" role="alert"></div>').text($.alertText(payload.error || '{$text->t('smimeErrorOccurred')|escape:'javascript'}')));
                btn.prop('disabled', false);
                return;
            }
            window.location.reload();
        }).fail(function () {
            alerts.html($('<div class="alert alert-danger" role="alert"></div>').text($.alertText('{$text->t('smimeErrorOccurred')|escape:'javascript'}')));
            btn.prop('disabled', false);
        });
    });
</script>
{/if}

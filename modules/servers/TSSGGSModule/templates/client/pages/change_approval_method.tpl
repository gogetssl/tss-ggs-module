<div class="validate-ssl-unified tssggs-cert tssggs-smime">
    <section class="tssggs-card tssggs-hero tssggs-hero--wait">
        <div class="tssggs-hero__head">
            <span class="tssggs-hero__icon">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
            </span>
            <div class="tssggs-hero__title">
                <h3>{$text->t('change_approval', 'Change a Validation Method')}</h3>
            </div>
        </div>
    </section>
    <div class="change-approver-ssl-unified tssggs-cert">
    <form method="post">
        <section class="tssggs-card">
            <div style="padding:16px 20px 18px;">
            <p class="tssggs-card__lead" style="padding:0 0 12px;">{$text->t('change_approval', 'desc1')}</p>
            <dl class="tssggs-dl tssggs-dl--compact">
                {if 'email'|in_array:$available_method_validation}<dt>{$text->t('change_approval', 'Email Address')}</dt><dd>{$text->t('change_approval', 'desc2')}</dd>{/if}
                {if 'dns'|in_array:$available_method_validation || 'dns-cname'|in_array:$available_method_validation}<dt>{$text->t('change_approval', 'DNS')}</dt><dd>{$text->t('change_approval', 'desc3')}</dd>{/if}
                {if 'dns-txt'|in_array:$available_method_validation}<dt>DNS (TXT)</dt><dd>{$text->t('change_approval', 'descTxt')}</dd>{/if}
                {if 'http'|in_array:$available_method_validation || 'https'|in_array:$available_method_validation}<dt>{$text->t('change_approval', 'HTTP FILE')}</dt><dd>{$text->t('change_approval', 'desc4')}</dd>{/if}
                {if 'https'|in_array:$available_method_validation}<dt>HTTPS</dt><dd>{$text->t('change_approval', 'descHttps')}</dd>{/if}
            </dl>

            {* one click sets the method of every domain; each row can still be changed on its own *}
            {if count($domains) > 1}
            <div class="tssggs-bulk">
                <span class="tssggs-bulk__label">{$text->t('reissue_page', 'bulkMethodLabel')}</span>
                <div class="tssggs-seg" role="group">
                    {if 'email'|in_array:$available_method_validation}<button type="button" class="tssggs-seg__btn" data-method="email">EMAIL</button>{/if}
                    {if 'dns'|in_array:$available_method_validation}<button type="button" class="tssggs-seg__btn" data-method="dns">DNS</button>{/if}
                    {if 'dns-cname'|in_array:$available_method_validation}<button type="button" class="tssggs-seg__btn" data-method="dns-cname">DNS (CNAME)</button>{/if}
                    {if 'dns-txt'|in_array:$available_method_validation}<button type="button" class="tssggs-seg__btn" data-method="dns-txt">DNS (TXT)</button>{/if}
                    {if 'http'|in_array:$available_method_validation}<button type="button" class="tssggs-seg__btn" data-method="http">HTTP</button>{/if}
                    {if 'https'|in_array:$available_method_validation}<button type="button" class="tssggs-seg__btn" data-method="https">HTTPS</button>{/if}
                </div>
            </div>
            {/if}

            <div class="tssggs-scroll">
                <table class="tssggs-table tssggs-table--form">
                    <thead>
                        <tr>
                            <th>{$text->t('change_approval', 'Domain')}</th>
                            <th>{$text->t('change_approval', 'DCV Method')}</th>
                            <th>{$text->t('change_approval', 'Email Address')}</th>
                        </tr>
                    </thead>
                    <tbody>
                    {foreach $domains as $domain}
                        <tr>
                            <td><strong>{$domain|escape}</strong></td>
                            <td>
                                <select name="method[{$domain|escape}]" class="select_method form-control">
                                    {assign var=currentMethod value=$currentMethods[$domain]|default:''}
                                    {if 'email'|in_array:$available_method_validation}<option value="email"{if $currentMethod == 'email'} selected{/if}>EMAIL</option>{/if}
                                    {if 'dns'|in_array:$available_method_validation}<option value="dns"{if $currentMethod == 'dns'} selected{/if}>DNS</option>{/if}
                                    {if 'dns-cname'|in_array:$available_method_validation}<option value="dns-cname"{if $currentMethod == 'dns-cname'} selected{/if}>DNS (CNAME)</option>{/if}
                                    {if 'dns-txt'|in_array:$available_method_validation}<option value="dns-txt"{if $currentMethod == 'dns-txt'} selected{/if}>DNS (TXT)</option>{/if}
                                    {if 'http'|in_array:$available_method_validation}<option value="http"{if $currentMethod == 'http'} selected{/if}>HTTP</option>{/if}
                                    {if 'https'|in_array:$available_method_validation}<option value="https"{if $currentMethod == 'https'} selected{/if}>HTTPS</option>{/if}
                                </select>
                            </td>
                            <td>
                                <select name="approver[{$domain|escape}]" class="form-control select_email">
                                    {$approvers[$domain]}
                                </select>
                                <span class="tssggs-muted select_email_none">-</span>
                            </td>
                        </tr>
                    {/foreach}
                    </tbody>
                </table>
            </div>
            <div class="tssggs-actions" style="margin-top:16px;">
                <a href="clientarea.php?action=productdetails&id={$serviceid}" class="tssggs-btn">{$text->t('change_approval', 'Back')}</a>
                <button type="submit" class="tssggs-btn tssggs-btn--primary">{$text->t('change_approval', 'Change')}</button>
            </div>
            </div>
        </section>
    </form>
</div>



<script>

    $(document).ready(function (){

        $('#Primary_Sidebar-Service_Details_Overview-Information').removeClass('active');
        $('#Primary_Sidebar-Service_Details_Actions-ChangeApprovalMethod').addClass('active');

        // the whole page (title and form) leaves the hidden WHMCS tab: moving only the form left the title behind
        let clone_element = $('.mod-module .validate-ssl-unified').clone();
        $('.product-details').html(clone_element);
        $('.mod-module .validate-ssl-unified').remove();
        $('.product-details-tab-container').hide();
        $('#tabOverview .nav-tabs').hide();
    });

</script>

<script>

    $(document).ready(function (){

        // "for all domains": every row gets the method, the button shows which one is in use
        function markBulk() {
            var used = $('.product-details .select_method').map(function () { return $(this).val(); }).get();
            var same = used.length && used.every(function (m) { return m === used[0]; }) ? used[0] : '';
            $('.tssggs-seg__btn').each(function () { $(this).toggleClass('is-active', $(this).data('method') === same); });
        }
        $('body').on('click', '.tssggs-seg__btn', function () {
            $('.select_method').val($(this).data('method')).trigger('change');
        });

        $('body').on('change', '.select_method', function () {
            var email = $(this).val() === 'email';
            var row = $(this).closest('tr');
            row.find('select.select_email').toggle(email);
            row.find('.select_email_none').toggle(!email);
            markBulk();
        });

        // start on the current methods
        $('.select_method').trigger('change');

    });

</script>
</div>

<style>
/* the pages keep their fields; the blocks get the card look of the other product pages */
.validate-ssl-unified .card-body, .validate-ssl-unified .step2-validation-certificate,
.validate-ssl-unified .tab-content {
    background: #fff; border: 1px solid #e6e8eb; border-radius: 10px; padding: 18px 20px; margin-bottom: 16px;
    box-shadow: 0 1px 2px rgba(16,24,40,.04); text-align: left;
}
.validate-ssl-unified .card-title { font-size: 15px; font-weight: 600; margin: 0 0 12px; padding-bottom: 10px; border-bottom: 1px solid #eef0f2; }
.validate-ssl-unified form .form-group label { font-weight: 600; }
</style>

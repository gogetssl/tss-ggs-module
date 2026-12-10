<div class="validate-ssl-unified tssggs-cert tssggs-smime">
    <section class="tssggs-card tssggs-hero tssggs-hero--wait">
        <div class="tssggs-hero__head">
            <span class="tssggs-hero__icon">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
            </span>
            <div class="tssggs-hero__title">
                <h3>{$text->t('reissue_page', 'Reissue - Select a Validation Method')}</h3>
            </div>
        </div>
    </section>
    <div class="reissue-ssl-unified">

    <div class="card-body">
        <form method="post">

            <input type="hidden" name="customAction" value="sendReissue">
            <input type="hidden" name="token" value="{$csrfToken}">
            {foreach $postData as $key => $value}
                {if $key != 'token' && !is_array($value)}
                    <input type="hidden" name="{$key|escape}" value="{$value|escape}">
                {/if}
            {/foreach}

    
            <p class="tssggs-card__lead" style="padding:0 0 12px;">{$text->t('reissue_page', 'desc_validation')}</p>
            <dl class="tssggs-dl tssggs-dl--compact">
                {if in_array('email', $dcv_methods)}<dt>{$text->t('reissue_page', 'Email Address')}</dt><dd>{$text->t('reissue_page', 'The email to send the validation to is generated from a default list of addresses.')}</dd>{/if}
                {if in_array('dns', $dcv_methods)}<dt>{$text->t('reissue_page', 'DNS')}</dt><dd>{$text->t('reissue_page', 'Add a DNS CNAME record using the hash-values provided.')}</dd>{/if}
                {if in_array('http', $dcv_methods) || in_array('https', $dcv_methods)}<dt>{$text->t('reissue_page', 'HTTP FILE')}</dt><dd>{$text->t('reissue_page', 'Create a text file to be served from the domain name requested.')}</dd>{/if}
            </dl>

            {* one click sets the method of every domain; each row can still be changed on its own *}
            {if count($approvers) > 1}
            <div class="tssggs-bulk">
                <span class="tssggs-bulk__label">{$text->t('reissue_page', 'bulkMethodLabel')}</span>
                <div class="tssggs-seg" role="group">
                    {foreach $dcv_methods as $dcvMethod}
                        <button type="button" class="tssggs-seg__btn" data-method="{$dcvMethod|escape}">{$dcvMethod|upper}</button>
                    {/foreach}
                </div>
            </div>
            {/if}

            <div class="tssggs-scroll">
                <table class="tssggs-table tssggs-table--form">
                    <thead>
                    <tr>
                        <th>{$text->t('reissue_page', 'Domain')}</th>
                        <th>{$text->t('reissue_page', 'DCV Method')}</th>
                        <th>{$text->t('reissue_page', 'Email Address')}</th>
                    </tr>
                    </thead>
                    <tbody>
                    {foreach $approvers as $domain => $emails}
                        <tr>
                            <td><strong>{$domain|escape}</strong></td>
                            <td>
                                <select name="method[{$domain|escape}]" class="select_method form-control">
                                    {foreach $dcv_methods as $dcvMethod}<option value="{$dcvMethod|escape}">{$dcvMethod|upper}</option>{/foreach}
                                </select>
                            </td>
                            <td>
                                <select name="approver[{$domain|escape}]" class="form-control select_email">
                                    {$emails}
                                </select>
                                <span class="tssggs-muted select_email_none">-</span>
                            </td>
                        </tr>
                    {/foreach}
                    </tbody>
                </table>
            </div>

            <div class="tssggs-actions" style="margin-top:16px;">
                <button type="submit" class="tssggs-btn tssggs-btn--primary" id="btnOrderContinue">
                    {$text->t('reissue_page', 'Click to Continue')}
                </button>
            </div>

        </form>
    </div>
</div>

<script>
    $(document).ready(function (){
        let clone_element = $('.mod-module').clone();
        $('.product-details').html(clone_element);


        $('#Primary_Sidebar-Service_Details_Overview-Information').removeClass('active');
        $('#Primary_Sidebar-Service_Details_Actions-ReissueSSL').addClass('active');


        // "for all domains": every row gets the method, the button shows which one is in use
        function markBulk() {
            var used = $('.select_method').map(function () { return $(this).val(); }).get();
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

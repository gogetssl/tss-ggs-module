{* a certificate that is over: expired, cancelled, or a finished order without a certificate page (Home::indexHTML) *}
{if $closedState|default:''}
<div class="validate-ssl-unified tssggs-cert">
    <section class="tssggs-card tssggs-hero {if $closedState == 'cancelled'}tssggs-hero--bad{else}tssggs-hero--off{/if}">
        <div class="tssggs-hero__head">
            <span class="tssggs-hero__icon">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m14.5 9.5-5 5M9.5 9.5l5 5"/></svg>
            </span>
            <div class="tssggs-hero__title">
                <span class="tssggs-badge {if $closedState == 'cancelled'}tssggs-badge--bad{else}tssggs-badge--off{/if}">{$text->t('closedPage', $closedState)}</span>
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
            <p>{$text->t('closedPage', $closedState|cat:'Text')}</p>
            <div class="tssggs-actions">
                <a class="tssggs-btn tssggs-btn--primary" href="{$orderNewUrl|escape}">{$text->t('closedPage', 'orderNew')}</a>
            </div>
        </div>
    </section>
</div>
<script>
    $(document).ready(function () {
        // like the other certificate pages: the module page takes the place of WHMCS's product block
        var clone = $('.validate-ssl-unified').clone();
        $('.product-details').html(clone);
        $('.mod-module .validate-ssl-unified').remove();
        modPageRestToOverview();
        $('head').append($('link[href*="theme.css"]').first());
        $('.product-details').closest('.tab-pane').find('> .nav-tabs, > .tab-content').remove();
    });
</script>
{/if}

{*
    Wizard page 5 "Choose Products": the list of the Products page, loaded into this page. Its buttons (Import,
    Re-sync, the filters) belong to the Products page and put the list back into #tssggs-products.
    While a migration is planned a second note says that the existing products move as they are.
*}
{include file='admin/partials/alert.tpl' text={t key='step5.productsInfo'}}
{if $migrating}{include file='admin/partials/alert.tpl' text={t key='step5.migrationInfo'}}{/if}
{include file='admin/partials/lazy.tpl' url={url page='products'} id='tssggs-products' swap='innerHTML'}
{* Next Step asks first when products are ticked but not imported (Configuration::step5next); without htmx the link just goes on *}
<a class="mod-btn mod-btn--success mt30_custom" href="{$next}"
   hx-get="{$nextCheck}" hx-include="[data-row-check]:checked" hx-target="#tssggs-dialog" hx-swap="innerHTML"><span class="mod-btn-text">{t key='step5.next_step_btn'}</span></a>

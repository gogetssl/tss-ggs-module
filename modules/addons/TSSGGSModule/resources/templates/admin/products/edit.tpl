{*
    "Product Configuration" dialog of an imported product ($product from App\Libs\Products\ProductEditor::load).
    The SAN fields are there only for products that have the SAN options.
*}
{$f = 'index.data_tables.products.forms.configuration_form'}
{$p = 'index.data_tables.products.providers.configuration_provider'}
{include file='admin/partials/dialog_start.tpl' title={t key='index.data_tables.products.modals.configuration_modal.title'} action={url action='save'} target='#tssggs-products'}
    <input type="hidden" name="id" value="{$product.id}">

    <div class="mod-field">
        <label class="mod-field-label"><span>{t key="{$f}.remoteProductName"}</span></label>
        <input type="text" class="mod-input" value="{$product.remoteProductName}" readonly disabled>
    </div>
    {if $product.discontinued|default:false}
        {* M-06: the vendor product renewals and new orders are placed as while this one is discontinued *}
        <div class="mod-field" x-data="{ pick: '{$product.replacement|escape:'javascript'}' }">
            <label class="mod-field-label"><span>{t key="replacement"}</span></label>
            <select name="replacement" class="mod-input" x-model="pick">
                <option value="">{t key="replacement_none"}</option>
                {foreach $product.replacementChoices as $remoteId => $choice}
                    <option value="{$remoteId}"{if $product.replacement === (string)$remoteId} selected{/if}>{$choice.name} ({$choice.validation}{if $choice.cost12 !== null}, {t key="replacement_cost" cost=$choice.cost12|string_format:'%.2f'}{/if})</option>
                {/foreach}
            </select>
            <span class="mod-field-note mod-field-note--icon">{t key="replacement_description"}</span>
            {foreach $product.replacementChoices as $remoteId => $choice}
                {if $choice.warnings}
                    <div class="mod-alert mod-alert--soft mod-alert--warning" style="margin-top: 8px" x-show="pick === '{$remoteId|escape:'javascript'}'" x-cloak>
                        <div class="mod-alert-body">{t key="replacement_warning"}<ul>{foreach $choice.warnings as $warning}<li>{$warning}</li>{/foreach}</ul></div>
                    </div>
                {/if}
            {/foreach}
        </div>
    {/if}
    <div class="mod-field">
        <label class="mod-field-label"><span>{t key="{$f}.productName"}</span></label>
        <input type="text" name="productName" class="mod-input" value="{$product.productName}" required>
    </div>
    <div class="mod-field">
        <label class="mod-field-label"><span>{t key="{$f}.description"}</span></label>
        <textarea name="description" class="mod-input" rows="4">{$product.description}</textarea>
    </div>
    <div class="mod-field" x-data="{ setup: '{$product.autoSetup|escape:'javascript'}' }">
        <label class="mod-field-label"><span>{t key="{$f}.autoSetup"}</span></label>
        <select name="autoSetup" class="mod-input" x-model="setup">
            {foreach ['order' => 'autoSetupOrder', 'payment' => 'autoSetupPayment', 'on' => 'autoSetupOn', 'off' => 'autoSetupOff'] as $value => $text}
                <option value="{$value}"{if $product.autoSetup === $value} selected{/if}>{t key="{$p}.{$text}"}</option>
            {/foreach}
        </select>
        <div class="mod-alert mod-alert--soft mod-alert--warning" style="margin-top: 8px" x-show="setup === 'order'" x-cloak>
            <div class="mod-alert-body">{t key="{$f}.autoSetupBeforePayment"}</div>
        </div>
    </div>

    {if $product.hasSan}
        <div class="mod-field mod-check mod-gap-b mod-solo">
            {include file='admin/partials/yesno.tpl' name='enableSan' label={t key="{$f}.enableSan"} on=$product.enableSan}
        </div>
        <div class="mod-field">
            <label class="mod-field-label"><span>{t key="{$f}.includedSan"}</span></label>
            <input type="number" name="includedSan" class="mod-input" min="0" max="{$product.maxIncluded}" value="{$product.includedSan}">
        </div>
    {/if}
    {if $product.hasWildcard}
        <div class="mod-field mod-check mod-gap-b mod-solo">
            {include file='admin/partials/yesno.tpl' name='enableWildcard' label={t key="{$f}.enableWildcard"} on=$product.enableWildcard}
        </div>
        <div class="mod-field">
            <label class="mod-field-label"><span>{t key="{$f}.includedWildcard"}</span></label>
            <input type="number" name="includedWildcard" class="mod-input" min="0" max="{$product.maxIncluded}" value="{$product.includedWildcard}">
        </div>
    {/if}

    <div class="mod-field mod-check mod-gap-b mod-solo">
        {include file='admin/partials/yesno.tpl' name='hidden' label={t key="{$f}.hidden"} on=$product.hidden}
    </div>
    <div class="mod-field">
        <label class="mod-field-label"><span>{t key="{$f}.payType"}</span></label>
        <select name="payType" class="mod-input">
            {foreach ['recurring' => 'payTypeRecurring', 'onetime' => 'payTypeOnetime', 'free' => 'payTypeFree'] as $value => $text}
                <option value="{$value}"{if $product.payType === $value} selected{/if}>{t key="{$p}.{$text}"}</option>
            {/foreach}
        </select>
    </div>
    <div class="mod-field">
        <label class="mod-field-label"><span>{t key="{$f}.months"}</span></label>
        {* WHMCS bills up to 36 months (Triennially): a longer term only fits a one-time payment *}
        <select name="months" class="mod-input">
            <option value="0"{if !$product.months} selected{/if}>{t key="{$p}.monthsBillingCycle"}</option>
            {foreach $product.terms as $months}
                <option value="{$months}"{if $product.months == $months} selected{/if}>{if $months > $maxRecurring}{t key="{$p}.monthsValueOneTime" months=$months}{else}{t key="{$p}.monthsValue" months=$months}{/if}</option>
            {/foreach}
        </select>
    </div>
    <div class="mod-field">
        <label class="mod-field-label"><span>{t key="{$f}.margin"}</span></label>
        <input type="text" name="margin" class="mod-input" value="{$product.margin}" placeholder="{t key="{$f}.margin_placeholder"}">
    </div>
    <div class="mod-field">
        <label class="mod-field-label"><span>{t key="{$f}.processingGuide"}</span></label>
        <textarea name="processingGuide" class="mod-input" rows="4">{$product.processingGuide}</textarea>
        <span class="mod-field-note mod-field-note--icon">{t key="{$f}.processingGuide_description"}</span>
    </div>
    <div class="mod-field">
        <label class="mod-field-label"><span>{t key="{$f}.issuedMessage"}</span></label>
        <textarea name="issuedMessage" class="mod-input" rows="4">{$product.issuedMessage}</textarea>
        <span class="mod-field-note mod-field-note--icon">{t key="{$f}.issuedMessage_description"}</span>
    </div>
{include file='admin/partials/dialog_end.tpl'}

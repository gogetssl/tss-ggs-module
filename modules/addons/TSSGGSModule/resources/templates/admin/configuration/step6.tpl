{*
    Wizard page 6 "Finalization": what is in place, what to do next, and the button that ends the wizard.
    $pending: "migrate" was chosen but no migration has completed yet. $products: "<b>N Products imported</b> ...".
    The texts with <b> are the module's own HTML. The numbers in front of the next steps come from the list itself.
*}
<span class="tssggs-html">
<div class="tssggs-done">
    <div class="tssggs-done__hero">
        <span class="tssggs-done__badge" aria-hidden="true">{icon name='check'}</span>
        <div>
            <h3 class="tssggs-done__title">{t key='step6.done_title'}</h3>
            <p class="tssggs-done__lead">{t key='step6.done_text'}</p>
        </div>
    </div>

    {if $pending}
        <div class="tssggs-note is-warn">{t key='step6.migration_pending' html=true}</div>
    {/if}

    <ul class="tssggs-done__checks">
        <li><span class="tssggs-done__tick" aria-hidden="true">{icon name='check-circle'}</span><span>{t key='step6.step6_api' html=true}</span></li>
        <li><span class="tssggs-done__tick" aria-hidden="true">{icon name='check-circle'}</span><span>{$products nofilter}</span></li>
    </ul>

    <h4 class="tssggs-done__subtitle">{t key='step6.title_list'}</h4>
    <ol class="tssggs-done__next">
        {capture name='next1'}{t key='step6.item_list1' html=true}{/capture}
        {capture name='next2'}{t key='step6.item_list2' html=true}{/capture}
        <li><span class="tssggs-done__icon" aria-hidden="true">{icon name='tag-outline'}</span><span>{$smarty.capture.next1|regex_replace:'/^\s*\d+\.\s*/':'' nofilter}</span></li>
        <li><span class="tssggs-done__icon" aria-hidden="true">{icon name='cog-outline'}</span><span>{$smarty.capture.next2|regex_replace:'/^\s*\d+\.\s*/':'' nofilter}</span></li>
    </ol>
</div>
</span>
<form method="post" action="{url action='finalize'}" class="mod-w-full">
    <input type="hidden" name="token" value="{$token}">
    <div class="mod-bar-tools">
        <button type="submit" class="mod-btn mod-btn--success"><span class="mod-btn-text">{t key='step6.finalize'}</span></button>
    </div>
</form>

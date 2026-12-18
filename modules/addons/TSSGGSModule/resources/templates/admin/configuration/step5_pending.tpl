{*
    Wizard page 5: Next Step was clicked while products are ticked but not imported ($count, $ids comma separated).
    Import them: the list's import dialog (product group, prices) replaces this one and goes on to the next page
    after the import ($importUrl carries then=wizard). Continue without importing: on to $next. Cancel: back to the list.
*}
<div class="mod-modal show mod-modal--zoom" data-dialog>
    <div class="mod-modal-frame">
        <div class="mod-modal-sheet">
            <div class="mod-modal-head mod-bar">
                <div class="mod-bar-title mod-text-md"><span class="mod-text-dim mod-text-regular">{t key='step5.pending_title'}</span></div>
                <div class="mod-bar-tools">
                    <button type="button" class="mod-btn mod-btn--xs mod-btn--default mod-btn--icon mod-btn--link mod-btn--plain mod-modal-close" aria-label="{t key='admin.kernel.cancel'}" data-dialog-close>
                        <span class="mod-btn-icon tssggs-icobox">{icon name='close'}</span>
                    </button>
                </div>
            </div>
            <div class="mod-modal-body mod-solo">
                <p>{t key='step5.pending_text' count=$count}</p>
                <input type="hidden" name="ids" value="{$ids}" id="tssggs-step5-ids">
            </div>
            <div class="mod-modal-foot">
                <button type="button" class="mod-btn mod-btn--success" hx-get="{$importUrl}" hx-include="#tssggs-step5-ids" hx-target="#tssggs-dialog" hx-swap="innerHTML">
                    <span class="mod-btn-icon tssggs-icobox">{icon name='import'}</span><span class="mod-btn-text">{t key='step5.pending_import'}</span>
                </button>
                <a class="mod-btn mod-btn--default mod-btn--outline" href="{$next}"><span class="mod-btn-text">{t key='step5.pending_skip'}</span></a>
                <button type="button" class="mod-btn mod-btn--danger mod-btn--outline mod-btn--plain" data-dialog-close><span class="mod-btn-text">{t key='admin.kernel.cancel'}</span></button>
            </div>
        </div>
    </div>
</div>

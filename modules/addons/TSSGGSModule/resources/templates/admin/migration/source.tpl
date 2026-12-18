{*
    One legacy module ($src), laid out for the reseller: the start panel first (what the migration means for the
    clients, the one choice that may block the start, the Start button), then what a run does step by step, what
    stays the same and how to undo it, the products to choose for, and the numbers folded away at the end.
    The whole block is the start form: the choices further down are sent with the Start button at the top. The
    rarer variants (without the cPanel keys / keeping the legacy module active / standalone) are under "More
    options". In the wizard the start comes back to the wizard's migration step.
*}
{$m = 'admin.migration'}
<form class="tssggs-mig tssggs-migration__source" method="post" action="{url page='migration' action='start'}" data-confirm="{t key="{$m}.confirm_start"}" data-confirm-title="{t key="{$m}.title"}">
    <input type="hidden" name="token" value="{$token}">
    <input type="hidden" name="source" value="{$src.source}">
    {if $wizard}<input type="hidden" name="return" value="wizard">{/if}

    <section class="tssggs-mig__hero">
        <div class="tssggs-mig__hero-head">
            <span class="tssggs-mig__badge">{icon name='sync'}</span>
            <div class="tssggs-mig__hero-text">
                <h3 class="tssggs-mig__title">{$src.heroTitle}</h3>
                {if $src.state !== 'nothing'}<p class="tssggs-mig__from">{$src.heroFrom}</p>{/if}
                {if $src.state === 'start'}<p class="tssggs-mig__promise">{$src.heroPromise}</p>{/if}
            </div>
        </div>

        <span class="tssggs-html">
            {if $src.supportTone !== 'ok'}
                <div class="tssggs-note is-{$src.supportTone}"><b>{$src.supportText}</b>{if $src.supportMore !== ''} {$src.supportMore}{/if}</div>
            {elseif $src.supportMore !== ''}
                <div class="tssggs-note is-warn">{$src.supportMore}</div>
            {/if}
            {if $src.credentialsMissing}<div class="tssggs-note is-warn">{$src.credentials}</div>{/if}

            {if $src.state === 'nothing'}
                <div class="tssggs-note is-ok">{t key="{$m}.nothing_left"}</div>
            {elseif $src.state === 'old'}
                <div class="tssggs-note is-bad">{t key="{$m}.unsupported_version_hint"}</div>
            {else}
                {if $src.toChoose}
                    <a class="tssggs-mig__gate" href="#tssggs-mig-choose-{$src.source}">{icon name='alert-outline'}<span>{$src.mapTitle}</span><u>{t key="{$m}.choose_below"}</u></a>
                {/if}
                <div class="tssggs-mig__actions">
                    <button type="submit" class="mod-btn mod-btn--success tssggs-mig__start" name="variant" value="default">{t key="{$m}.btn_start"}</button>
                    <a class="mod-btn mod-btn--default" href="{url page='migration' action='report' source=$src.source}">{icon name='tray-arrow-down'} {t key="{$m}.btn_preview"}</a>
                    {if $src.hasKeys || !$wizard}
                        <details class="tssggs-mig__more">
                            <summary>{t key="{$m}.more_options"} {icon name='chevron-down'}</summary>
                            <div class="tssggs-mig__menu">
                                {if $src.hasKeys}
                                    <button type="submit" name="variant" value="nokeys"><b>{t key="{$m}.btn_start_nokeys"}</b><span>{t key="{$m}.more_nokeys_hint"}</span></button>
                                {/if}
                                {if !$wizard}
                                    <button type="submit" name="variant" value="keeplegacy"><b>{t key="{$m}.btn_start_keeplegacy"}</b><span>{t key="{$m}.more_keeplegacy_hint"}</span></button>
                                    {* leaves the legacy module as it is: not a start, so the choices below are not asked for *}
                                    <button type="submit" formaction="{url page='migration' action='skip'}" formnovalidate data-no-confirm><b>{t key="{$m}.btn_skip"}</b><span>{t key="{$m}.more_skip_hint"}</span></button>
                                {/if}
                            </div>
                        </details>
                    {/if}
                </div>
            {/if}
        </span>
    </section>

    {if $src.state === 'start'}
        <section class="tssggs-mig__section">
            <h4 class="tssggs-mig__heading">{t key="{$m}.steps_title"}</h4>
            <ol class="tssggs-mig__steps">
                {foreach $src.steps as $step}
                    <li class="is-todo">
                        <span class="tssggs-mig__dot">{icon name=$step.icon}</span>
                        <b>{$step.title}</b>
                        <span>{$step.text}</span>
                    </li>
                {/foreach}
            </ol>
            <p class="tssggs-muted">{t key="{$m}.steps_hint"}</p>
        </section>

        <div class="tssggs-mig__panels">
            <div class="tssggs-mig__panel">
                <h4 class="tssggs-mig__heading">{icon name='shield-check-outline'} {t key="{$m}.safe_title"}</h4>
                <ul>{foreach $src.safe as $line}<li>{icon name='check'} {$line}</li>{/foreach}</ul>
            </div>
            <div class="tssggs-mig__panel">
                <h4 class="tssggs-mig__heading">{icon name='restore'} {t key="{$m}.undo_title"}</h4>
                <ul>{foreach $src.undo as $line}<li>{icon name='undo'} {$line}</li>{/foreach}</ul>
            </div>
        </div>

        {if $src.toChoose}
            <section class="tssggs-mig__section tssggs-mig__choose" id="tssggs-mig-choose-{$src.source}">
                <span class="tssggs-html">
                    <div class="tssggs-note is-warn"><b>{$src.mapTitle}</b><br>{t key="{$m}.map_intro"}</div>
                    <table class="tssggs-table tssggs-map">
                        <thead><tr><th>{t key="{$m}.map_col_legacy"}</th><th>{t key="{$m}.map_col_services"}</th><th>{t key="{$m}.map_col_choice"}</th></tr></thead>
                        <tbody>
                            {foreach $src.toChoose as $item}
                                <tr>
                                    <td>{$item.label}{if $item.unsupported}<br><span class="tssggs-muted">{t key="{$m}.map_unsupported"}</span>{/if}</td>
                                    <td>{$item.services}</td>
                                    <td>
                                        <select class="mod-input" name="map[{$item.ref}]" required data-native>
                                            <option value="">{t key="{$m}.map_choose"}</option>
                                            <option value="record">{t key="{$m}.map_record"}</option>
                                            {if $item.same}
                                                <optgroup label="{t key="{$m}.map_same_brand"}">
                                                    {foreach $item.same as $option}<option value="{$option.id}">{$option.name}</option>{/foreach}
                                                </optgroup>
                                            {/if}
                                            {if $item.other}
                                                <optgroup label="{t key="{$m}.map_all_products"}">
                                                    {foreach $item.other as $option}<option value="{$option.id}">{$option.name}</option>{/foreach}
                                                </optgroup>
                                            {/if}
                                        </select>
                                    </td>
                                </tr>
                            {/foreach}
                        </tbody>
                    </table>
                    <p class="tssggs-muted">{t key="{$m}.map_record_hint"}</p>
                </span>
            </section>
        {/if}
    {/if}

    <details class="tssggs-mig__fold">
        <summary>{t key="{$m}.details_title"}</summary>
        <span class="tssggs-html">
            <div class="tssggs-cards">
                {foreach $src.cards as $card}
                    <div class="tssggs-card">
                        <div class="tssggs-card__label">{$card.label}</div>
                        <div class="tssggs-card__value">{$card.value}</div>
                        <div class="tssggs-card__sub">{$card.sub}</div>
                    </div>
                {/foreach}
            </div>
            {if $src.supportTone === 'ok'}<p class="tssggs-muted">{$src.supportText}</p>{/if}
            {if $src.unsupported !== ''}<p class="tssggs-muted">{$src.unsupported}</p>{/if}
            {if $src.quiet !== ''}<p class="tssggs-muted">{$src.quietTitle}: {$src.quiet}</p>{/if}
            {if $src.others !== ''}<p class="tssggs-muted">{$src.others}</p>{/if}
            {if !$src.credentialsMissing}<p class="tssggs-muted">{$src.credentials}</p>{/if}
            <p class="tssggs-muted">{t key="{$m}.choice_current"} <b>{$src.choice}</b></p>
        </span>
    </details>
</form>

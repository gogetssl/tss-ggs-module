<div class="tssggs-client tssggs-organizations">
    {* texts: $t = $_LANG['organizations'] of the server module language files (already HTML-encoded) *}
    {if $error}<div class="alert alert-danger">{$error|escape}</div>{/if}
    {if $success}<div class="alert alert-success">{$success}</div>{/if}

    <div class="panel panel-default">
        {* the title with its explanation and the add button share one row (no Bootstrap 3 floats:
           the Twenty-One theme is Bootstrap 4 and does not clear them) *}
        <div style="display:flex;align-items:flex-end;justify-content:space-between;gap:16px;margin:0 0 12px;">
            <div style="max-width:640px;">
                <h2 style="margin:0 0 6px;">{$t.title}</h2>
                <p class="text-muted" style="margin:0;">{$t.intro}</p>
            </div>
            {if !$showForm}<a class="btn btn-primary btn-sm" style="flex:none;" href="{$moduleUrl}&amp;page=organizations&amp;add=1">{$t.add}</a>{/if}
        </div>
        {if $organizations}
            <table class="table table-striped" style="margin-bottom:0;">
                <thead>
                    <tr><th>{$t.name}</th><th>{$t.address}</th><th>{$t.status}</th><th style="width:1%;"></th></tr>
                </thead>
                <tbody>
                    {foreach $organizations as $org}
                        <tr>
                            <td>
                                <strong>{$org.name|escape}</strong>
                                {if $org.assumedName}<br><small class="text-muted">{$org.assumedName|escape}</small>{/if}
                            </td>
                            <td>{$org.address|escape}{if $org.phone}<br><small class="text-muted">{$org.phone|escape}</small>{/if}</td>
                            <td>
                                {if $org.validations}
                                    {foreach $org.validations as $validation}
                                        <div>{$validation.label|escape}:
                                            {assign var=statusKey value="status_"|cat:$validation.status}
                                            {if isset($t[$statusKey])}{$t[$statusKey]}{else}{$validation.status|escape}{/if}{if $validation.until} ({$validation.until|escape}){/if}
                                        </div>
                                    {/foreach}
                                {elseif $org.submitted}
                                    {assign var=statusKey value="status_"|cat:$org.status}
                                    {if isset($t[$statusKey])}{$t[$statusKey]}{elseif $org.status}{$org.status|escape}{else}<span class="text-muted">-</span>{/if}
                                {else}
                                    <span class="text-muted">{$t.notSubmitted}</span>
                                {/if}
                            </td>
                            <td style="white-space:nowrap;">
                                {if !$org.submitted}
                                    <a class="btn btn-default btn-xs" href="{$moduleUrl}&amp;page=organizations&amp;edit={$org.id}">{$t.edit}</a>
                                {else}
                                    <span class="text-muted" title="{$t.submittedLocked}"><i class="fas fa-lock"></i></span>
                                {/if}
                                <form method="post" action="{$moduleUrl}&amp;page=organizations" style="display:inline;" onsubmit="return confirm(this.getAttribute('data-confirm'));" data-confirm="{$t.removeConfirm}">
                                    <input type="hidden" name="token" value="{$token}">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="{$org.id}">
                                    <button type="submit" class="btn btn-default btn-xs">{$t.remove}</button>
                                </form>
                            </td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        {else}
            <div class="panel-body text-muted">{$t.none}</div>
        {/if}
    </div>

    {if $showForm}
    <div class="panel panel-default">
        <div class="panel-heading"><h3 class="panel-title">{if $form.id}{$t.edit}{else}{$t.add}{/if}</h3></div>
        <div class="panel-body">
            <form method="post" action="{$moduleUrl}&amp;page=organizations">
                <input type="hidden" name="token" value="{$token}">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="{$form.id|intval}">
                <div class="row">
                    <div class="col-md-12 form-group">
                        <label for="org_name">{$t.name} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="org_name" name="org_name" maxlength="255" value="{$form.name|escape}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="org_assumed_name">{$t.assumedName}</label>
                        <input type="text" class="form-control" id="org_assumed_name" name="org_assumed_name" maxlength="255" value="{$form.assumed_name|escape}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="org_division">{$t.division}</label>
                        <input type="text" class="form-control" id="org_division" name="org_division" maxlength="64" value="{$form.division|escape}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label for="org_duns">{$t.duns}</label>
                        <input type="text" class="form-control" id="org_duns" name="org_duns" maxlength="11" value="{$form.duns|escape}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="org_address_line_1">{$t.address1} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="org_address_line_1" name="org_address_line_1" maxlength="255" value="{$form.address_line_1|escape}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="org_address_line_2">{$t.address2}</label>
                        <input type="text" class="form-control" id="org_address_line_2" name="org_address_line_2" maxlength="255" value="{$form.address_line_2|escape}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="org_city">{$t.city} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="org_city" name="org_city" maxlength="128" value="{$form.city|escape}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="org_region">{$t.region}</label>
                        <input type="text" class="form-control" id="org_region" name="org_region" maxlength="128" value="{$form.region|escape}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="org_postal_code">{$t.postalCode}</label>
                        <input type="text" class="form-control" id="org_postal_code" name="org_postal_code" maxlength="32" value="{$form.postal_code|escape}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="org_country">{$t.country} <span class="text-danger">*</span></label>
                        <select class="form-control" id="org_country" name="org_country">
                            {foreach $countries as $code => $name}
                                <option value="{$code|escape}"{if $code == $form.country} selected{/if}>{$name|escape}</option>
                            {/foreach}
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="org_phone">{$t.phone} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="org_phone" name="org_phone" maxlength="32" value="{$form.phone|escape}">
                    </div>
                </div>

                <h4>{$t.contact}</h4>
                <p class="text-muted">{$t.contactIntro}</p>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label for="contact_first_name">{$t.firstName}</label>
                        <input type="text" class="form-control" id="contact_first_name" name="contact_first_name" value="{$form.contact.first_name|escape}">
                    </div>
                    <div class="col-md-6 form-group">
                        <label for="contact_last_name">{$t.lastName}</label>
                        <input type="text" class="form-control" id="contact_last_name" name="contact_last_name" value="{$form.contact.last_name|escape}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="contact_email">{$t.email}</label>
                        <input type="email" class="form-control" id="contact_email" name="contact_email" value="{$form.contact.email|escape}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="contact_title">{$t.jobTitle}</label>
                        <input type="text" class="form-control" id="contact_title" name="contact_title" value="{$form.contact.title|escape}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label for="contact_phone">{$t.phone}</label>
                        <input type="text" class="form-control" id="contact_phone" name="contact_phone" maxlength="32" value="{$form.contact.phone|escape}">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">{$t.save}</button>
                {if $organizations}<a class="btn btn-default" href="{$moduleUrl}&amp;page=organizations">{$t.cancel}</a>{/if}
            </form>
        </div>
    </div>
    {/if}
</div>

<div class="validate-ssl-unified tssggs-cert tssggs-smime">
    <section class="tssggs-card tssggs-hero tssggs-hero--wait">
        <div class="tssggs-hero__head">
            <span class="tssggs-hero__icon">
                <svg class="tssggs-ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/></svg>
            </span>
            <div class="tssggs-hero__title">
                <h3>{$text->t('reissue_page', 'Reissue Certificate')}</h3>
            </div>
        </div>
    </section>
    <div class="reissue-ssl-unified">


    <div class="card-body">

        {if $errors}
            <div class="alert alert-danger">
                {$errors|escape:'html':'UTF-8':false}
            </div>
        {/if}

        <form method="post" action="clientarea.php?action=productdetails&id={$serviceid}&mod-action=reissueSSL&step=two">

    
            <div class="alert alert-info">{$text->t('reissue_page', 'desc_page')}</div>
            {if $ipProduct}<div class="alert alert-warning">{$ip_csr_hint|escape:'html':'UTF-8':false}</div>{/if}

            <div class="form-group">
                <label for="inputCsr" class="text-md-right">{$text->t('reissue_page', 'Certificate Signing Request')}</label>

                {if $post_csr}
                    <textarea name="csr" id="inputCsr" rows="7" class="form-control">{$post_csr|escape}</textarea>
                {else}
                    <textarea name="csr" id="inputCsr" rows="7" class="form-control">-----BEGIN CERTIFICATE REQUEST-----

        -----END CERTIFICATE REQUEST-----</textarea>
                {/if}

                {if $enable_csr}
                    <button type="button" data-toggle="modal" data-target="#csrGeneration" class="btn btn-primary" style="margin-top:10px;">{$text->t('reissue_page', 'Generate CSR')}</button>
                    <button type="button" id="downloadPkey" class="btn btn-default" style="margin-left:10px;margin-top:10px;display:none;">{$text->t('reissue_page', 'Download Private Key')}</button>
                    <input type="hidden" id="pkeyField" value="">

                    <div class="modal fade" id="csrGeneration" tabindex="-1" role="dialog">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                                <div class="modal-header" style="display:block;">
                                    <button style="float:right;" type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                                    <h4 style="float:left;" class="modal-title">{$text->t('reissue_page', 'Generate CSR')}</h4>
                                </div>
                                <div class="modal-body">
                                    <div class="form-group">
                                        <label class="control-label" for="C">{$text->t('reissue_page', 'Country')}</label>
                                        <select class="form-control generateCsrInput" id="countryName" name="C">
                                            {foreach $countries as $code => $data}
                                                <option value="{$code|escape}">{$data.name|escape}</option>
                                            {/foreach}
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="control-label" for="ST">{$text->t('reissue_page', 'State or Province')}</label>
                                        <input {if $use_profile_data}value="{$client.state|escape:'html':'UTF-8':false}"{/if} class="form-control generateCsrInput" id="stateOrProvinceName" placeholder="{$text->t('reissue_page', 'State or Province')}" name="ST" type="text">
                                    </div>
                                    <div class="form-group">
                                        <label class="control-label" for="L">{$text->t('reissue_page', 'Locality')}</label>
                                        <input {if $use_profile_data}value="{$client.city|escape:'html':'UTF-8':false}"{/if} class="form-control generateCsrInput" id="localityName" placeholder="{$text->t('reissue_page', 'Locality')}" name="L" type="text">
                                    </div>
                                    <div class="form-group">
                                        <label class="control-label" for="O">{$text->t('reissue_page', 'Organization')}</label>
                                        <input {if $use_profile_data}value="{$client.companyname|escape:'html':'UTF-8':false}"{/if} class="form-control generateCsrInput" id="organizationName" placeholder="{$text->t('reissue_page', 'Organization')}" name="O" type="text">
                                    </div>
                                    <div class="form-group">
                                        <label class="control-label" for="OU">{$text->t('reissue_page', 'Organization Unit')}</label>
                                        <input {if $use_profile_data}value="IT"{/if} class="form-control generateCsrInput" id="organizationalUnitName" placeholder="{$text->t('reissue_page', 'Organization Unit')}" type="text">
                                    </div>
                                    <div class="form-group"{if $ipProduct} style="display:none;"{/if}>
                                        <label class="control-label" for="CN">{$text->t('reissue_page', 'Common Name')}</label>
                                        <input {if $use_profile_data}value="{$domain|escape}"{/if} class="form-control generateCsrInput" autocomplete="off" id="commonName" placeholder="{$text->t('reissue_page', 'Common Name')}" name="CN" type="text">
                                    </div>
                                    <div class="form-group">
                                        <label class="control-label" for="EA">{$text->t('reissue_page', 'Email')}</label>
                                        <input {if $use_profile_data}value="{$client.email|escape:'html':'UTF-8':false}"{/if} class="form-control generateCsrInput" id="emailAddress" placeholder="{$text->t('reissue_page', 'Email')}" name="EA" type="text">
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-default" data-dismiss="modal">{$text->t('reissue_page', 'Close')}</button>
                                    <button type="button" id="generateCSRFunc" class="btn btn-primary">{$text->t('reissue_page', 'Generate')}</button>
                                </div>
                            </div>
                        </div>
                    </div>

                {/if}

                <div class="alert alert-warning csr_validation_error" style="margin-top:10px;display:none">{$text->t('reissue_page', 'CSR is invalid. Please check your CSR and try again')}</div>
                <div class="csr_details_validation" style="display:none">
                    <h4>{$text->t('reissue_page', 'CSR Details')}</h4>
                    <div class="row">
                        <div class="col-sm-6 col-xs-12">
                            <p>{$text->t('reissue_page', 'Common Name (CN)')}: <span class="commonName"></span></p>
                            <p>{$text->t('reissue_page', 'Company')}: <span class="companyName"></span></p>
                            <p>{$text->t('reissue_page', 'State')}: <span class="stateName"></span></p>
                            <p style="border:0;">{$text->t('reissue_page', 'Country')}: <span class="countryName"></span></p>
                        </div>
                        <div class="col-sm-6 col-xs-12">
                            <p>{$text->t('reissue_page', 'Email')}: <span class="emailName"></span></p>
                            <p>{$text->t('reissue_page', 'Division')}: <span class="divisionName"></span></p>
                            <p>{$text->t('reissue_page', 'City')}: <span class="cityName"></span></p>
                        </div>
                    </div>
                </div>

            </div>


            {if $autoinstall_key}
                <div class="checkbox tssggs-reissue-autoinstall" style="margin:10px 0 20px;">
                    <label>
                        <input type="checkbox" name="use_autoinstall_key" value="1" checked onchange="document.getElementById('inputCsr').closest('.form-group').style.display = this.checked ? 'none' : '';">
                        {$text->t('reissue_page', 'reissue_autoinstall_key')}
                    </label>
                    <small class="text-muted" style="display:block;">{$text->t('reissue_page', 'reissue_autoinstall_key_desc')}</small>
                </div>
                <script>document.addEventListener('DOMContentLoaded', function () { var f = document.getElementById('inputCsr'); if (f) { f.closest('.form-group').style.display = 'none'; } });</script>
            {/if}

            {if $buy_sans_url}
                <p style="margin:10px 0 20px;">{$text->t('reissue_page', 'reissue_buy_sans_desc')} <a href="{$buy_sans_url|escape}" class="btn btn-default btn-sm">{$text->t('reissue_page', 'reissue_buy_sans')}</a></p>
            {/if}

            {if $sans || $sans_wildcard}
                <div><strong>{$text->t('reissue_page', 'Subject Alternative Names (SANs)')}</strong></div>
            {/if}

            {if $sans}
                <fieldset>
                    <div class="form-group row">
                        <label class="col-md-4 col-form-label text-md-right" for="inputAdditionalField">{$lang_san nofilter}</label>
                        <div class="col-md-8">
                            <textarea name="fields[sans_domains]" cols="60" rows="" class="form-control">{$post_san|escape}</textarea> {$text->t('reissue_page', 'desc_san')}
                        </div>
                    </div>
                </fieldset>
            {/if}

            {if $sans_wildcard}
                <fieldset>
                    <div class="form-group row">
                        <label class="col-md-4 col-form-label text-md-right" for="inputAdditionalField">{$lang_san_wildcard nofilter}</label>
                        <div class="col-md-8">
                            <textarea name="fields[sans_domains_wildcard]" cols="60" rows="" class="form-control">{$post_san_wildcard|escape}</textarea> {$text->t('reissue_page', 'desc_san_wildcard')}
                        </div>
                    </div>
                </fieldset>
            {/if}

            <div class="text-center">
                <button type="submit" class="btn btn-primary">
                    {$text->t('reissue_page', 'Click to Continue')}
                </button>
            </div>

        </form>

    </div>

</div>

<style>
    .csr_details_validation {
        border: 1px solid #ddd;
        padding:20px;
        margin-top:20px;
        background-color: #f9f9f9;
        border-radius: 6px;
        margin-bottom: 20px;
    }
    .csr_details_validation h4 {
        font-weight: 600;
        font-size:19px;
        margin-bottom: 15px;
    }
    .csr_details_validation p {
        padding-bottom:5px;
        margin-bottom:5px;
        letter-spacing: 0.1px;
        border-bottom: 1px solid #ddd;
        font-size:15px;
        font-weight: 700;
    }
    .csr_details_validation p span{
        font-weight: 500;
    }
    .has-error label {
        color: #a94442;
    }
    .has-error input {
        border-color: #a94442;
    }
</style>

<script>

    $(document).ready(function (){
        let clone_element = $('.mod-module').clone();
        $('.product-details').html(clone_element);


        $('#Primary_Sidebar-Service_Details_Overview-Information').removeClass('active');
        $('#Primary_Sidebar-Service_Details_Actions-ReissueSSL').addClass('active');
    });

    $(document).ready(function(){

        {if $default_csr_country}

        $('#countryName').val('{$default_csr_country|escape:'javascript'}');

        {/if}

        {if $use_profile_data}

        $('#countryName').val('{$client.country|escape:'javascript'}');

        {/if}


        function validateFormCSR()
        {
            let validate = true;

            let C = $('#countryName').val();
            let SP = $('#stateOrProvinceName').val();
            let L = $('#localityName').val();
            let O = $('#organizationName').val();
            let UN = $('#organizationalUnitName').val();
            let CN = $('#commonName').val();
            let EA = $('#emailAddress').val();

            if(SP == '')
            {
                validate = false;
                $('#stateOrProvinceName').parent('.form-group').addClass('has-error');
            }
            else
            {
                $('#stateOrProvinceName').parent('.form-group').removeClass('has-error');
            }

            if(L == '')
            {
                validate = false;
                $('#localityName').parent('.form-group').addClass('has-error');
            }
            else
            {
                $('#localityName').parent('.form-group').removeClass('has-error');
            }

            if(O == '')
            {
                validate = false;
                $('#organizationName').parent('.form-group').addClass('has-error');
            }
            else
            {
                $('#organizationName').parent('.form-group').removeClass('has-error');
            }

            if(UN == '')
            {
                validate = false;
                $('#organizationalUnitName').parent('.form-group').addClass('has-error');
            }
            else
            {
                $('#organizationalUnitName').parent('.form-group').removeClass('has-error');
            }

            if(CN == '' && !{if $ipProduct}true{else}false{/if})
            {
                validate = false;
                $('#commonName').parent('.form-group').addClass('has-error');
            }
            else
            {
                $('#commonName').parent('.form-group').removeClass('has-error');
            }

            if(EA == '')
            {
                validate = false;
                $('#emailAddress').parent('.form-group').addClass('has-error');
            }
            else
            {
                $('#emailAddress').parent('.form-group').removeClass('has-error');
            }


            if(validate == true)
            {
                return true;
            }
            else
            {
                $('#csrGeneration .modal-body .alert-danger').remove();
                $('#csrGeneration .modal-body').prepend('<div class="alert alert-danger">Please fill the fields</div>');
            }

            return false;
        }

        function generateCSR() {

            if(validateFormCSR() == false)
            {
                return false;
            }

            let C = $('#countryName').val();
            let SP = $('#stateOrProvinceName').val();
            let L = $('#localityName').val();
            let O = $('#organizationName').val();
            let UN = $('#organizationalUnitName').val();
            let CN = $('#commonName').val();
            let EA = $('#emailAddress').val();

            $.ajax({
                url: "clientarea.php?action=productdetails&id={$serviceid}&mod-page=home&mod-action=generateCSR&json=1",
                method: "POST",
                dataType: "json",
                data: {
                    country: C,
                    state: SP,
                    locality: L,
                    organization: O,
                    unit_name: UN,
                    common_name: CN,
                    email_address: EA,
                    token: (typeof csrfToken !== 'undefined' ? csrfToken : '{$csrfToken}')
                },
                beforeSend: function () {
                    $('#generateCSRFunc').html('Loading...');
                    $('#generateCSRFunc').prop('disabled', true);
                }
            })

                .done(res => {

                    if(res.data.json.status == 'success') {
                        let newCSR = res.data.json.data.csr;
                        let newPkey = res.data.json.data.private_key;
                        $('#inputCsr').val(newCSR).trigger('input');
                        $('#csrGeneration').modal('hide')
                        $('#downloadPkey').show();
                        $('#pkeyField').val(newPkey);
                    }
                    else
                    {
                        $('#csrGeneration .modal-body .alert-danger').remove();
                        $('#csrGeneration .modal-body').prepend('<div class="alert alert-danger">'+res.data.json.message+'</div>');
                    }

                    $('#generateCSRForm').html('Generate');
                    $('#generateCSRForm').prop('disabled', false);

                });

        }

        function downloadPkey()
        {
            var f = $('<form></form>').attr({ method: 'post', target: '_blank' }).attr('action', 'clientarea.php?action=productdetails&id={$serviceid}');
            f.append($('<input type="hidden" name="mod-action" value="downloadKey">'));
            f.append($('<input type="hidden" name="token">').val(typeof csrfToken !== 'undefined' ? csrfToken : '{$csrfToken}'));
            f.append($('<input type="hidden" name="handle">').val($('#pkeyField').val()));
            f.appendTo('body').submit().remove();
        }


        function checkCSR(csrValue) {
            $.ajax({
                url: "clientarea.php?action=productdetails&id={$serviceid}&mod-page=home&mod-action=checkCSR&json=1",
                method: "POST",
                dataType: "json",
                data: {
                    csr: csrValue
                },
                beforeSend: function() {
                    $("#fullpage-overlay").show();
                    $('.csr_validation_error').hide();
                }
            })

                .done(res => {
                    $("#fullpage-overlay").hide();
                    if(res.data.json.data === false)
                    {
                        $('.csr_validation_error').show();
                        $('.csr_details_validation').hide();
                    }
                    else
                    {
                        $('.commonName').text(res.data.json.data.CN);
                        $('.companyName').text(res.data.json.data.O);
                        $('.stateName').text(res.data.json.data.ST);
                        $('.countryName').text(res.data.json.data.C);
                        $('.emailName').text(res.data.json.data.E);
                        $('.divisionName').text(res.data.json.data.OU);
                        $('.cityName').text(res.data.json.data.L);
                        $('.emailName').text(res.data.json.data.emailAddress);
                        $('.csr_details_validation').show();
                    }
                });
        }


        $('body').on('input', '#inputCsr', function (){
            let csrValue = $(this).val();
            checkCSR(csrValue);
        });


        $('body').on('click', '#downloadPkey', function (){
            downloadPkey();
        });

        $('body').on('click', '#generateCSRFunc', function (){
            generateCSR();
        });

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

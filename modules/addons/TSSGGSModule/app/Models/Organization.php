<?php

namespace TSSGGSModule\App\Models;

/**
 * An OV / EV organisation of a WHMCS client (M-08): the details the client entered once and picks again on the next
 * OV / EV order. remote_id is the organisation at TheSSLStore / DigiCert (POST /organizations), 0 while it is only
 * kept here (GoGetSSL takes the details with every order; TheSSLStore creates it with the first DigiCert order).
 *
 * @property int        $id
 * @property int        $client_id
 * @property string     $name
 * @property string     $assumed_name
 * @property string     $division
 * @property string     $duns
 * @property string     $address_line_1
 * @property string     $address_line_2
 * @property string     $city
 * @property string     $region
 * @property string     $postal_code
 * @property string     $country
 * @property string     $phone
 * @property array|null $contact
 * @property int        $remote_id
 * @property bool       $remote_sandbox
 * @property bool       $hidden
 * @property string     $status
 * @property array|null $validations
 * @property int        $checked_at
 * @property string     $source
 */
class Organization extends Model
{
    public    $timestamps = true;
    protected $table      = 'Organizations';
    protected $primaryKey = 'id';
    protected $guarded    = ['id'];

    protected $casts = [
        'contact'        => 'array',
        'validations'    => 'array',
        'remote_sandbox' => 'boolean',
        'hidden'         => 'boolean',
    ];
}

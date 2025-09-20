<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Site extends Model
{// app/Models/Site.php
protected $fillable = [
   'name','domain','consumer_key','consumer_secret','default_delivery_charge',
  'webhook_secret','company_name','logo_url','company_address','company_phone','invoice_footer'
];

}

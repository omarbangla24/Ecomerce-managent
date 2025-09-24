<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabelTemplate extends Model
{
    protected $fillable = [
        'user_id','name','size','width_mm','height_mm','config','is_default'
    ];
    protected $casts = ['config'=>'array','is_default'=>'boolean'];

   public static function defaults(): array
{
    return [
        'size' => '4x6',
        'width_mm' => null,
        'height_mm'=> null,
        'config' => [
            'layout' => 'single', // single | grid
            'grid' => [
                'cols' => 3,            // কত কলাম
                'tile_w_mm' => 65,      // প্রতিটি সেলের প্রস্থ (mm)
                'tile_h_mm' => 18,      // প্রতিটি সেলের উচ্চতা (mm)
                'gap_mm' => 2,          // সেলগুলোর মাঝে গ্যাপ
                'show_border' => true,  // বর্ডার দেখাবো কিনা
                'source' => 'items',    // items | orders (প্রতি আইটেম/প্রতি অর্ডার)
            ],
            'show' => [
                'logo'=>false,'site'=>true,'order_number'=>true,'consignment'=>true,'tracking'=>true,
                'customer'=>true,'phone'=>true,'address'=>true,'items'=>false,'cod_amount'=>true,'date'=>true,'brand_line'=>false,
            ],
            'brand_line' => '',
            'logo_url'   => '',
            'font_base_px' => 12,
            'alignment'    => 'left',
            'gap_mm'       => 3,
        ],
    ];
}


    public function effective(): array
    {
        $d = self::defaults();
        return [
            'size'      => $this->size ?: $d['size'],
            'width_mm'  => $this->width_mm ?: $d['width_mm'],
            'height_mm' => $this->height_mm?: $d['height_mm'],
            'config'    => array_replace_recursive($d['config'], $this->config ?? []),
        ];
    }
}

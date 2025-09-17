<?php

namespace App\Console\Commands;

use App\Models\Site;
use App\Models\SiteProduct;
use App\Services\WooCommerceService;
use Illuminate\Console\Command;

class SyncSiteProducts extends Command
{
    protected $signature = 'sites:sync-products {site_id?}';
    protected $description = 'Sync WooCommerce products into site_products cache';

    public function handle(): int
    {
        $sites = $this->argument('site_id')
            ? Site::whereKey($this->argument('site_id'))->get()
            : Site::all();

        foreach ($sites as $site) {
            $svc = new WooCommerceService($site);
            $page = 1;
            $imported = 0;

            do {
                $data = $svc->listProducts($page, 100);
                foreach ($data as $p) {
                    SiteProduct::updateOrCreate(
                        ['site_id' => $site->id, 'remote_id' => (string)$p['id']],
                        [
                            'name' => $p['name'] ?? 'N/A',
                            'sku'  => $p['sku'] ?? null,
                            'price'=> (float)($p['price'] ?? 0),
                            'raw'  => $p,
                        ]
                    );
                    $imported++;
                }
                $page++;
            } while (count($data) === 100);

            $this->info("Site {$site->id}: imported {$imported} products.");
        }
        return self::SUCCESS;
    }
}

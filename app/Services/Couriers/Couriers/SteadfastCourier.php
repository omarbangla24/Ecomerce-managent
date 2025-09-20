<?php

namespace App\Services\Couriers;

use App\Models\Courier;
use Illuminate\Support\Facades\Http;

class SteadfastCourier
{
    public function __construct(protected Courier $courier) {}

    protected function base(): string { return 'https://portal.packzy.com/api/v1'; }

    protected function headers(): array
    {
        $cfg = $this->courier->config ?? [];
        return [
            'Api-Key'      => $cfg['api_key'] ?? '',
            'Secret-Key'   => $cfg['secret_key'] ?? '',
            'Content-Type' => 'application/json',
            'Accept'       => 'application/json',
        ];
    }

    public function create(array $payload): array
    {
        // payload: one order (docs অনুযায়ী)
        $url = $this->base().'/create_order';
        $resp = Http::withHeaders($this->headers())->post($url, $payload);
        return $resp->throw()->json();
    }

    public function bulk(array $items): array
    {
        // items: up to 500
        $url = $this->base().'/create_order/bulk-order';
        $resp = Http::withHeaders($this->headers())->post($url, ['data' => $items]);
        return $resp->throw()->json();
    }
    public function statusByCid(string|int $cid): array
{
    $url = $this->base()."/status_by_cid/{$cid}";
    return \Illuminate\Support\Facades\Http::withHeaders($this->headers())
        ->get($url)->throw()->json();
}

}

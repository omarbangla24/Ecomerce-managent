<?php

namespace App\Services;

use App\Models\Site;
use Illuminate\Support\Facades\Http;

class WooCommerceService
{
    public function __construct(protected Site $site) {}

    protected function baseUrl(): string
    {
        $domain = rtrim($this->site->domain, '/');
        if (!str_starts_with($domain, 'http')) {
            $domain = 'https://' . $domain; // https ব্যবহার করুন
        }
        return $domain . '/wp-json/wc/v3';
    }

    protected function client()
    {
        return Http::retry(2, 250)->acceptJson();
    }

    protected function authQuery(): array
    {
        return [
            'consumer_key'    => $this->site->consumer_key,
            'consumer_secret' => $this->site->consumer_secret,
        ];
    }

    public function listProducts(int $page = 1, int $perPage = 100, ?string $search = null): array
    {
        $params = array_filter([
            'page'     => $page,
            'per_page' => $perPage,
            'status'   => 'publish',
            'search'   => $search,
        ], fn($v) => $v !== null && $v !== '');

        // ❗️auth সবসময় query param হিসেবে merge করুন
        $resp = $this->client()->get($this->baseUrl() . '/products', array_merge($this->authQuery(), $params));
        return $resp->throw()->json();
    }

    public function defaultDeliveryCharge(): float
    {
        return (float)($this->site->default_delivery_charge ?? 0);
    }
}

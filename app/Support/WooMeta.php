<?php

namespace App\Support;

final class WooMeta
{
    /**
     * Find a meta value by key from a WooCommerce order payload.
     * Searches on: order.meta_data, shipping_lines[*].meta_data, line_items[*].meta_data
     */
    public static function find(array|object $payload, string $key, mixed $default = null): mixed
    {
        $arr = self::toArray($payload);

        // 1) order-level meta_data
        if (!empty($arr['meta_data']) && is_array($arr['meta_data'])) {
            $v = self::searchMetaArray($arr['meta_data'], $key);
            if ($v !== null) return $v;
        }

        // 2) shipping_lines[*].meta_data
        foreach ((array)($arr['shipping_lines'] ?? []) as $sl) {
            $meta = $sl['meta_data'] ?? null;
            if (is_array($meta)) {
                $v = self::searchMetaArray($meta, $key);
                if ($v !== null) return $v;
            }
        }

        // 3) line_items[*].meta_data
        foreach ((array)($arr['line_items'] ?? []) as $li) {
            $meta = $li['meta_data'] ?? null;
            if (is_array($meta)) {
                $v = self::searchMetaArray($meta, $key);
                if ($v !== null) return $v;
            }
        }

        return $default;
    }

    /** meta_data array elements look like: ['id'=>..,'key'=>'x','value'=>...] */
    protected static function searchMetaArray(array $meta, string $key): mixed
    {
        foreach ($meta as $m) {
            if (isset($m['key']) && $m['key'] === $key) {
                return $m['value'] ?? null;
            }
        }
        return null;
    }

    protected static function toArray(array|object $data): array
    {
        if (is_array($data)) return $data;
        return json_decode(json_encode($data), true) ?: [];
    }
}

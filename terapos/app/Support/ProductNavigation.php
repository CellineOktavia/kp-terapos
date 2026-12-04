<?php

namespace App\Support;

class ProductNavigation
{
    public const ROUTES = ['products' => 'produk.index', 'stock' => 'stok.index', 'critical-stock' => 'stok.kritis', 'stock-history' => 'stok.riwayat'];

    public static function context(?string $source = null): array
    {
        $source ??= request()->input('source', 'products');
        if (!array_key_exists($source, self::ROUTES)) $source = 'products';
        $filters = $source === request()->input('source') ? request()->input('origin', []) : request()->query();
        if (!is_array($filters)) $filters = [];
        $filters = array_filter(array_intersect_key($filters, array_flip(['search', 'category_id', 'merk', 'status', 'page', 'jenis', 'mulai', 'sampai'])), fn ($v) => is_scalar($v));
        return ['source' => $source, 'origin' => $filters];
    }

    public static function back(): string
    {
        $context = self::context();
        return route(self::ROUTES[$context['source']], $context['origin']);
    }
}

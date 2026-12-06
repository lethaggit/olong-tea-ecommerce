<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckOracleCatalog extends Command
{
    protected $signature = 'oracle:check';

    protected $description = 'Check the Oracle connection and display sample tea products';

    public function handle(): int
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'oracle') {
            $this->error('Set DB_CONNECTION=oracle and clear the configuration cache.');

            return self::FAILURE;
        }

        $session = $connection->selectOne(
            "SELECT SYS_CONTEXT('USERENV', 'SESSION_USER') AS schema_user, "
            ."SYS_CONTEXT('USERENV', 'CON_NAME') AS pdb FROM dual"
        );

        $this->info("Oracle: {$session->schema_user} @ {$session->pdb}");

        $products = $connection->table('products as p')
            ->join('product_categories as c', 'c.id', '=', 'p.category_id')
            ->where('p.is_active', 1)
            ->orderBy('p.id')
            ->limit(10)
            ->get(['p.sku', 'p.name', 'c.name as category', 'p.price', 'p.stock_quantity']);

        if ($products->isEmpty()) {
            $this->warn('No active products were found in Oracle.');

            return self::FAILURE;
        }

        $this->table(
            ['SKU', 'Sản phẩm', 'Danh mục', 'Giá (VND)', 'Tồn kho'],
            $products->map(fn ($product) => [
                $product->sku,
                $product->name,
                $product->category,
                $product->price,
                $product->stock_quantity,
            ])->all()
        );

        return self::SUCCESS;
    }
}

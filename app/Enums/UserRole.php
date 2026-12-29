<?php

namespace App\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case StockManager = 'stock_manager';
    case Seller = 'seller';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Propriétaire',
            self::StockManager => 'Gestionnaire de stock',
            self::Seller => 'Vendeur',
        };
    }
}

<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'is_book' => 'boolean',
            'is_published' => 'boolean',
            'price' => 'integer',
            'compare_price' => 'integer',
            'stock' => 'integer',
            'file_size' => 'integer',
        ];
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function isDigital(): bool
    {
        return $this->type === ProductType::Digital;
    }

    public function isPhysical(): bool
    {
        return $this->type === ProductType::Physical;
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    /** Satın alınabilir mi: fiyatı var, dijitalse dosyası, fizikselse stoğu var. */
    public function isSellable(): bool
    {
        return $this->is_published && $this->price > 0
            && ($this->isDigital() ? filled($this->file_path) : (int) $this->stock > 0);
    }

    /** Liste/ayrıntı rozetinde gösterilecek durum: null = satışta. */
    public function availabilityLabel(): ?string
    {
        if ($this->isSellable()) {
            return null;
        }

        return $this->isPhysical() && $this->price > 0 ? __('Tükendi') : __('Yakında');
    }

    /** Kullanıcı bu dijital ürünü ödenmiş bir siparişle aldı mı? */
    public function ownedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return OrderItem::where('purchasable_type', 'product')->where('purchasable_id', $this->id)
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)->where('status', OrderStatus::Paid->value))
            ->exists();
    }

    public function isPdf(): bool
    {
        return str_ends_with(strtolower((string) $this->file_name), '.pdf');
    }
}

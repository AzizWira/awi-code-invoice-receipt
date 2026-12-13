<?php

namespace App\Models;

use App\Models\Concerns\HasOpaqueRouteKey;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Testimonial extends Model
{
    use HasOpaqueRouteKey;

    protected $fillable = [
        'route_key', 'service_label', 'title', 'description', 'use_project_title',
        'use_project_description', 'amount', 'use_invoice_amount', 'photo', 'thumbnail', 'photo_width',
        'photo_height', 'published_at', 'show_watermark',
    ];

    protected $hidden = ['photo', 'thumbnail'];

    protected function casts(): array
    {
        return [
            'use_project_title' => 'boolean',
            'use_project_description' => 'boolean',
            'use_invoice_amount' => 'boolean',
            'amount' => 'decimal:2',
            'show_watermark' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function scopeWithoutImages(Builder $query): Builder
    {
        return $query->select([
            'id', 'transaction_id', 'route_key', 'service_label', 'title', 'description',
            'use_project_title', 'use_project_description', 'amount', 'use_invoice_amount', 'photo_width', 'photo_height',
            'published_at', 'show_watermark', 'created_at', 'updated_at',
        ]);
    }

    public function formattedAmount(): ?string
    {
        return $this->amount === null ? null : Money::rupiah($this->amount, true);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->whereHas('transaction', fn (Builder $transaction) =>
            $transaction->where('transaction_status', '!=', 'cancelled')->where('work_status', 'selesai')
        );
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        return parent::resolveRouteBindingQuery($query, $value, $field)->withoutImages();
    }
}

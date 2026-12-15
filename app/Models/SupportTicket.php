<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['reference', 'user_id', 'name', 'email', 'locale', 'category', 'subject', 'order_reference', 'status', 'internal', 'access_token', 'last_message_at'])]
#[Hidden(['access_token'])]
class SupportTicket extends Model
{
    public const CATEGORIES = [
        'order' => 'Un pedido',
        'payment' => 'Pagos',
        'shipping' => 'Envíos y entregas',
        'product' => 'Un producto o servicio',
        'account' => 'Mi cuenta',
        'panel' => 'Ayuda con el panel',
        'other' => 'Otra cosa',
    ];

    public const STATUSES = [
        'open' => 'Esperando respuesta de la tienda',
        'answered' => 'Respondida',
        'closed' => 'Resuelta',
    ];

    protected function casts(): array
    {
        return ['internal' => 'boolean', 'last_message_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** @param  Builder<self>  $query */
    public function scopeWaitingOnStore(Builder $query): void
    {
        $query->where('status', 'open');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<SupportMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class)->orderBy('id');
    }

    public function categoryLabel(): string
    {
        return __(self::CATEGORIES[$this->category] ?? $this->category);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    public function statusColor(): string
    {
        return ['open' => 'warning', 'answered' => 'info', 'closed' => 'success'][$this->status] ?? 'secondary';
    }
}

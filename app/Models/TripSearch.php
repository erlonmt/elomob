<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Busca de trajeto. Buscas sem conta são apagadas uma semana depois pela
 * limpeza diária (`model:prune`); as de cada conta ficam no histórico.
 */
class TripSearch extends Model
{
    use Prunable;

    public const GUEST_RETENTION_DAYS = 7;

    protected $fillable = ['user_id', 'session_hash', 'origin_id', 'destination_id', 'filters', 'departure_at', 'insights'];

    protected $hidden = ['session_hash'];

    protected function casts(): array
    {
        return [
            'filters' => 'array',
            'insights' => 'array',
            'departure_at' => 'datetime',
        ];
    }

    /**
     * Paradas citadas nos avisos de alagamento, com nome e número de relatos.
     *
     * @return array{avoided: list<array{name: string, reports: int}>, on_route: list<array{name: string, reports: int}>, endpoints: list<array{name: string, reports: int}>}
     */
    public function floodWarnings(): array
    {
        $flood = $this->insights['flood'] ?? [];
        $reports = $flood['reports'] ?? [];
        $ids = array_unique(array_merge($flood['avoided'] ?? [], $flood['on_route'] ?? [], $flood['endpoints'] ?? []));
        $names = $ids === [] ? [] : Stop::whereIn('id', $ids)->pluck('name', 'id')->all();

        $describe = fn (array $list) => array_values(array_filter(array_map(
            fn ($id) => isset($names[$id]) ? ['name' => $names[$id], 'reports' => (int) ($reports[$id] ?? 0)] : null,
            $list,
        )));

        return [
            'avoided' => $describe($flood['avoided'] ?? []),
            'on_route' => $describe($flood['on_route'] ?? []),
            'endpoints' => $describe($flood['endpoints'] ?? []),
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Stop::class, 'origin_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Stop::class, 'destination_id');
    }

    public function itineraries(): HasMany
    {
        return $this->hasMany(Itinerary::class);
    }

    public function prunable(): Builder
    {
        return static::query()
            ->whereNull('user_id')
            ->where('created_at', '<', now()->subDays(self::GUEST_RETENTION_DAYS));
    }
}

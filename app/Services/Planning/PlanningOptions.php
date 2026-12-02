<?php

namespace App\Services\Planning;

use App\Enums\AccessibilityNeed;
use Carbon\CarbonImmutable;

/**
 * Opções de uma busca já resolvidas para o planejador.
 */
final class PlanningOptions
{
    /**
     * @param  CarbonImmutable  $departure  saída no fuso local da rede
     * @param  list<int>  $allowedModeIds  vazio permite todos; caminhada é sempre permitida
     * @param  list<AccessibilityNeed>  $needs
     * @param  list<int>  $avoidStopIds  paradas por onde o trajeto não deve passar (ex.: alagadas)
     */
    public function __construct(
        public readonly CarbonImmutable $departure,
        public readonly array $allowedModeIds = [],
        public readonly array $needs = [],
        public readonly array $avoidStopIds = [],
    ) {}

    public function avoids(int $stopId): bool
    {
        return in_array($stopId, $this->avoidStopIds, true);
    }

    /** Mesmas opções com outra saída ou outra lista de paradas evitadas. */
    public function with(?CarbonImmutable $departure = null, ?array $avoidStopIds = null): self
    {
        return new self($departure ?? $this->departure, $this->allowedModeIds, $this->needs, $avoidStopIds ?? $this->avoidStopIds);
    }

    public function departureMinuteOfDay(): int
    {
        return $this->departure->hour * 60 + $this->departure->minute;
    }

    public function allowsMode(int $modeId): bool
    {
        return $this->allowedModeIds === [] || in_array($modeId, $this->allowedModeIds, true);
    }
}

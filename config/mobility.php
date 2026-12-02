<?php

return [
    'complaints' => [
        'delay' => 'Atrasos e cancelamentos',
        'crowding' => 'Superlotação',
        'accessibility' => 'Acessibilidade',
        'safety' => 'Segurança',
        'cleanliness' => 'Limpeza e conservação',
        'information' => 'Informação sobre linhas e horários',
        'other' => 'Outros problemas',
    ],

    // Paradas com relatos de alagamento nos últimos N dias (contando hoje, no
    // horário do Recife) são evitadas pelo planejador.
    'flood_alert_days' => (int) env('ELOMOB_FLOOD_ALERT_DAYS', 2),
    'flood_alert_min_reports' => (int) env('ELOMOB_FLOOD_ALERT_MIN_REPORTS', 1),

    // Lotação prevista: período analisado e mínimo de registros por linha e hora.
    'crowding_window_days' => 30,
    'crowding_min_samples' => 3,
];

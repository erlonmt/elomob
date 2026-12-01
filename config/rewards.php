<?php

return [
    'modes' => [
        'walk' => ['label' => 'Caminhada', 'points' => 20],
        'bike' => ['label' => 'Bicicleta', 'points' => 20],
        'metro' => ['label' => 'Metrô', 'points' => 15],
        'bus' => ['label' => 'Ônibus', 'points' => 10],
    ],

    'offers' => [
        'coffee-10' => ['name' => 'Cafeteria', 'discount' => '10% de desconto em bebidas', 'points' => 20],
        'restaurant-10' => ['name' => 'Restaurante', 'discount' => '10% de desconto na refeição', 'points' => 40],
        'cinema-15' => ['name' => 'Cinema', 'discount' => '15% de desconto no ingresso', 'points' => 60],
        'store-10' => ['name' => 'Loja parceira', 'discount' => '10% de desconto na compra', 'points' => 30],
    ],
];

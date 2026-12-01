<?php

namespace App\View\Components;

use App\Models\Stop;
use App\Models\TripSearch;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class TripSearchFields extends Component
{
    public function __construct(public ?TripSearch $search = null) {}

    public function render(): View
    {
        return view('components.trip-search-fields', [
            'stops' => Stop::orderBy('name')->get(['id', 'name']),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Stop;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MobilityFeedbackController extends Controller
{
    public function index(): View
    {
        return view('mobility.feedback', [
            'categories' => config('mobility.complaints'),
            'stops' => Stop::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kind' => ['required', 'string', Rule::in(['complaint', 'flood', 'rating'])],
            'category' => ['exclude_unless:kind,complaint', 'required', 'string', Rule::in(array_keys(config('mobility.complaints')))],
            'stop_id' => ['exclude_unless:kind,flood', 'required', 'integer', 'exists:stops,id'],
            'rating' => ['exclude_unless:kind,rating', 'required', 'integer', 'between:1,5'],
        ]);

        $timestamp = now();
        DB::table('mobility_feedback')->upsert([[
            'user_id' => $request->user()->id,
            'reported_on' => $timestamp->copy()->timezone(config('elomob.timezone'))->toDateString(),
            'kind' => $data['kind'],
            'category' => $data['category'] ?? null,
            'stop_id' => $data['stop_id'] ?? null,
            'rating' => $data['rating'] ?? null,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]], ['user_id', 'reported_on', 'kind'], ['category', 'stop_id', 'rating', 'updated_at']);

        return redirect()->route('mobility.feedback')->with('status', 'Sua contribuição foi registrada.');
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Publisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublisherController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Publisher::query()->withCount('books');

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('name', 'like', "%{$search}%");
        }

        return response()->json([
            'data' => $query->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ]);

        $publisher = Publisher::create($validated);

        return response()->json(['data' => $publisher], 201);
    }

    public function show(Publisher $publisher): JsonResponse
    {
        return response()->json(['data' => $publisher->loadCount('books')]);
    }

    public function update(Request $request, Publisher $publisher): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_number' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ]);

        $publisher->update($validated);

        return response()->json(['data' => $publisher]);
    }

    public function destroy(Publisher $publisher): JsonResponse
    {
        $publisher->delete();

        return response()->json(null, 204);
    }
}

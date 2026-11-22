<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\Author;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthorController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Author::query()->withCount('books');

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
            'biography' => ['nullable', 'string', 'max:2000'],
        ]);

        $author = Author::create($validated);

        return response()->json(['data' => $author], 201);
    }

    public function show(Author $author): JsonResponse
    {
        return response()->json(['data' => $author->loadCount('books')]);
    }

    public function update(Request $request, Author $author): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:180'],
            'biography' => ['nullable', 'string', 'max:2000'],
        ]);

        $author->update($validated);

        return response()->json(['data' => $author]);
    }

    public function destroy(Author $author): JsonResponse
    {
        if ($author->books()->exists()) {
            throw new DomainException(
                message: 'Cannot delete an author that is linked to catalog books.',
                errorCode: 'AUTHOR_IN_USE',
                statusCode: 409,
            );
        }

        $author->delete();

        return response()->json(null, 204);
    }
}

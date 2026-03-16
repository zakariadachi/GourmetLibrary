<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use Illuminate\Http\Request;

class BookCopyController extends Controller
{
    public function index(Request $request, Book $book)
    {
        $query = $book->copies();

        if ($request->filled('condition')) {
            $query->where('condition', $request->condition);
        }

        if ($request->filter === 'damaged') {
            $query->whereIn('condition', ['poor', 'damaged']);
        }

        return response()->json($query->get());
    }

    public function show(Book $book, BookCopy $copy)
    {
        return response()->json($copy->load('book'));
    }

    public function store(Request $request, Book $book)
    {
        $data = $request->validate([
            'copy_number' => 'required|string|unique:book_copies',
            'condition' => 'sometimes|in:excellent,good,fair,poor,damaged',
            'damage_notes' => 'nullable|string',
            'missing_pages' => 'nullable|integer|min:0',
            'is_available' => 'sometimes|boolean'
        ]);

        $copy = $book->copies()->create($data);

        return response()->json($copy, 201);
    }

    public function update(Request $request, Book $book, BookCopy $copy)
    {
        $data = $request->validate([
            'copy_number' => 'sometimes|string|unique:book_copies,copy_number,' . $copy->id,
            'condition' => 'sometimes|in:excellent,good,fair,poor,damaged',
            'damage_notes' => 'nullable|string',
            'missing_pages' => 'nullable|integer|min:0',
            'is_available' => 'sometimes|boolean'
        ]);

        $copy->update($data);

        return response()->json($copy);
    }

    public function destroy(Book $book, BookCopy $copy)
    {
        $copy->delete();

        return response()->json(['message' => 'Exemplaire supprimé avec succès.']);
    }
}

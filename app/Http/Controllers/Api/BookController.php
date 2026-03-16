<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::with('category');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%$search%")
                  ->orWhere('author', 'like', "%$search%")
                  ->orWhereHas('category', fn($q) => $q->where('name', 'like', "%$search%"));
            });
        }

        if ($request->sort === 'popular') {
            $query->orderByDesc('borrows_count');
        } elseif ($request->sort === 'latest') {
            $query->latest();
        }

        return response()->json($query->get());
    }

    public function byCategory(Category $category, Request $request)
    {
        $query = $category->books()->with('category');

        if ($request->sort === 'popular') {
            $query->orderByDesc('borrows_count');
        } elseif ($request->sort === 'latest') {
            $query->latest();
        }

        return response()->json($query->get());
    }

    public function show(Category $category, Book $book)
    {
        $book->incrementViews();
        return response()->json($book->load('category', 'copies'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'required|exists:categories,id',
            'total_pages' => 'nullable|integer|min:1',
            'isbn' => 'nullable|string|unique:books'
        ]);

        $data['slug'] = Str::slug($data['title']);

        return response()->json(Book::create($data), 201);
    }

    public function update(Request $request, Category $category, Book $book)
    {
        $data = $request->validate([
            'title' => 'sometimes|string|max:255',
            'author' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'sometimes|exists:categories,id',
            'total_pages' => 'nullable|integer|min:1',
            'isbn' => 'nullable|string|unique:books,isbn,' . $book->id
        ]);

        if (isset($data['title'])) {
            $data['slug'] = Str::slug($data['title']);
        }

        $book->update($data);

        return response()->json($book);
    }

    public function destroy(Category $category, Book $book)
    {
        $book->delete();

        return response()->json(['message' => 'Livre supprimé avec succès.']);
    }
}

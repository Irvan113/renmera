<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        $categories = Category::withCount('products')->orderBy('sort_order')->get();

        return Inertia::render('Admin/Categories/Index', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        if (Category::whereRaw('LOWER(name) = ?', [mb_strtolower($validated['name'])])->exists()) {
            throw ValidationException::withMessages(['name' => "Kategori '{$validated['name']}' sudah ada."]);
        }

        // Nama tanpa huruf Latin menghasilkan slug kosong.
        $slug = Str::slug($validated['name']) ?: 'kategori';
        $original = $slug;
        $c = 1;
        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$original}-{$c}";
            $c++;
        }

        $maxSort = Category::max('sort_order') ?? 0;

        Category::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'icon' => $validated['icon'] ?? 'photo_camera',
            'description' => $validated['description'] ?? '',
            'is_active' => true,
            'sort_order' => $maxSort + 1,
        ]);

        return back()->with('success', "Kategori '{$validated['name']}' berhasil ditambahkan.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;

        // Relasi products memakai cascade delete: kategori berisi alat tidak boleh dihapus.
        $productCount = $category->products()->count();

        if ($productCount > 0) {
            return back()->with('error', "Kategori '{$name}' tidak dapat dihapus karena masih memiliki {$productCount} alat. Pindahkan atau hapus alatnya terlebih dahulu.");
        }

        $category->delete();

        return back()->with('success', "Kategori '{$name}' berhasil dihapus.");
    }
}

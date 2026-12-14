<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View { Gate::authorize('access-admin-dashboard'); return view('admin.categories', ['categories' => Category::with('parent')->orderBy('parent_id')->ordered()->paginate(30), 'parents' => Category::root()->ordered()->get()]); }
    public function store(Request $request): RedirectResponse { Gate::authorize('access-admin-dashboard'); $data = $this->validated($request); $category = Category::create($data); AuditLog::record('admin.category.created', $category, $request->user(), null, $category->only(['name', 'slug', 'parent_id', 'is_active'])); return back()->with('status', 'Category created.'); }
    public function update(Request $request, Category $category): RedirectResponse { Gate::authorize('access-admin-dashboard'); $old = $category->only(['name', 'slug', 'parent_id', 'is_active']); $category->update($this->validated($request, $category)); AuditLog::record('admin.category.updated', $category, $request->user(), $old, $category->only(['name', 'slug', 'parent_id', 'is_active'])); return back()->with('status', 'Category updated.'); }
    public function destroy(Request $request, Category $category): RedirectResponse { Gate::authorize('access-admin-dashboard'); if ($category->primaryBusinesses()->exists() || $category->businesses()->exists() || $category->children()->exists()) return back()->withErrors(['category' => 'This category has business or child relationships and cannot be deleted.']); $category->delete(); AuditLog::record('admin.category.deleted', $category, $request->user()); return back()->with('status', 'Category removed.'); }
    private function validated(Request $request, ?Category $category = null): array { $data = $request->validate(['parent_id' => ['nullable', 'exists:categories,id'], 'name' => ['required', 'string', 'max:120'], 'slug' => ['required', 'alpha_dash', 'max:140', 'unique:categories,slug,'.($category?->id ?? 'NULL')], 'description' => ['nullable', 'string', 'max:5000'], 'sort_order' => ['nullable', 'integer', 'min:0', 'max:65535'], 'is_active' => ['nullable', 'boolean']]); if ($category && $data['parent_id'] ?? null) abort_if((int) $data['parent_id'] === (int) $category->id, 422, 'A category cannot be its own parent.'); $data['is_active'] = (bool) ($data['is_active'] ?? false); return $data; }
}

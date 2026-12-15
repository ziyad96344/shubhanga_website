<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /** Longest name each kind can have: the size of its column on books. */
    private const MAX = ['board' => 80, 'section' => 40, 'class' => 10, 'subject' => 80, 'type' => 30];

    public function index(Request $request)
    {
        $kind = $this->kind($request->query('kind'));
        Category::addMissingSubjects();

        return view('admin.categories.index', [
            'kind' => $kind,
            'categories' => Category::where('kind', $kind)->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(Request $request)
    {
        $kind = $this->kind($request->query('kind'));

        return view('admin.categories.form', ['category' => new Category([
            'kind' => $kind, 'is_active' => true, 'sort_order' => (int) Category::where('kind', $kind)->max('sort_order') + 1,
        ])]);
    }

    public function store(Request $request)
    {
        $kind = $this->kind($request->input('kind'));
        $name = $request->validate([
            'name' => ['required', 'string', 'max:'.self::MAX[$kind], 'not_regex:~["\\\\/<>]~', Rule::unique('categories', 'name')->where('kind', $kind)],
        ], ['name.unique' => 'This one already exists.', 'name.not_regex' => 'Leave out quotes, slashes and angle brackets.'])['name'];

        $category = Category::create($this->validated($request) + ['kind' => $kind, 'name' => $name]);

        return redirect()->route('admin.categories.index', ['kind' => $kind])->with('success', '“'.$category->displayLabel().'” added.');
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->validated($request));

        return redirect()->route('admin.categories.index', ['kind' => $category->kind])->with('success', '“'.$category->displayLabel().'” saved.');
    }

    public function toggle(Category $category)
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', '“'.$category->displayLabel().'” is now '.($category->is_active ? 'shown in' : 'hidden from').' the menus and filters.');
    }

    /** Only an empty category can go: books would otherwise point at something that is not there. */
    public function destroy(Category $category)
    {
        if ($count = $category->books()->count()) {
            return back()->with('error', '“'.$category->displayLabel().'” has '.$count.' '.str('book')->plural($count).' (hidden books count too). Move them first, or hide the category.');
        }
        $category->delete();

        return back()->with('success', '“'.$category->displayLabel().'” deleted.');
    }

    private function kind(?string $kind): string
    {
        return isset(Category::KINDS[$kind]) ? $kind : 'board';
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'label' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:160'],
            'intro' => ['nullable', 'string', 'max:1000'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ]);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}

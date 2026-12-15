<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Support\Files;
use App\Support\Images;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** One set of screens for every kind of website text in Content::KINDS. */
class ContentController extends Controller
{
    private function kind(string $kind): array
    {
        $info = Content::KINDS[$kind] ?? abort(404);
        abort_unless(auth()->user()->canManage($info[3]), 403, 'Your account does not have access to this part of the admin panel.');

        return ['kind' => $kind, 'plural' => $info[0], 'singular' => $info[1], 'titleLabel' => $info[2], 'help' => $info[4], 'fields' => $info[5]];
    }

    public function index(string $kind)
    {
        $info = $this->kind($kind);

        return view('admin.content.index', $info + [
            'rows' => Content::where('kind', $kind)->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(string $kind)
    {
        return view('admin.content.form', $this->kind($kind) + ['row' => new Content(['kind' => $kind, 'is_active' => true, 'data' => [], 'sort_order' => (int) Content::where('kind', $kind)->max('sort_order') + 1])]);
    }

    public function store(Request $request, string $kind)
    {
        $info = $this->kind($kind);
        $row = Content::create(['kind' => $kind] + $this->validated($request, $info));

        return redirect()->route('admin.content.index', $kind)->with('success', ucfirst($info['singular']).' “'.$row->title.'” added.');
    }

    public function edit(string $kind, int $id)
    {
        return view('admin.content.form', $this->kind($kind) + ['row' => Content::where('kind', $kind)->findOrFail($id)]);
    }

    public function update(Request $request, string $kind, int $id)
    {
        $info = $this->kind($kind);
        $row = Content::where('kind', $kind)->findOrFail($id);
        $row->update($this->validated($request, $info, $row));

        return redirect()->route('admin.content.index', $kind)->with('success', ucfirst($info['singular']).' “'.$row->title.'” saved.');
    }

    public function toggle(string $kind, int $id)
    {
        $this->kind($kind);
        $row = Content::where('kind', $kind)->findOrFail($id);
        $row->update(['is_active' => ! $row->is_active]);

        return back()->with('success', '“'.$row->title.'” is now '.($row->is_active ? 'on' : 'off').'.');
    }

    public function destroy(string $kind, int $id)
    {
        $info = $this->kind($kind);
        $row = Content::where('kind', $kind)->findOrFail($id);
        foreach ($info['fields'] as $key => [, $type]) {
            if (in_array($type, ['image', 'pdf'], true)) {
                Files::remove($row->data[$key] ?? null);
            }
        }
        $row->delete();

        return back()->with('success', ucfirst($info['singular']).' “'.$row->title.'” deleted.');
    }

    private function validated(Request $request, array $info, ?Content $row = null): array
    {
        $fields = $info['fields'];
        $rules = ['title' => ['required', 'string', 'max:200'], 'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000']];
        if (isset($fields['slug'])) {
            $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $row?->slug ?: $request->input('title')))]);
            $rules['slug'] = ['required', 'max:150', Rule::unique('contents', 'slug')->where('kind', $info['kind'])->ignore($row?->id)];
        }
        foreach ($fields as $key => $field) {
            $rules += match ($field[1]) {
                'slug' => [],
                'image' => [$key => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192']],
                'pdf' => [$key => ['nullable', 'file', 'mimes:pdf', 'max:20480']],
                'toggle' => [$key => ['nullable', 'boolean']],
                'states' => [$key => ['nullable', 'array'], $key.'.*' => [Rule::in(Content::states())]],
                'select' => [$key => ['required', Rule::in(array_keys($field[4]))]],
                default => [$key => $this->split($field[2])],
            };
        }
        $input = $request->validate($rules, [
            'slug.unique' => 'Another entry already uses this web address.',
            'url.regex' => 'Start with / for a page on this site, or https:// for another site.',
            'pincodes.regex' => 'Only numbers and commas.',
        ]);

        $data = [];
        foreach ($fields as $key => [, $type]) {
            $old = $row?->data[$key] ?? null;
            $data[$key] = match ($type) {
                'toggle' => $request->boolean($key),
                'states' => array_values($input[$key] ?? []),
                'number' => isset($input[$key]) ? (int) $input[$key] : null,
                'image', 'pdf' => $this->upload($request, $key, $type, $old, $input['title']),
                default => $input[$key] ?? null,
            };
        }
        unset($data['slug']);

        return [
            'title' => $input['title'],
            'slug' => $input['slug'] ?? null,
            'data' => $data,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) ($input['sort_order'] ?? 0),
        ];
    }

    /** "a|b|regex:/x|y/" has a regex last, which may hold a | of its own. */
    private function split(string $rules): array
    {
        [$plain, $regex] = array_pad(explode('|regex:', $rules, 2), 2, null);

        return [...explode('|', $plain), ...($regex ? ['regex:'.$regex] : [])];
    }

    private function upload(Request $request, string $key, string $type, ?string $old, string $title): ?string
    {
        if ($request->hasFile($key)) {
            $new = $type === 'pdf' ? Files::savePdf($request->file($key), $title) : Images::save($request->file($key), '/images/content/'.Str::lower(Str::random(12)).'.webp', 1600);
            if ($new) {
                Files::remove($old);

                return $new;
            }
        }
        if ($request->boolean('remove_'.$key)) {
            Files::remove($old);

            return null;
        }

        return $old;
    }
}

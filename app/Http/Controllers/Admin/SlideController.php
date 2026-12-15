<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Slide;
use App\Support\Images;
use App\Support\Text;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SlideController extends Controller
{
    private const FOLDER = '/images/slides/';

    public function index()
    {
        return view('admin.slides.index', ['slides' => Slide::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function create()
    {
        return view('admin.slides.form', ['slide' => new Slide(['is_active' => true, 'sort_order' => (int) Slide::max('sort_order') + 1])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $slide = Slide::create($data + ['image' => $this->saveImage($request)]);

        return redirect()->route('admin.slides.index')->with('success', 'Slide “'.Text::plain($slide->title).'” added.');
    }

    public function edit(Slide $slide)
    {
        return view('admin.slides.form', compact('slide'));
    }

    public function update(Request $request, Slide $slide)
    {
        $data = $this->validated($request);
        $old = $slide->image;
        if ($request->hasFile('photo')) {
            $data['image'] = $this->saveImage($request);
        }
        $slide->update($data);
        if ($old !== $slide->image) {
            $this->deleteImage($old);
        }

        return redirect()->route('admin.slides.index')->with('success', 'Slide “'.Text::plain($slide->title).'” saved.');
    }

    public function toggle(Slide $slide)
    {
        $slide->update(['is_active' => ! $slide->is_active]);

        return back()->with('success', 'Slide “'.Text::plain($slide->title).'” is now '.($slide->is_active ? 'on' : 'off').'.');
    }

    public function destroy(Slide $slide)
    {
        $slide->delete();
        $this->deleteImage($slide->image);

        return back()->with('success', 'Slide deleted.');
    }

    private function validated(Request $request, bool $new = false): array
    {
        $link = ['nullable', 'string', 'max:255', 'regex:~^(https?://|/(?!/))\S*$~i'];
        $data = $request->validate([
            'eyebrow' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:160'],
            'text' => ['nullable', 'string', 'max:320'],
            'button_label' => ['nullable', 'required_with:button_url', 'string', 'max:40'],
            'button_url' => ['required_with:button_label', ...$link],
            'button2_label' => ['nullable', 'required_with:button2_url', 'string', 'max:40'],
            'button2_url' => ['required_with:button2_label', ...$link],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'photo' => [$new ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ], [
            'regex' => 'Start the link with / for a page on this site, or with https://.',
            'required_with' => 'A button needs both its text and its link.',
            'photo.required' => 'Choose a photo for the slide.',
        ]);
        unset($data['photo']);
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function saveImage(Request $request): string
    {
        return Images::save($request->file('photo'), self::FOLDER.Str::lower(Str::random(16)).'.webp', 1920, 80)
            ?? throw ValidationException::withMessages(['photo' => 'This photo could not be read. Try saving it as a JPG first.']);
    }

    /** Only files uploaded here are removed, never the photos that came with the site. */
    private function deleteImage(string $path): void
    {
        if (str_starts_with($path, self::FOLDER)) {
            @unlink(public_path(self::FOLDER.basename($path)));
        }
    }
}

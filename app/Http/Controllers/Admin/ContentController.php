<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CaseStudy;
use App\Models\Category;
use App\Models\Faq;
use App\Models\JobOpening;
use App\Models\Page;
use App\Models\Post;
use App\Models\Tag;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContentController extends Controller
{
    /* ---------------- Blog posts ---------------- */

    public function posts(Request $request)
    {
        return view('admin.content.posts.index', [
            'posts' => Post::with('author', 'category')
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->when($request->query('q'), fn ($q, $t) => $q->where('title', 'like', "%{$t}%"))
                ->latest()->paginate(20)->withQueryString(),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function createPost()
    {
        return view('admin.content.posts.create', [
            'categories' => Category::orderBy('name')->get(),
            'tags'       => Tag::orderBy('name')->get(),
        ]);
    }

    public function storePost(Request $request)
    {
        $data = $this->postRules($request);
        $data['author_id'] = $request->user()->id;

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('editorial', 'public');
        }

        $post = Post::create($data);
        $this->syncTags($post, $request->input('tags', []));

        return $this->done('admin.content.posts.index', __('admin.post_created'));
    }

    public function editPost(Post $post)
    {
        return view('admin.content.posts.edit', [
            'post'       => $post->load('tags'),
            'categories' => Category::orderBy('name')->get(),
            'tags'       => Tag::orderBy('name')->get(),
        ]);
    }

    public function updatePost(Request $request, Post $post)
    {
        $data = $this->postRules($request, $post);

        if ($request->hasFile('cover')) {
            if ($post->cover_path) {
                Storage::disk('public')->delete($post->cover_path);
            }
            $data['cover_path'] = $request->file('cover')->store('editorial', 'public');
        }

        $post->update($data);
        $this->syncTags($post, $request->input('tags', []));

        return $this->done('admin.content.posts.index', __('admin.post_updated'));
    }

    public function destroyPost(Post $post)
    {
        $post->delete();

        return back()->with('success', __('admin.post_deleted'));
    }

    /* ---------------- Everything else the marketing site renders ---------------- */

    public function testimonials()
    {
        return view('admin.content.testimonials', ['testimonials' => Testimonial::orderBy('sort_order')->get()]);
    }

    public function storeTestimonial(Request $request)
    {
        $data = $request->validate([
            'author_name'  => ['required', 'string', 'max:120'],
            'author_title' => ['required', 'string', 'max:120'],
            'company'      => ['required', 'string', 'max:120'],
            'quote'        => ['required', 'string', 'max:600'],
            'rating'       => ['required', 'integer', 'between:1,5'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'is_featured'  => ['nullable', 'boolean'],
            'is_published' => ['nullable', 'boolean'],
            'avatar'       => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('avatar')) {
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }
        unset($data['avatar']);

        Testimonial::create($data);

        return back()->with('success', __('admin.testimonial_saved'));
    }

    public function destroyTestimonial(Testimonial $testimonial)
    {
        $testimonial->delete();

        return back()->with('success', __('admin.testimonial_deleted'));
    }

    public function faqs()
    {
        return view('admin.content.faqs', ['faqs' => Faq::orderBy('group')->orderBy('sort_order')->get()->groupBy('group')]);
    }

    public function storeFaq(Request $request)
    {
        Faq::create($request->validate([
            'question'     => ['required', 'string', 'max:255'],
            'answer'       => ['required', 'string', 'max:2000'],
            'group'        => ['required', 'string', 'max:48'],
            'sort_order'   => ['nullable', 'integer'],
            'is_published' => ['nullable', 'boolean'],
        ]));

        return back()->with('success', __('admin.faq_saved'));
    }

    public function updateFaq(Request $request, Faq $faq)
    {
        $faq->update($request->validate([
            'question'     => ['required', 'string', 'max:255'],
            'answer'       => ['required', 'string', 'max:2000'],
            'group'        => ['required', 'string', 'max:48'],
            'sort_order'   => ['nullable', 'integer'],
            'is_published' => ['nullable', 'boolean'],
        ]));

        return back()->with('success', __('admin.faq_saved'));
    }

    public function destroyFaq(Faq $faq)
    {
        $faq->delete();

        return back()->with('success', __('admin.faq_deleted'));
    }

    public function caseStudies()
    {
        return view('admin.content.case-studies', ['studies' => CaseStudy::orderBy('sort_order')->get()]);
    }

    public function storeCaseStudy(Request $request)
    {
        $data = $request->validate([
            'company'   => ['required', 'string', 'max:120'],
            'slug'      => ['nullable', 'string', 'max:140', 'unique:case_studies,slug'],
            'industry'  => ['required', 'string', 'max:64'],
            'region'    => ['nullable', 'string', 'max:64'],
            'headline'  => ['required', 'string', 'max:255'],
            'challenge' => ['required', 'string'],
            'solution'  => ['required', 'string'],
            'outcome'   => ['required', 'string'],
            'metrics'   => ['nullable', 'array'],
            'cover'     => ['nullable', 'image', 'max:4096'],
        ]);

        $data['slug'] ??= Str::slug($data['company']);

        if ($request->hasFile('cover')) {
            $data['cover_path'] = $request->file('cover')->store('case-studies', 'public');
        }
        unset($data['cover']);

        CaseStudy::create($data);

        return back()->with('success', __('admin.case_study_saved'));
    }

    public function destroyCaseStudy(CaseStudy $caseStudy)
    {
        $caseStudy->delete();

        return back()->with('success', __('admin.case_study_deleted'));
    }

    public function pages()
    {
        return view('admin.content.pages', ['pages' => Page::orderBy('title')->get()]);
    }

    public function storePage(Request $request)
    {
        $data = $request->validate([
            'title'            => ['required', 'string', 'max:180'],
            'slug'             => ['nullable', 'string', 'max:180', 'unique:pages,slug'],
            'body'             => ['required', 'string'],
            'meta_title'       => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'is_published'     => ['nullable', 'boolean'],
            'show_in_footer'   => ['nullable', 'boolean'],
        ]);

        $data['slug'] ??= Str::slug($data['title']);
        Page::create($data);

        return back()->with('success', __('admin.page_saved'));
    }

    public function updatePage(Request $request, Page $page)
    {
        $page->update($request->validate([
            'title'            => ['required', 'string', 'max:180'],
            'slug'             => ['required', 'string', 'max:180', Rule::unique('pages', 'slug')->ignore($page->id)],
            'body'             => ['required', 'string'],
            'meta_title'       => ['nullable', 'string', 'max:180'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'is_published'     => ['nullable', 'boolean'],
            'show_in_footer'   => ['nullable', 'boolean'],
        ]));

        return back()->with('success', __('admin.page_saved'));
    }

    public function team()
    {
        return view('admin.content.team', ['members' => TeamMember::orderBy('sort_order')->get()]);
    }

    public function storeTeamMember(Request $request)
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:120'],
            'role'         => ['required', 'string', 'max:120'],
            'bio'          => ['nullable', 'string', 'max:600'],
            'location'     => ['nullable', 'string', 'max:120'],
            'linkedin_url' => ['nullable', 'url'],
            'sort_order'   => ['nullable', 'integer'],
            'photo'        => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('team', 'public');
        }
        unset($data['photo']);

        TeamMember::create($data);

        return back()->with('success', __('admin.team_member_saved'));
    }

    public function destroyTeamMember(TeamMember $member)
    {
        $member->delete();

        return back()->with('success', __('admin.team_member_deleted'));
    }

    public function jobs()
    {
        return view('admin.content.jobs', ['openings' => JobOpening::latest()->get()]);
    }

    public function storeJob(Request $request)
    {
        $data = $request->validate([
            'title'           => ['required', 'string', 'max:180'],
            'department'      => ['required', 'string', 'max:64'],
            'location'        => ['required', 'string', 'max:120'],
            'employment_type' => ['required', 'string', 'max:32'],
            'summary'         => ['required', 'string', 'max:600'],
            'description'     => ['required', 'string'],
            'salary_range'    => ['nullable', 'string', 'max:120'],
        ]);

        JobOpening::create($data + ['slug' => Str::slug($data['title']).'-'.Str::lower(Str::random(4))]);

        return back()->with('success', __('admin.job_saved'));
    }

    public function destroyJob(JobOpening $job)
    {
        $job->delete();

        return back()->with('success', __('admin.job_deleted'));
    }

    public function categories()
    {
        return view('admin.content.categories', [
            'categories' => Category::withCount('posts')->orderBy('sort_order')->get(),
            'tags'       => Tag::withCount('posts')->orderBy('name')->get(),
        ]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'color'       => ['nullable', 'string', 'max:9'],
            'sort_order'  => ['nullable', 'integer'],
        ]);

        Category::create($data + ['slug' => Str::slug($data['name'])]);

        return back()->with('success', __('admin.category_saved'));
    }

    public function destroyCategory(Category $category)
    {
        $category->delete();

        return back()->with('success', __('admin.category_deleted'));
    }

    /* ---------------- Helpers ---------------- */

    protected function postRules(Request $request, ?Post $post = null): array
    {
        return $request->validate([
            'title'            => ['required', 'string', 'max:200'],
            'slug'             => ['nullable', 'string', 'max:220', Rule::unique('posts', 'slug')->ignore($post?->id)],
            'category_id'      => ['nullable', 'exists:categories,id'],
            'excerpt'          => ['nullable', 'string', 'max:500'],
            'body'             => ['required', 'string'],
            'status'           => ['required', 'in:draft,scheduled,published,archived'],
            'published_at'     => ['nullable', 'date'],
            'is_featured'      => ['nullable', 'boolean'],
            'meta_title'       => ['nullable', 'string', 'max:200'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'cover'            => ['nullable', 'image', 'max:4096'],
        ], [], []) + ['published_at' => $request->input('published_at') ?: ($request->input('status') === 'published' ? now() : null)];
    }

    protected function syncTags(Post $post, array $tags): void
    {
        $ids = collect($tags)->map(function ($tag) {
            return is_numeric($tag)
                ? (int) $tag
                : Tag::firstOrCreate(['slug' => Str::slug($tag)], ['name' => $tag])->id;
        })->all();

        $post->tags()->sync($ids);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\Account\ContactRequest;
use App\Models\CaseStudy;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Country;
use App\Models\DemoRequest;
use App\Models\Faq;
use App\Models\Integration;
use App\Models\JobOpening;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Plan;
use App\Models\Post;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Notifications\ContactReceived;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class MarketingController extends Controller
{
    public function home()
    {
        return view('marketing.home', [
            'plans'        => Plan::public()->with('features')->get(),
            'testimonials' => Testimonial::published()->where('is_featured', true)->limit(3)->get(),
            'integrations' => Integration::where('is_featured', true)->orderBy('sort_order')->limit(12)->get(),
            'caseStudies'  => CaseStudy::published()->limit(3)->get(),
            'faqs'         => Faq::published()->where('group', 'general')->limit(6)->get(),
            'posts'        => Post::published()->with('author', 'category')->latest('published_at')->limit(3)->get(),
        ]);
    }

    public function features()
    {
        return view('marketing.features', [
            'integrations' => Integration::where('is_active', true)->orderBy('category')->get()->groupBy('category'),
            'faqs'         => Faq::published()->where('group', 'product')->get(),
        ]);
    }

    public function solutions()
    {
        return view('marketing.solutions', [
            'caseStudies' => CaseStudy::published()->get()->groupBy('industry'),
            'testimonials'=> Testimonial::published()->limit(6)->get(),
        ]);
    }

    public function caseStudy(CaseStudy $caseStudy)
    {
        return view('marketing.case-study', [
            'study'   => $caseStudy,
            'related' => CaseStudy::published()->where('industry', $caseStudy->industry)->whereKeyNot($caseStudy->id)->limit(3)->get(),
        ]);
    }

    public function pricing(Request $request)
    {
        return view('marketing.pricing', [
            'plans'    => Plan::public()->with('features')->get(),
            'interval' => $request->query('interval', 'monthly'),
            'faqs'     => Faq::published()->where('group', 'billing')->get(),
            'testimonials' => Testimonial::published()->limit(2)->get(),
        ]);
    }

    public function about()
    {
        return view('marketing.about', [
            'team'     => TeamMember::published()->get(),
            'openings' => JobOpening::where('is_open', true)->limit(6)->get(),
            'stats'    => [
                ['label' => 'Companies on the platform', 'value' => '4,180'],
                ['label' => 'Data points processed daily', 'value' => '2.4B'],
                ['label' => 'Countries served', 'value' => '61'],
                ['label' => 'Median time to first insight', 'value' => '11 min'],
            ],
        ]);
    }

    public function blog(Request $request)
    {
        $posts = Post::published()
            ->with('author', 'category')
            ->when($request->query('category'), fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('excerpt', 'like', "%{$term}%")))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString();

        return view('marketing.blog.index', [
            'posts'      => $posts,
            'categories' => Category::withCount(['posts' => fn ($q) => $q->published()])->get(),
            'featured'   => Post::published()->where('is_featured', true)->latest('published_at')->first(),
        ]);
    }

    public function post(Post $post)
    {
        abort_unless($post->status === 'published' || auth()->user()?->can('posts.update'), 404);

        $post->increment('view_count');

        return view('marketing.blog.show', [
            'post'    => $post->load('author', 'category', 'tags', 'comments.replies'),
            'related' => Post::published()->where('category_id', $post->category_id)->whereKeyNot($post->id)->limit(3)->get(),
        ]);
    }

    public function contact()
    {
        return view('marketing.contact', [
            'countries' => Country::orderBy('name')->get(),
            'offices'   => [
                ['city' => 'San Francisco', 'address' => '55 Harrison Street, Suite 400', 'region' => 'Americas', 'tz' => 'America/Los_Angeles'],
                ['city' => 'London',        'address' => '18 Finsbury Circus, EC2M 7EB',  'region' => 'EMEA',     'tz' => 'Europe/London'],
                ['city' => 'Singapore',     'address' => '9 Battery Road, #14-01',        'region' => 'APAC',     'tz' => 'Asia/Singapore'],
                ['city' => 'Dubai',         'address' => 'Emaar Square, Building 3',      'region' => 'MEA',      'tz' => 'Asia/Dubai'],
            ],
        ]);
    }

    public function storeContact(ContactRequest $request)
    {
        $key = 'contact:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['message' => __('validation.custom.too_many_messages')])->withInput();
        }

        RateLimiter::hit($key, 3600);

        $message = ContactMessage::create($request->safe()->except('website') + [
            'ip_address' => $request->ip(),
            'source'     => 'contact_form',
        ]);

        Notification::route('mail', config('nexora.brand.sales'))->notify(new ContactReceived($message));

        return back()->with('success', __('marketing.contact_sent'));
    }

    public function storeDemoRequest(Request $request)
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:120'],
            'work_email'   => ['required', 'email', 'max:180'],
            'company'      => ['required', 'string', 'max:120'],
            'company_size' => ['nullable', 'string', 'max:32'],
            'role'         => ['nullable', 'string', 'max:120'],
            'country_code' => ['nullable', 'string', 'size:2'],
            'preferred_slot' => ['nullable', 'string', 'max:120'],
            'notes'        => ['nullable', 'string', 'max:2000'],
        ]);

        DemoRequest::create($data);

        return back()->with('success', __('marketing.demo_requested'));
    }

    public function subscribe(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:180'],
            'name'  => ['nullable', 'string', 'max:120'],
        ]);

        NewsletterSubscriber::updateOrCreate(
            ['email' => strtolower($data['email'])],
            [
                'name'          => $data['name'] ?? null,
                'locale'        => app()->getLocale(),
                'confirm_token' => Str::random(48),
                'confirmed_at'  => now(),
                'unsubscribed_at' => null,
                'source'        => $request->input('source', 'footer'),
            ]
        );

        return back()->with('success', __('marketing.subscribed'));
    }

    public function unsubscribe(string $token)
    {
        $subscriber = NewsletterSubscriber::where('confirm_token', $token)->firstOrFail();
        $subscriber->forceFill(['unsubscribed_at' => now()])->save();

        return view('marketing.unsubscribed', ['email' => $subscriber->email]);
    }

    public function page(Page $page)
    {
        abort_unless($page->is_published, 404);

        return view('marketing.page', ['page' => $page]);
    }

    public function careers()
    {
        return view('marketing.careers', [
            'openings' => JobOpening::where('is_open', true)->get()->groupBy('department'),
        ]);
    }

    public function integrations()
    {
        return view('marketing.integrations', [
            'integrations' => Integration::where('is_active', true)->orderBy('name')->get()->groupBy('category'),
        ]);
    }

    /** Language and currency switcher used in the footer. */
    public function switchLocale(Request $request, string $locale)
    {
        abort_unless(array_key_exists($locale, config('nexora.locales')), 404);

        $request->session()->put('locale', $locale);
        $request->user()?->forceFill(['locale' => $locale])->save();

        return back();
    }

    public function switchCurrency(Request $request, string $currency)
    {
        abort_unless(array_key_exists(strtoupper($currency), config('nexora.currencies')), 404);

        $request->session()->put('currency', strtoupper($currency));
        $request->user()?->forceFill(['currency' => strtoupper($currency)])->save();

        return back();
    }

    public function sitemap()
    {
        return response()
            ->view('marketing.sitemap', [
                'posts'   => Post::published()->latest('published_at')->get(),
                'studies' => CaseStudy::published()->get(),
                'pages'   => Page::where('is_published', true)->get(),
            ])
            ->header('Content-Type', 'application/xml');
    }
}

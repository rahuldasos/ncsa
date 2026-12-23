<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Course;
use App\Models\ContentEntry;
use App\Models\Document;
use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PublicController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if ($request->isMethod('get')) {
                $redirects = setting('public_slug_redirects', []);
                $path = trim($request->path(), '/');
                $target = is_array($redirects) ? ($redirects[$path] ?? $redirects['/'.$path] ?? null) : null;
                if (is_string($target) && $target !== '' && !preg_match('~^(?:[a-z]+:)?//~i', $target)) {
                    $target = \App\Support\PageUrls::normalizePath($target);
                    if (trim($target, '/') !== $path) return redirect(url(ltrim($target, '/')), 301);
                }
            }
            return $next($request);
        });
    }

    public function home()
    {
        $categories = Category::where('is_published', true)->orderBy('sort_order')->orderBy('id')->limit(20)->get();
        $courses = Course::where('is_published', true)->orderByDesc('featured')->orderBy('id')->limit(40)->get();
        $sections = ContentEntry::where('type', 'homepage')->whereIn('slug', ['hero', 'introduction', 'popular'])
            ->get()->keyBy('slug');
        $recognition = ContentEntry::where('type', 'page')->where('slug', 'recognition')->where('status', 'published')->first();
        $heroSlides = ContentEntry::where('type', ContentEntry::HERO_SLIDE)
            ->where('status', 'published')->whereNotNull('image')
            ->orderBy('sort_order')->orderBy('id')->get()
            ->map(function (ContentEntry $slide) {
                $link = $slide->data['link'] ?? '/courses';
                return [
                    'image' => $slide->image,
                    'alt' => $slide->title,
                    'href' => str_starts_with($link, '/') ? url('/').$link : $link,
                ];
            });
        $gallerySlides = ContentEntry::where('type', 'gallery')->where('status', 'published')
            ->orderBy('sort_order')->orderByDesc('id')->get()
            ->flatMap(function (ContentEntry $album) {
                $photos = collect($album->data['images'] ?? [])->map(function ($photo) {
                    return is_array($photo) ? $photo : ['path' => $photo];
                })->filter(fn ($photo) => !empty($photo['path']));

                if ($photos->isEmpty() && $album->image) {
                    $photos->push(['path' => $album->image]);
                }

                return $photos->map(fn ($photo) => [
                    'image' => $photo['path'],
                    'alt' => ($photo['caption'] ?? '') ?: $album->title,
                    'href' => url('gallery/'.$album->slug),
                ]);
            })->take(12);
        $notices = ContentEntry::where('type', 'notice')->where('status', 'published')
            ->orderBy('sort_order')->orderByDesc('id')->limit(12)->get(['title', 'slug']);
        $enquiryCourses = Course::where('is_published', true)->orderBy('name')->get(['id', 'name']);

        return view('public.home', compact('categories', 'courses', 'sections', 'recognition', 'heroSlides', 'gallerySlides', 'notices', 'enquiryCourses'));
    }

    public function courses(Request $request, $slug = null)
    {
        $request->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|string|max:160', 'sort' => 'nullable|in:featured,name,price', 'page' => 'nullable|integer|min:1']);
        $categories = Category::where('is_published', true)->orderBy('sort_order')->get();
        $category = $slug ? Category::where('slug', $slug)->where('is_published', true)->firstOrFail() : null;
        $query = Course::with('category')->where('is_published', true);
        if ($category) $query->where(function ($q) use ($category) { $q->where('category_id', $category->id)->orWhereHas('categories', function ($q) use ($category) { $q->where('categories.id', $category->id); }); });
        if ($request->filled('category')) $query->whereHas('categories', function ($q) use ($request) { $q->where('categories.slug', $request->string('category')->toString()); });
        if ($request->filled('q')) {
            $term = mb_substr($request->string('q')->toString(), 0, 100);
            $query->where(function ($q) use ($term) { $q->where('name', 'like', '%'.$term.'%')->orWhere('code', 'like', '%'.$term.'%'); });
        }
        $sort = $request->input('sort', 'featured');
        if ($sort === 'price') $query->orderBy('price_inr'); elseif ($sort === 'name') $query->orderBy('name'); else $query->orderByDesc('featured')->orderBy('name');
        $courses = $query->paginate(12)->withQueryString();
        $seo = $category ? ($category->seo ?? []) : ['title' => 'Explore Courses | NCSA', 'description' => 'Find a course that fits your next step. Explore the National Council of Skill Academy course catalogue.'];
        return view('public.courses', compact('courses', 'categories', 'category', 'seo'));
    }

    public function categories()
    {
        $categories = Category::where('is_published', true)->withCount(['allCourses as courses_count' => function ($q) { $q->where('is_published', true); }])->orderBy('sort_order')->get();
        return view('public.categories', compact('categories'));
    }

    public function course($slug)
    {
        $course = Course::with(['category', 'author', 'subjects' => function ($q) { $q->where('is_published', true); }])->where('slug', $slug)->where('is_published', true)->firstOrFail();
        $related = Course::where('is_published', true)->where('category_id', $course->category_id)->where('id', '!=', $course->id)->limit(12)->get();
        $seo = $course->seo ?? [];
        return view('public.course', compact('course', 'related', 'seo'));
    }

    public function preview(Request $request, Course $course)
    {
        abort_unless($request->user() && $request->user()->canAccess('courses.view'), 403);
        $course->load(['category','author','subjects']);
        $related = collect();
        $seo = array_merge($course->seo ?? [], ['robots' => 'noindex,nofollow']);
        return response()->view('public.course', compact('course', 'related', 'seo'))->header('Cache-Control','no-store, private');
    }

    public function courseHtml(Request $request, Course $course)
    {
        abort_unless($course->content_mode === 'html' && ($course->is_published || $request->user()?->canAccess('courses.view')), 404);
        return response(\App\Services\Html::courseDocument($course->content ?? ''))
            ->header('Content-Type', 'text/html; charset=UTF-8')->header('Cache-Control', 'private, no-store');
    }

    public function page(Request $request, $slug = null)
    {
        $slug = $slug ?? $request->route('page_slug') ?? trim($request->path(), '/');
        $page = ContentEntry::where('type', 'page')->where('slug', $slug)->where('status', 'published')->firstOrFail();
        $path = \App\Support\PageUrls::path($page->slug);
        if ($request->routeIs('public.page.legacy') && $path !== trim($request->path(), '/')) {
            $query = $request->getQueryString();
            return redirect(url($path).($query ? '?'.$query : ''), 301);
        }
        return view('public.page', ['page' => $page, 'seo' => $page->seo ?? []]);
    }

    public function pageHtml(Request $request, ContentEntry $page)
    {
        abort_unless($page->type === 'page' && $page->content_mode === 'html'
            && ($page->status === 'published' || $request->user()?->canAccess('pages.view')), 404);
        return response(\App\Services\Html::courseDocument($page->content ?? ''))
            ->header('Content-Type', 'text/html; charset=UTF-8')->header('Cache-Control', 'private, no-store');
    }

    public function entries(Request $request, $type)
    {
        $request->validate(['q' => 'nullable|string|max:100', 'page' => 'nullable|integer|min:1']);
        $query = ContentEntry::where('type', $type)->where('status', 'published');
        if ($request->filled('q')) $query->where('title', 'like', '%'.mb_substr($request->input('q'), 0, 100).'%');
        $entries = $query->orderBy('sort_order')->latest()->paginate(12)->withQueryString();
        $titles = ['notice' => 'Notice Board', 'job' => 'Job Opportunities', 'gallery' => 'Our Gallery', 'team' => 'Meet Our Team', 'faculty' => 'Our Faculty', 'faq' => 'Frequently Asked Questions', 'download' => 'Downloads & Resources'];
        return view('public.entries', ['entries' => $entries, 'type' => $type, 'title' => $titles[$type] ?? Str::title($type)]);
    }

    public function entry($slug, $type)
    {
        $entry = ContentEntry::where('type', $type)->where('slug', $slug)->where('status', 'published')->firstOrFail();
        return view('public.entry', ['entry' => $entry, 'type' => $type, 'seo' => $entry->seo ?? []]);
    }

    public function contact()
    {
        $courses = Course::where('is_published', true)->orderBy('name')->get(['id', 'name']);
        return view('public.contact', compact('courses'));
    }

    public function enquiry(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'mobile' => 'required|string|max:25',
            'email' => 'nullable|email|max:190',
            'message' => 'nullable|string|max:3000',
            'course_id' => ['nullable', 'integer', Rule::exists('courses', 'id')->where('is_published', true)],
            'website' => 'nullable|string|max:0',
        ]);
        $courseId = $data['course_id'] ?? null;
        ContentEntry::create([
            'type' => 'enquiry',
            'title' => $data['name'],
            'slug' => Str::uuid()->toString(),
            'excerpt' => $data['email'] ?? null,
            'content' => isset($data['message']) ? e($data['message']) : null,
            'status' => 'new',
            'data' => [
                'email' => $data['email'] ?? null,
                'mobile' => $data['mobile'],
                'course_id' => $courseId,
                'course_name' => $courseId ? Course::whereKey($courseId)->value('name') : null,
            ],
        ]);
        return back()->with('success', 'Your enquiry has been received. Our team will respond using the contact details you provided.');
    }

    public function verify(Request $request, $type = null)
    {
        $result = null;
        if ($request->isMethod('post')) {
            $data = $request->validate(['registration_number' => 'required|string|max:60', 'dob' => 'required|date_format:Y-m-d']);
            $enrollment = Enrollment::with('user')->where('registration_number', $data['registration_number'])->first();
            $matches = $enrollment && hash_equals((string) ($enrollment->user->profile['dob'] ?? ''), $data['dob']);
            $document = $matches && $type !== 'admission'
                ? $enrollment->documents()->where('type', $type)->where('status', 'current')->orderByDesc('revision')->first()
                : null;
            if ($document) {
                $snapshot=$document->snapshot??[];
                $result = ['valid' => true, 'name' => $snapshot['student_name']??$enrollment->user->name, 'course' => $snapshot['course_name']??$enrollment->course_snapshot['name']??$enrollment->course->name, 'registration_number' => $snapshot['registration_number']??$enrollment->registration_number, 'serial' => $document->serial, 'issued_at' => $document->issued_at, 'revision' => $document->revision];
                if($type==='marksheet'){
                    $summary=$snapshot['summary']??null;
                    $result['marks']=null;
                    if(is_array($summary)&&is_array($summary['subjects']??null)&&isset($summary['obtained'],$summary['total'],$summary['percentage'],$summary['passed'])){
                        // Publish only issued marks. Assessment questions, answers and private data stay private.
                        $result['marks']=[
                            'obtained'=>(float)$summary['obtained'],'total'=>(float)$summary['total'],'percentage'=>(float)$summary['percentage'],
                            'passed'=>(bool)$summary['passed'],'pass_percentage'=>(float)($summary['pass_percentage']??40),
                            'subjects'=>collect($summary['subjects'])->filter(fn($subject)=>is_array($subject))->map(fn($subject)=>[
                                'title'=>$subject['title']??'Subject','obtained'=>(float)($subject['obtained']??0),'total'=>(float)($subject['total']??0),
                                'percentage'=>(float)($subject['percentage']??0),'passed'=>(bool)($subject['passed']??false),
                            ])->values()->all(),
                        ];
                    }
                }
            } elseif ($matches && $type === 'admission') {
                $result = $this->verifiedAdmissions($enrollment);
            } else {
                $result = ['valid' => false];
            }
        }
        return response()->view('public.verify', compact('type', 'result'))->header('Cache-Control', 'no-store, private')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    private function verifiedAdmissions(Enrollment $enrollment): array
    {
        $statuses = ['enrolled' => 'Enrolled', 'suspended' => 'Blocked', 'completed' => 'Completed'];
        $courses = $enrollment->user->enrollments()
            ->whereIn('status', array_keys($statuses))
            ->with('course:id,name')
            ->orderBy('id')
            ->get(['course_id', 'status', 'course_snapshot'])
            ->map(fn (Enrollment $record) => [
                'name' => $record->course_snapshot['name'] ?? $record->course->name,
                'status' => $statuses[$record->status],
            ]);

        return $courses->isEmpty()
            ? ['valid' => false]
            : ['valid' => true, 'name' => $enrollment->user->name, 'courses' => $courses];
    }

    public function sample($type)
    {
        return view('public.sample', compact('type'));
    }

    public function resourceDownload(ContentEntry $entry)
    {
        abort_unless($entry->type === 'download' && $entry->status === 'published' && $entry->file_path, 404);
        $path = storage_path('app/'.$entry->file_path);
        abort_unless(is_file($path) && str_starts_with(realpath($path), realpath(storage_path('app')).DIRECTORY_SEPARATOR), 404);
        return response()->download($path);
    }

    public function sitemap()
    {
        $urls = [url('/'), url('courses'), url('course-categories'), url('contact-us'), url('faqs')];
        foreach (Course::where('is_published', true)->get(['slug']) as $course) $urls[] = url('courses/'.$course->slug);
        foreach (Category::where('is_published', true)->get(['slug']) as $category) $urls[] = url('course-categories/'.$category->slug);
        foreach (ContentEntry::where('status', 'published')->whereIn('type', ['page', 'notice', 'job', 'gallery'])->get(['type', 'slug']) as $entry) {
            $prefixes = ['notice' => 'notices/', 'job' => 'jobs/', 'gallery' => 'gallery/'];
            $urls[] = url($entry->type === 'page' ? \App\Support\PageUrls::path($entry->slug) : $prefixes[$entry->type].$entry->slug);
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach (array_unique($urls) as $url) $xml .= '<url><loc>'.htmlspecialchars($url, ENT_XML1).'</loc></url>';
        return response($xml.'</urlset>', 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots()
    {
        $base = rtrim(parse_url(url('/'), PHP_URL_PATH) ?: '', '/');
        return response("User-agent: *\nDisallow: {$base}/admin\nDisallow: {$base}/student\nDisallow: {$base}/login\nDisallow: {$base}/verify\nSitemap: ".url('sitemap.xml')."\n", 200)->header('Content-Type', 'text/plain');
    }
}

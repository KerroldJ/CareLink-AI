<?php

namespace App\Http\Controllers;

use App\Enums\ResourceCategory;
use App\Enums\SchoolLevel;
use App\Models\SelfHelpResource;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SelfHelpResourceController extends Controller
{
    /**
     * Display the grade-appropriate Self-Help Resource Library.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', SelfHelpResource::class);

        /** @var User $actor */
        $actor = $request->user();
        $canManage = ($actor->isAdmin() || $actor->isCounselor()) && $actor->can('resources.manage');

        $category = trim((string) $request->string('category', 'all'));
        $level = trim((string) $request->string('school_level', 'all'));
        $search = trim((string) $request->string('search', ''));

        if ($actor->isStudent() && $level === 'all' && ! $request->has('school_level')) {
            $actor->loadMissing('gradeLevelRecord:id,school_level');
            $level = $actor->gradeLevelRecord?->school_level->value ?? 'all';
        }

        $query = SelfHelpResource::query()
            ->when(! $canManage, fn ($q) => $q->where('is_published', true))
            ->when(
                in_array($category, ResourceCategory::values(), true),
                fn ($q) => $q->where('category', $category),
            )
            ->when(
                in_array($level, SchoolLevel::gradeBandValues(), true),
                fn ($q) => $q->whereIn('school_level', ['all', $level]),
            )
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%'.strtolower($search).'%';
                $q->where(function ($nested) use ($like): void {
                    $nested->whereRaw('LOWER(title) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(summary) LIKE ?', [$like]);
                });
            })
            ->orderByDesc('is_featured')
            ->orderBy('title');

        $resources = $query->get()->map(fn (SelfHelpResource $item): array => [
            'id' => $item->id,
            'title' => $item->title,
            'slug' => $item->slug,
            'category' => $item->category->value,
            'category_label' => $item->category->label(),
            'school_level' => $item->school_level,
            'school_level_label' => $item->school_level === 'all'
                ? 'All Grade Levels'
                : (SchoolLevel::tryFrom($item->school_level)?->label() ?? ucfirst($item->school_level)),
            'summary' => $item->summary,
            'content' => $item->content,
            'reading_minutes' => $item->reading_minutes,
            'is_featured' => $item->is_featured,
            'is_published' => $item->is_published,
        ])->values()->all();

        return Inertia::render('resources/Index', [
            'resources' => $resources,
            'categoryOptions' => ResourceCategory::options(),
            'levelOptions' => [
                ['value' => 'all', 'label' => 'All Grade Levels'],
                ...array_map(
                    static fn (SchoolLevel $band): array => ['value' => $band->value, 'label' => $band->label()],
                    SchoolLevel::gradeBands(),
                ),
            ],
            'filters' => [
                'category' => in_array($category, ['all', ...ResourceCategory::values()], true) ? $category : 'all',
                'school_level' => in_array($level, ['all', ...SchoolLevel::gradeBandValues()], true) ? $level : 'all',
                'search' => $search,
            ],
            'canManageResources' => $canManage,
        ]);
    }

    /**
     * Store a new self-help resource guide.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', SelfHelpResource::class);

        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', Rule::in(ResourceCategory::values())],
            'school_level' => ['required', 'string', Rule::in(['all', ...SchoolLevel::gradeBandValues()])],
            'summary' => ['required', 'string', 'max:400'],
            'content' => ['required', 'string', 'max:10000'],
            'reading_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'is_featured' => ['boolean'],
            'is_published' => ['boolean'],
        ]);

        $baseSlug = Str::slug((string) $validated['title']) ?: 'resource';
        $slug = $baseSlug;
        $counter = 2;

        while (SelfHelpResource::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        SelfHelpResource::query()->create([
            ...$validated,
            'slug' => $slug,
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
            'is_published' => (bool) ($validated['is_published'] ?? true),
            'created_by' => $actor->getKey(),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Self-help resource published.'),
        ]);

        return back();
    }

    /**
     * Update an existing self-help resource guide.
     */
    public function update(Request $request, SelfHelpResource $resource): RedirectResponse
    {
        Gate::authorize('update', $resource);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', Rule::in(ResourceCategory::values())],
            'school_level' => ['required', 'string', Rule::in(['all', ...SchoolLevel::gradeBandValues()])],
            'summary' => ['required', 'string', 'max:400'],
            'content' => ['required', 'string', 'max:10000'],
            'reading_minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'is_featured' => ['boolean'],
            'is_published' => ['boolean'],
        ]);

        $resource->update([
            ...$validated,
            'is_featured' => (bool) ($validated['is_featured'] ?? false),
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Self-help resource updated.'),
        ]);

        return back();
    }

    /**
     * Delete a self-help resource guide.
     */
    public function destroy(SelfHelpResource $resource): RedirectResponse
    {
        Gate::authorize('delete', $resource);

        $resource->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Self-help resource removed.'),
        ]);

        return back();
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\PricingFactor;
use App\Models\RandType;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

/**
 * Content endpoints (API_SPEC.md §§5–7): blog, pricing guide,
 * rand detector, settings. All user-facing strings are Persian.
 *
 * NOTE (scope correction, Reza 2026-12-05 19:44): SimPart does NOT take
 * ads — post-ad (POST /ads, GET /ads/mine) was REMOVED from this
 * controller entirely. No ads table, no Ad model.
 *
 * Detector rules and the pricing-estimate fallback chain are verbatim
 * from the frontend (DetectorView.vue analyze(), PricingView.vue
 * estimate): the six rand rules run on the LAST 7 digits of the number.
 */
class ContentController extends Controller
{
    /** Operator keys + Persian names (SEED_DATA.json operators). */
    public const OPERATORS = [
        'mci' => 'همراه اول',
        'irancell' => 'ایرانسل',
        'rightel' => 'رایتل',
        'shatel' => 'شاتل موبایل',
        'samantel' => 'سامانتل',
        'aptel' => 'آپتل',
        'azintel' => 'آذین‌تل',
    ];

    public const SIM_STATUSES = ['صفر', 'کارکرده', 'در حد صفر'];

    /** Rand-type definitions, used when the rand_types table is empty. */
    public const RAND_TYPES_FALLBACK = [
        ['key' => 'repeat', 'label' => 'تکراری', 'description' => 'سه رقم یا بیشتر یکسان پشت سر هم، مثل 111 یا 7777', 'example' => '0912 111 2233'],
        ['key' => 'sequence', 'label' => 'ترتیبی', 'description' => 'ارقام به ترتیب صعودی یا نزولی، مثل 1234 یا 9876', 'example' => '0912 123 4567'],
        ['key' => 'mirror', 'label' => 'آینه‌ای', 'description' => 'ارقام از دو طرف یکسان خوانده می‌شوند، مثل 1221 یا 3443', 'example' => '0912 122 1221'],
        ['key' => 'thousand', 'label' => 'رُند هزارگان', 'description' => 'پایان شماره رُند است؛ 1000، 5000 یا 9000', 'example' => '0912 100 5000'],
        ['key' => 'date', 'label' => 'تاریخ تولد', 'description' => 'شامل یک تاریخ مثل سال تولد، مثل 1375 یا 1380', 'example' => '0912 137 5000'],
        ['key' => 'special', 'label' => 'خاص', 'description' => 'ترکیب خاص و به‌یادماندنی که در دسته‌های بالا نیست', 'example' => '0912 100 4270'],
    ];

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['ok' => true, 'data' => $data], $status);
    }

    private function fail(string $code, string $message, int $status, ?array $fields = null): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];
        if ($fields !== null) {
            $error['fields'] = $fields;
        }

        return response()->json(['ok' => false, 'error' => $error], $status);
    }

    private function validationFail($validator): JsonResponse
    {
        $fields = $validator->errors()->toArray();
        $message = (string) collect($fields)->flatten()->first();

        return $this->fail('VALIDATION_ERROR', $message, 400, $fields);
    }

    /** Persian/Arabic digits → English digits (frontend toEnDigits). */
    public static function toEnDigits(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }

    /** English digits → Persian digits (frontend toFa). */
    public static function toFaDigits(mixed $value): string
    {
        return strtr((string) $value, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
    }

    /** Mobile as typed (spaces/dashes, Persian/Arabic digits) → 11-digit form. */
    public static function normalizeMobile(mixed $value): string
    {
        return preg_replace('/[\s\-]/', '', self::toEnDigits($value));
    }

    private function perPage(Request $request): int
    {
        return max(1, min(50, (int) $request->query('per_page', 15)));
    }

    /**
     * Standard Laravel paginator shape (API_SPEC.md): data + links + meta.
     * LengthAwarePaginator::toArray() is flat, so build the shape explicitly.
     */
    public static function paginatorArray(LengthAwarePaginator $paginator, array $items): array
    {
        return [
            'data' => $items,
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'from' => $paginator->firstItem(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'to' => $paginator->lastItem(),
                'total' => $paginator->total(),
            ],
        ];
    }

    // ------------------------------------------------------------------
    // 5. Blog — GET /blog, GET /blog/{slug}, GET /blog/categories
    // ------------------------------------------------------------------

    public function blogIndex(Request $request): JsonResponse
    {
        $query = BlogPost::query()->where('is_published', true)->orderBy('id');

        $category = $request->query('category');
        if (is_string($category) && $category !== '' && $category !== 'همه') {
            $query->where('category', $category);
        }

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('title', 'like', '%'.$q.'%')
                    ->orWhere('excerpt', 'like', '%'.$q.'%');
            });
        }

        $posts = $query->paginate($this->perPage($request));
        $items = $posts->through(fn (BlogPost $post) => $post->toListArray())->items();

        return $this->ok(self::paginatorArray($posts, $items));
    }

    public function blogShow(string $slug): JsonResponse
    {
        $post = BlogPost::query()
            ->where('is_published', true)
            ->where('slug', $slug)
            ->first();

        if (! $post) {
            return $this->fail('NOT_FOUND', 'مقاله‌ای با این نشانی یافت نشد.', 404);
        }

        // Same-category others first, then other categories — mirrors
        // BlogArticleView.vue (max 2).
        $others = BlogPost::query()
            ->where('is_published', true)
            ->where('slug', '!=', $post->slug)
            ->orderBy('id')
            ->get();
        $sameCat = $others->filter(fn (BlogPost $p) => $p->category === $post->category)->values();
        $otherCat = $others->filter(fn (BlogPost $p) => $p->category !== $post->category)->values();
        $related = $sameCat->concat($otherCat)->take(2)->map(
            fn (BlogPost $p) => $p->toListArray()
        )->values()->all();

        return $this->ok([
            'post' => $post->toArticleArray(),
            'related' => $related,
        ]);
    }

    public function blogCategories(): JsonResponse
    {
        $categories = BlogPost::query()
            ->where('is_published', true)
            ->orderBy('id')
            ->pluck('category')
            ->unique()
            ->values()
            ->all();

        // Mirrors the frontend: ['همه', ...new Set(categories)].
        return $this->ok(array_merge(['همه'], $categories));
    }

    // ------------------------------------------------------------------
    // 6. Pricing guide + rand detector
    // ------------------------------------------------------------------

    public function pricingFactors(): JsonResponse
    {
        $factors = PricingFactor::query()
            ->orderBy('sort_order')
            ->get()
            ->map(fn (PricingFactor $f) => ['title' => $f->title, 'text' => $f->text])
            ->values()
            ->all();

        return $this->ok($factors);
    }

    public function pricingEstimate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'operator' => ['required', 'in:'.implode(',', array_keys(self::OPERATORS))],
            'prefix' => ['required', 'regex:/^09\d{2}$/'],
            'type' => ['required', 'in:permanent,credit'],
            'status' => ['required', 'in:'.implode(',', self::SIM_STATUSES)],
            'round' => ['sometimes', 'boolean'],
        ], [
            'operator.required' => 'اپراتور را انتخاب کنید.',
            'operator.in' => 'اپراتور را انتخاب کنید.',
            'prefix.required' => 'پیش‌شماره معتبر نیست.',
            'prefix.regex' => 'پیش‌شماره معتبر نیست.',
            'type.required' => 'نوع سیم‌کارت را انتخاب کنید.',
            'type.in' => 'نوع سیم‌کارت را انتخاب کنید.',
            'status.required' => 'وضعیت سیم‌کارت را انتخاب کنید.',
            'status.in' => 'وضعیت سیم‌کارت را انتخاب کنید.',
        ]);

        if ($validator->fails()) {
            return $this->validationFail($validator);
        }

        // The estimate reads the catalog sims table (owned by the catalog
        // agent). Until it exists there is nothing to estimate from.
        if (! Schema::hasTable('sims') || ! Schema::hasTable('operators')) {
            return $this->fail('NOT_FOUND', 'داده‌ای برای برآورد قیمت موجود نیست.', 404);
        }

        $operatorId = DB::table('operators')->where('key', $request->input('operator'))->value('id');
        if (! $operatorId) {
            return $this->fail('NOT_FOUND', 'اپراتور یافت نشد.', 404);
        }

        $prefix = $request->input('prefix');
        $type = $request->input('type');
        $status = $request->input('status');
        $round = (bool) $request->boolean('round');

        $base = fn () => DB::table('sims')->where('is_available', true);

        // 1. Full match: operator + prefix + type + status (only when the
        //    SIM has a status) + round if requested. Needs ≥ 2 matches.
        $full = (clone $base())
            ->where('operator_id', $operatorId)
            ->where('number_digits', 'like', $prefix.'%')
            ->where('type', $type)
            ->where(function ($w) use ($status) {
                $w->whereNull('status')->orWhere('status', $status);
            });
        if ($round) {
            $full->where('is_round', true);
        }
        $fullPrices = $full->pluck('price')->all();
        if (count($fullPrices) >= 2) {
            return $this->estimateResult($fullPrices, false);
        }

        // 2. Loose: same operator + same type (ignore prefix/status/round).
        $loosePrices = (clone $base())
            ->where('operator_id', $operatorId)
            ->where('type', $type)
            ->pluck('price')->all();
        if (count($loosePrices) >= 2) {
            return $this->estimateResult($loosePrices, true);
        }

        // 3. Operator only.
        $opPrices = (clone $base())
            ->where('operator_id', $operatorId)
            ->pluck('price')->all();
        if (count($opPrices) >= 2) {
            return $this->estimateResult($opPrices, true);
        }

        // 4. All SIMs.
        $allPrices = $base()->pluck('price')->all();
        if (count($allPrices) === 0) {
            return $this->fail('NOT_FOUND', 'داده‌ای برای برآورد قیمت موجود نیست.', 404);
        }

        return $this->estimateResult($allPrices, true);
    }

    private function estimateResult(array $prices, bool $fallback): JsonResponse
    {
        $count = count($prices);

        return $this->ok([
            'min' => (int) min($prices),
            'max' => (int) max($prices),
            'count' => $count,
            'fallback' => $fallback,
            'message' => $fallback
                ? 'برای این ترکیب داده کافی نیست؛ بازه تقریبی نمایش داده می‌شود.'
                : 'بر اساس '.self::toFaDigits($count).' شماره مشابه در سیم‌پارت',
        ]);
    }

    public function randTypes(): JsonResponse
    {
        $types = RandType::query()
            ->orderBy('sort_order')
            ->get()
            ->map(fn (RandType $t) => [
                'key' => $t->key,
                'label' => $t->label,
                'description' => $t->description,
                'example' => $t->example,
            ])
            ->values()
            ->all();

        if ($types === []) {
            $types = self::RAND_TYPES_FALLBACK;
        }

        return $this->ok($types);
    }

    public function detect(Request $request): JsonResponse
    {
        $number = self::normalizeMobile($request->input('number'));

        if (! preg_match('/^09\d{9}$/', $number)) {
            return $this->fail(
                'VALIDATION_ERROR',
                'شماره موبایل باید ۱۱ رقم باشد و با 09 شروع شود.',
                400,
                ['number' => ['شماره موبایل باید ۱۱ رقم باشد و با 09 شروع شود.']],
            );
        }

        // All six rules run on the LAST 7 digits (after the 4-digit prefix).
        $last7 = substr($number, 4);
        $matched = [];

        // repeat: 3+ identical digits in a row.
        if (preg_match('/(.)\1{2,}/', $last7)) {
            $matched[] = 'repeat';
        }

        // sequence: any 4-digit run ascending or descending by 1.
        if ($this->hasSequenceRun($last7)) {
            $matched[] = 'sequence';
        }

        // mirror: any palindrome substring of length >= 4.
        if ($this->hasMirror($last7)) {
            $matched[] = 'mirror';
        }

        // thousand: ends with 000, 5000 or 1000.
        if (str_ends_with($last7, '000') || str_ends_with($last7, '5000') || str_ends_with($last7, '1000')) {
            $matched[] = 'thousand';
        }

        // date: contains a Jalali birth-year pattern 13xx or 14xx.
        if (preg_match('/13\d\d|14\d\d/', $last7)) {
            $matched[] = 'date';
        }

        $plain = $matched === [];
        if ($plain) {
            // No pattern → the frontend marks it 'special' with note «معمولی».
            $matched[] = 'special';
        }

        $definitions = RandType::query()->orderBy('sort_order')->get();
        if ($definitions->isEmpty()) {
            $definitions = collect(self::RAND_TYPES_FALLBACK);
        }

        $types = $definitions->map(function ($t) use ($matched, $plain) {
            $key = is_array($t) ? $t['key'] : $t->key;
            $label = is_array($t) ? $t['label'] : $t->label;
            $row = ['key' => $key, 'label' => $label, 'matched' => in_array($key, $matched, true)];
            if ($plain && $key === 'special') {
                $row['label_note'] = 'معمولی';
            }

            return $row;
        })->values()->all();

        return $this->ok([
            'number' => $number,
            'number_fa' => self::toFaDigits($number),
            'matched' => $matched,
            'is_round' => ! $plain,
            'plain' => $plain,
            'types' => $types,
            'message' => $plain ? 'الگوی رند ندارد' : 'دارای الگوی رند است',
        ]);
    }

    private function hasSequenceRun(string $digits): bool
    {
        for ($i = 0; $i <= strlen($digits) - 4; $i++) {
            $w = array_map('intval', str_split(substr($digits, $i, 4)));
            $up = true;
            $down = true;
            for ($j = 1; $j < 4; $j++) {
                if ($w[$j] !== $w[$j - 1] + 1) {
                    $up = false;
                }
                if ($w[$j] !== $w[$j - 1] - 1) {
                    $down = false;
                }
            }
            if ($up || $down) {
                return true;
            }
        }

        return false;
    }

    private function hasMirror(string $digits): bool
    {
        $len = strlen($digits);
        for ($l = $len; $l >= 4; $l--) {
            for ($i = 0; $i + $l <= $len; $i++) {
                $s = substr($digits, $i, $l);
                if ($s === strrev($s)) {
                    return true;
                }
            }
        }

        return false;
    }

    // ------------------------------------------------------------------
    // 7. Settings — GET /settings (public, read-only subset)
    // ------------------------------------------------------------------

    public function settings(): JsonResponse
    {
        return $this->ok([
            'shipping_fee' => (int) (Setting::value('shipping_fee') ?? 39000),
            'free_shipping_min' => (int) (Setting::value('free_shipping_min') ?? 1000000),
            'currency' => Setting::value('currency') ?? 'تومان',
            'site_name' => Setting::value('site_name') ?? 'سیم‌پارت',
            'support_mobile' => Setting::value('support_mobile'),
        ]);
    }
}

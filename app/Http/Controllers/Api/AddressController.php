<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\City;
use App\Models\Province;
use App\Models\User;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Saved delivery addresses (user panel address book).
 * Checkout keeps storing the chosen address inline on the order — these
 * rows are only the book the panel offers for prefill.
 */
class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);

        $addresses = Address::with(['province', 'city'])
            ->where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->latest()
            ->get()
            ->map(fn (Address $address) => $this->resource($address))
            ->all();

        return $this->ok($addresses);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);

        $data = $this->normalize($request);

        $validator = Validator::make($data, $this->rules(), $this->messages());

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $this->assertCityBelongs($data);

        $address = DB::transaction(function () use ($user, $data) {
            $isDefault = $data['is_default'] ?? false;

            if (! Address::where('user_id', $user->id)->exists()) {
                $isDefault = true;
            }

            if ($isDefault) {
                Address::where('user_id', $user->id)->update(['is_default' => false]);
            }

            return Address::create([
                'user_id' => $user->id,
                'label' => $data['label'],
                'recipient_name' => $data['recipient_name'] !== '' ? $data['recipient_name'] : null,
                'recipient_mobile' => $data['recipient_mobile'] !== '' ? $data['recipient_mobile'] : null,
                'province_id' => $data['province_id'],
                'city_id' => $data['city_id'],
                'address' => $data['address'],
                'postal_code' => $data['postal_code'] !== '' ? $data['postal_code'] : null,
                'is_default' => $isDefault,
            ]);
        });

        return $this->ok($this->resource($address->load(['province', 'city'])), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $user = $this->requireUser($request);
        $address = $this->ownAddress($user, $id);

        $data = $this->normalize($request);

        $validator = Validator::make($data, $this->rules(true), $this->messages());

        if ($validator->fails()) {
            return $this->validationError($validator);
        }

        $merged = array_merge($address->only([
            'label', 'recipient_name', 'recipient_mobile', 'province_id', 'city_id', 'address', 'postal_code', 'is_default',
        ]), array_filter($data, fn ($value) => $value !== null));

        $this->assertCityBelongs($merged);

        DB::transaction(function () use ($user, $address, $merged) {
            if (! empty($merged['is_default'])) {
                Address::where('user_id', $user->id)
                    ->where('id', '!=', $address->id)
                    ->update(['is_default' => false]);
            }

            $address->update([
                'label' => $merged['label'],
                'recipient_name' => $merged['recipient_name'] ?? null,
                'recipient_mobile' => ($merged['recipient_mobile'] ?? '') !== '' ? $merged['recipient_mobile'] : null,
                'province_id' => $merged['province_id'],
                'city_id' => $merged['city_id'],
                'address' => $merged['address'],
                'postal_code' => ($merged['postal_code'] ?? '') !== '' ? $merged['postal_code'] : null,
                'is_default' => (bool) ($merged['is_default'] ?? false),
            ]);
        });

        return $this->ok($this->resource($address->fresh()->load(['province', 'city'])));
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $user = $this->requireUser($request);
        $address = $this->ownAddress($user, $id);

        DB::transaction(function () use ($user, $address) {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $next = Address::where('user_id', $user->id)->oldest()->first();

                if ($next) {
                    $next->update(['is_default' => true]);
                }
            }
        });

        return $this->ok(['message' => 'آدرس حذف شد.']);
    }

    public function setDefault(Request $request, int $id): JsonResponse
    {
        $user = $this->requireUser($request);
        $address = $this->ownAddress($user, $id);

        DB::transaction(function () use ($user, $address) {
            Address::where('user_id', $user->id)->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return $this->ok($this->resource($address->fresh()->load(['province', 'city'])));
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    /**
     * Accept province_id/city_id (FKs) or province/city names — the panel
     * works with names, the table stores ids. Also accepts `title` as an
     * alias for `label`.
     */
    private function normalize(Request $request): array
    {
        $data = $request->all();
        $data['label'] = trim((string) ($data['label'] ?? $data['title'] ?? ''));

        if (empty($data['province_id']) && ! empty($data['province'])) {
            $data['province_id'] = Province::where('name', trim((string) $data['province']))->value('id');
        }

        if (empty($data['city_id']) && ! empty($data['city'])) {
            $data['city_id'] = City::where('name', trim((string) $data['city']))->value('id');
        }

        $data['address'] = trim((string) ($data['address'] ?? ''));
        $data['postal_code'] = preg_replace('/\D/', '', $this->toEnDigits((string) ($data['postal_code'] ?? '')));
        $data['recipient_name'] = trim((string) ($data['recipient_name'] ?? ''));
        $data['recipient_mobile'] = preg_replace('/\D/', '', $this->toEnDigits((string) ($data['recipient_mobile'] ?? '')));

        return $data;
    }

    private function rules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return [
            'label' => [$required, 'string', 'max:191'],
            'province_id' => [$required, 'integer', 'exists:provinces,id'],
            'city_id' => [$required, 'integer', 'exists:cities,id'],
            'address' => [$required, 'string', 'max:1000'],
            'postal_code' => ['nullable', 'string', 'regex:/^\d{10}$/'],
            'recipient_name' => ['nullable', 'string', 'max:191'],
            'recipient_mobile' => ['nullable', 'string', 'regex:/^09\d{9}$/'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    private function messages(): array
    {
        return [
            'label.required' => 'عنوان آدرس را وارد کنید.',
            'province_id.required' => 'استان را انتخاب کنید.',
            'province_id.exists' => 'استان را انتخاب کنید.',
            'city_id.required' => 'شهر را انتخاب کنید.',
            'city_id.exists' => 'شهر را انتخاب کنید.',
            'address.required' => 'آدرس تحویل را وارد کنید.',
            'postal_code.regex' => 'کد پستی باید ۱۰ رقم باشد.',
            'recipient_mobile.regex' => 'شماره موبایل گیرنده باید ۱۱ رقم و با ۰۹ شروع شود.',
        ];
    }

    /** 400 when the city does not belong to the province. */
    private function assertCityBelongs(array $data): void
    {
        $ok = City::where('id', $data['city_id'])
            ->where('province_id', $data['province_id'])
            ->exists();

        if (! $ok) {
            throw new HttpResponseException($this->fail('VALIDATION_ERROR', 'شهر را انتخاب کنید.', 400, [
                'city_id' => ['شهر را انتخاب کنید.'],
            ]));
        }
    }

    private function ownAddress(User $user, int $id): Address
    {
        $address = Address::where('user_id', $user->id)->find($id);

        if (! $address) {
            throw new HttpResponseException($this->fail('NOT_FOUND', 'آدرس یافت نشد.', 404));
        }

        return $address;
    }

    private function resource(Address $address): array
    {
        return [
            'id' => $address->id,
            'label' => $address->label,
            'recipient_name' => $address->recipient_name,
            'recipient_mobile' => $address->recipient_mobile,
            'province_id' => $address->province_id,
            'province' => $address->province?->name,
            'city_id' => $address->city_id,
            'city' => $address->city?->name,
            'address' => $address->address,
            'postal_code' => $address->postal_code,
            'is_default' => (bool) $address->is_default,
            'created_at' => $address->created_at?->toIso8601String(),
        ];
    }

    private function toEnDigits(string $value): string
    {
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $ar = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];

        return str_replace($ar, range(0, 9), str_replace($fa, range(0, 9), $value));
    }

    private function ok(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['ok' => true, 'data' => $data], $status);
    }

    private function fail(string $code, string $message, int $status, array $fields = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];

        if ($fields !== []) {
            $error['fields'] = $fields;
        }

        return response()->json(['ok' => false, 'error' => $error], $status);
    }

    private function validationError(\Illuminate\Contracts\Validation\Validator $validator): JsonResponse
    {
        return $this->fail(
            'VALIDATION_ERROR',
            (string) $validator->errors()->first(),
            400,
            $validator->errors()->toArray()
        );
    }

    private function requireUser(Request $request): User
    {
        $user = $request->user('sanctum');

        if (! $user) {
            throw new HttpResponseException(
                $this->fail('UNAUTHENTICATED', 'برای دسترسی به این بخش وارد شوید.', 401)
            );
        }

        return $user;
    }
}

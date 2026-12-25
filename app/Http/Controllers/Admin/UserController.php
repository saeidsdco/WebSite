<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Fa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** مدیریت کاربران (فقط Gate admin؛ در routes با middleware can:admin). */
class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', ['users' => User::withCount('userProducts')->orderByDesc('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);

        // کاربری که مدیر می‌سازد نیازی به تایید پیامکی ندارد
        $user = (new User)->forceFill($data + ['mobile_verified_at' => now()]);
        $user->save();

        return redirect()->route('admin.users.index')->with('status', "کاربر «{$user->name}» اضافه شد.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        // مدیر نمی‌تواند دسترسی خودش را ببندد (قفل‌شدن بیرون از بخش مدیریت)
        if ($user->is($request->user()) && ($data['role'] !== 'admin' || ! $data['is_active'])) {
            throw ValidationException::withMessages(['role' => 'نمی‌توانید حساب خودتان را غیرفعال کنید یا دسترسی مدیر را از آن بردارید.']);
        }

        $user->forceFill($data + ['mobile_verified_at' => $user->mobile_verified_at ?? now()])->save();

        return redirect()->route('admin.users.index')->with('status', "تغییرات کاربر «{$user->name}» ذخیره شد.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('admin.users.index')->withErrors(['delete' => 'نمی‌توانید حساب خودتان را حذف کنید.']);
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('status', "کاربر «{$user->name}» حذف شد.");
    }

    /** @return array<string, mixed> ستون‌های آماده‌ی ذخیره */
    private function validated(Request $request, ?User $user): array
    {
        $request->merge([
            'mobile' => $this->normalizeMobile($request->input('mobile')),
            'email' => mb_strtolower(trim((string) $request->input('email'))) ?: null,
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'mobile' => ['required', 'regex:/^09\d{9}$/', Rule::unique('users', 'mobile')->ignore($user)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)->letters()->numbers()],\n            'role' => ['required', Rule::in(['user', 'support', 'admin'])],
        ], [
            'name.required' => 'نام و نام خانوادگی را وارد کنید.',
            'name.max' => 'نام حداکثر ۱۰۰ کاراکتر باشد.',
            'company_name.max' => 'نام شرکت حداکثر ۱۵۰ کاراکتر باشد.',
            'mobile.required' => 'شماره موبایل را وارد کنید.',
            'mobile.regex' => 'شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.',
            'mobile.unique' => 'این شماره موبایل قبلاً ثبت شده است.',
            'email.email' => 'ایمیل واردشده معتبر نیست.',
            'email.unique' => 'این ایمیل قبلاً ثبت شده است.',
            'password.required' => 'رمز عبور را وارد کنید.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'password.letters' => 'رمز عبور باید دست‌کم یک حرف داشته باشد.',
            'password.numbers' => 'رمز عبور باید دست‌کم یک عدد داشته باشد.',
        ]);

        $columns = [
            'name' => trim($data['name']),
            'company_name' => trim((string) ($data['company_name'] ?? '')) ?: null,
            'mobile' => $data['mobile'],
            'email' => $data['email'] ?? null,
            'role' => $data['role'],
            'is_active' => $request->boolean('is_active'),
        ];
        if (! empty($data['password'])) {
            $columns['password'] = $data['password']; // cast «hashed» مدل آن را هش می‌کند
        }

        return $columns;
    }

    private function normalizeMobile(mixed $value): string
    {
        $m = preg_replace('/\D/', '', Fa::latin((string) $value));
        if (str_starts_with($m, '0098')) {
            $m = '0'.substr($m, 4);
        } elseif (str_starts_with($m, '98') && strlen($m) === 12) {
            $m = '0'.substr($m, 2);
        } elseif (strlen($m) === 10 && str_starts_with($m, '9')) {
            $m = '0'.$m;
        }

        return $m;
    }
}

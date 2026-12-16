<?php

namespace App\Http\Controllers;

use App\Support\Fa;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** تنظیمات حساب: مشخصات کاربر/سازمان و تغییر رمز عبور. شماره موبایل (نام کاربری) از اینجا تغییر نمی‌کند. */
class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('panel.settings', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->merge([
            'national_id' => preg_replace('/\s+/', '', Fa::latin((string) $request->input('national_id'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'national_id' => ['nullable', 'regex:/^\d{10,14}$/'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
        ], $this->messages());

        $user->update($data);

        return redirect()->route('panel.settings')->with('status', 'مشخصات کاربری و اطلاعات مجموعه با موفقیت ذخیره شد.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
        ], $this->messages());

        $user = $request->user();
        $user->password = $data['password']; // کست hashed رمز را هش می‌کند
        $user->setRememberToken(Str::random(60));
        $user->save();

        // خروج بقیه‌ی دستگاه‌ها؛ نشست فعلی می‌ماند (فقط وقتی نشست‌ها در دیتابیس نگه‌داری می‌شوند)
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return redirect()->route('panel.settings')->with('status', 'رمز عبور با موفقیت تغییر کرد.');
    }

    private function messages(): array
    {
        return [
            'name.required' => 'نام و نام خانوادگی را وارد کنید.',
            'email.email' => 'ایمیل معتبر نیست.',
            'email.unique' => 'این ایمیل قبلاً برای حساب دیگری ثبت شده است.',
            'national_id.regex' => 'شناسه ملی یا کد اقتصادی باید فقط عدد و بین ۱۰ تا ۱۴ رقم باشد.',
            'current_password.required' => 'رمز عبور فعلی را وارد کنید.',
            'current_password.current_password' => 'رمز عبور فعلی درست نیست.',
            'password.required' => 'رمز عبور جدید را وارد کنید.',
            'password.confirmed' => 'رمز عبور جدید و تکرار آن یکسان نیستند.',
            'password.different' => 'رمز عبور جدید باید با رمز فعلی متفاوت باشد.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'password.letters' => 'رمز عبور باید شامل حروف باشد.',
            'password.numbers' => 'رمز عبور باید شامل عدد باشد.',
        ];
    }
}

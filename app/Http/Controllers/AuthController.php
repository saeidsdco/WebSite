<?php

namespace App\Http\Controllers;

use App\Models\OtpChallenge;
use App\Models\User;
use App\Services\ParsGreenSms;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * ورود (موبایل + رمز / موبایل + کد پیامکی)، ثبت‌نام دومرحله‌ای، تایید کد ۵ رقمی و بازیابی رمز عبور.
 * کاربر جدید فقط پس از تایید کد پیامکی ساخته می‌شود.
 */
class AuthController extends Controller
{
    private const OTP_TTL = 300;          // اعتبار کد: ۵ دقیقه

    private const RESEND_AFTER = 120;     // فاصله ارسال مجدد: ۲ دقیقه

    private const MAX_ATTEMPTS = 5;       // حداکثر تلاش برای هر کد

    private const RESET_TTL = 15;         // مهلت تعیین رمز جدید پس از تایید کد (دقیقه)

    public function __construct(private ParsGreenSms $sms) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function showForgot(): View
    {
        return view('auth.forgot');
    }

    /** بازیابی رمز مرحله ۱: ارسال کد پیامکی به موبایل ثبت‌شده */
    public function requestReset(Request $request): RedirectResponse
    {
        $request->merge(['mobile' => $this->normalizeMobile($request->input('mobile'))]);
        $data = $request->validate(['mobile' => ['required', 'regex:/^09\d{9}$/']], $this->messages());

        $user = User::where('mobile', $data['mobile'])->whereNotNull('mobile_verified_at')->where('is_active', true)->first();
        if (! $user) {
            throw ValidationException::withMessages(['mobile' => 'حساب فعالی با این شماره موبایل یافت نشد.']);
        }

        return $this->issueChallenge($request, $data['mobile'], 'reset', null);
    }

    /** بازیابی رمز مرحله ۳: فرم رمز جدید (فقط پس از تایید کد پیامکی) */
    public function showReset(Request $request): View|RedirectResponse
    {
        $mobile = $this->resetMobile($request);
        if (! $mobile) {
            return redirect()->route('password.request')->withErrors(['mobile' => 'برای تعیین رمز جدید ابتدا شماره موبایل خود را با کد پیامکی تایید کنید.']);
        }

        return view('auth.reset', ['mobile' => $mobile]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $mobile = $this->resetMobile($request);
        if (! $mobile) {
            return redirect()->route('password.request')->withErrors(['mobile' => 'مهلت تعیین رمز جدید تمام شده است؛ دوباره کد تایید دریافت کنید.']);
        }

        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], $this->messages());

        $user = User::where('mobile', $mobile)->where('is_active', true)->first();
        if (! $user) {
            $request->session()->forget('password_reset');

            return redirect()->route('login');
        }

        $user->password = $data['password']; // کست hashed رمز را هش می‌کند
        $user->setRememberToken(Str::random(60));
        $user->save();

        // خروج بقیه‌ی دستگاه‌ها (فقط وقتی نشست‌ها در دیتابیس نگه‌داری می‌شوند)
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        $request->session()->forget('password_reset');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('panel')->with('status', 'رمز عبور با موفقیت تغییر یافت.');
    }

    /** ورود با موبایل و رمز عبور */
    public function login(Request $request): RedirectResponse
    {
        $request->merge(['mobile' => $this->normalizeMobile($request->input('mobile'))]);
        $data = $request->validate([
            'mobile' => ['required', 'regex:/^09\d{9}$/'],
            'password' => ['required', 'string'],
        ], $this->messages());

        $key = 'login:'.$data['mobile'].'|'.$request->ip();
        $this->ensureNotThrottled($key, 5, 'mobile');

        $user = User::where('mobile', $data['mobile'])->first();
        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 900);
            throw ValidationException::withMessages(['mobile' => 'شماره موبایل یا رمز عبور اشتباه است.']);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    /** درخواست کد پیامکی برای ورود */
    public function requestLoginOtp(Request $request): RedirectResponse
    {
        $request->merge(['mobile' => $this->normalizeMobile($request->input('mobile'))]);
        $data = $request->validate(['mobile' => ['required', 'regex:/^09\d{9}$/']], $this->messages());

        $user = User::where('mobile', $data['mobile'])->whereNotNull('mobile_verified_at')->where('is_active', true)->first();
        if (! $user) {
            throw ValidationException::withMessages(['mobile' => 'حساب فعالی با این شماره موبایل یافت نشد.']);
        }

        return $this->issueChallenge($request, $data['mobile'], 'login', null);
    }

    /** ثبت‌نام مرحله ۱: اعتبارسنجی و ارسال کد */
    public function register(Request $request): RedirectResponse
    {
        $request->merge(['mobile' => $this->normalizeMobile($request->input('mobile'))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'mobile' => ['required', 'regex:/^09\d{9}$/', 'unique:users,mobile'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], $this->messages());

        return $this->issueChallenge($request, $data['mobile'], 'register', [
            'name' => $data['name'],
            'company_name' => $data['company_name'] ?? null,
            'email' => $data['email'] ?? null,
            'password' => Hash::make($data['password']),
        ]);
    }

    public function showOtp(Request $request): View|RedirectResponse
    {
        $challenge = $this->currentChallenge($request);
        if (! $challenge) {
            return redirect()->route('login');
        }

        return view('auth.otp', [
            'challenge' => $challenge,
            'resendIn' => max(0, (int) now()->diffInSeconds($challenge->resend_at, false)),
        ]);
    }

    /** تایید کد ۵ رقمی */
    public function verifyOtp(Request $request): RedirectResponse
    {
        $challenge = $this->currentChallenge($request);
        if (! $challenge) {
            return redirect()->route('login')->withErrors(['mobile' => 'جلسه تایید منقضی شده است؛ دوباره تلاش کنید.']);
        }

        $request->merge(['code' => preg_replace('/\D/', '', $this->latinDigits(implode('', (array) $request->input('code', []))))]);
        $request->validate(['code' => ['required', 'digits:5']], ['code.*' => 'کد تایید ۵ رقمی را کامل وارد کنید.']);

        if ($challenge->expires_at->isPast()) {
            throw ValidationException::withMessages(['code' => 'کد تایید منقضی شده است؛ کد جدید دریافت کنید.']);
        }
        if ($challenge->attempts >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages(['code' => 'تعداد تلاش‌ها بیش از حد مجاز است؛ کد جدید دریافت کنید.']);
        }

        if (! Hash::check($request->input('code'), $challenge->code_hash)) {
            $challenge->increment('attempts');
            $left = self::MAX_ATTEMPTS - $challenge->attempts;
            throw ValidationException::withMessages(['code' => $left > 0
                ? "کد واردشده نامعتبر است؛ {$left} تلاش دیگر باقی مانده است."
                : 'تعداد تلاش‌ها بیش از حد مجاز است؛ کد جدید دریافت کنید.']);
        }

        // مصرف یک‌باره کد (جلوگیری از استفاده هم‌زمان)
        if (OtpChallenge::whereKey($challenge->id)->whereNull('consumed_at')->update(['consumed_at' => now()]) === 0) {
            return redirect()->route('login');
        }

        if ($challenge->purpose === 'reset') {
            // کد تایید شد؛ فقط اجازه‌ی تعیین رمز جدید برای همین موبایل (بدون ورود خودکار)
            $request->session()->forget('otp_challenge_id');
            $request->session()->put('password_reset', [
                'mobile' => $challenge->mobile,
                'expires_at' => now()->addMinutes(self::RESET_TTL)->timestamp,
            ]);

            return redirect()->route('password.reset');
        }

        if ($challenge->purpose === 'register') {
            $user = $this->createUser($challenge);
            if (! $user) {
                return redirect()->route('register')->withErrors(['mobile' => 'این شماره موبایل یا ایمیل قبلاً ثبت شده است.']);
            }
        } else {
            $user = User::where('mobile', $challenge->mobile)->where('is_active', true)->first();
            if (! $user) {
                return redirect()->route('login');
            }
        }

        $request->session()->forget('otp_challenge_id');
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $challenge = $this->currentChallenge($request);
        if (! $challenge) {
            return redirect()->route('login');
        }

        return $this->issueChallenge($request, $challenge->mobile, $challenge->purpose, $challenge->payload, 'default', $challenge);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    // ---------------------------------------------------------------

    private function issueChallenge(Request $request, string $mobile, string $purpose, ?array $payload, string $bag = 'default', ?OtpChallenge $previous = null): RedirectResponse
    {
        $field = $previous ? 'code' : 'mobile';

        $last = $previous ?? OtpChallenge::where('mobile', $mobile)->where('purpose', $purpose)->latest('id')->first();
        if ($last && ! $last->consumed_at && $last->resend_at->isFuture()) {
            if ($previous) {
                throw ValidationException::withMessages([$field => 'لطفاً تا پایان زمان ارسال مجدد صبر کنید.']);
            }
            // کد قبلی هنوز معتبر است؛ فقط به صفحه تایید برگرد (برای ثبت‌نام اطلاعات جدید جایگزین می‌شود)
            if ($payload !== null) {
                $last->update(['payload' => $payload]);
            }
            $request->session()->put('otp_challenge_id', $last->id);

            return redirect()->route('otp.show');
        }

        $this->ensureNotThrottled('otp-mobile:'.$mobile, 5, $field, $bag, 3600);
        $this->ensureNotThrottled('otp-ip:'.$request->ip(), 20, $field, $bag, 3600);

        $code = (string) random_int(10000, 99999);

        try {
            $this->sms->sendOtp($mobile, $code);
        } catch (Throwable $e) {
            Log::warning('OTP SMS failed: '.$e->getMessage());
            throw ValidationException::withMessages([$field => 'ارسال پیامک با خطا مواجه شد؛ چند دقیقه بعد دوباره تلاش کنید.'])->errorBag($bag);
        }

        RateLimiter::hit('otp-mobile:'.$mobile, 3600);
        RateLimiter::hit('otp-ip:'.$request->ip(), 3600);

        $previous?->update(['consumed_at' => now()]);
        $challenge = OtpChallenge::create([
            'mobile' => $mobile,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'payload' => $payload,
            'expires_at' => now()->addSeconds(self::OTP_TTL),
            'resend_at' => now()->addSeconds(self::RESEND_AFTER),
        ]);

        $request->session()->put('otp_challenge_id', $challenge->id);

        return redirect()->route('otp.show')->with('status', 'کد تایید ۵ رقمی ارسال شد.');
    }

    private function currentChallenge(Request $request): ?OtpChallenge
    {
        $id = $request->session()->get('otp_challenge_id');

        return $id ? OtpChallenge::whereKey($id)->whereNull('consumed_at')->first() : null;
    }

    /** موبایلِ تاییدشده برای تعیین رمز جدید (یا null اگر مجوز نیست/منقضی شده) */
    private function resetMobile(Request $request): ?string
    {
        $state = $request->session()->get('password_reset');
        if (! is_array($state)) {
            return null;
        }
        if (($state['expires_at'] ?? 0) < now()->timestamp) {
            $request->session()->forget('password_reset');

            return null;
        }

        return $state['mobile'] ?? null;
    }

    private function createUser(OtpChallenge $challenge): ?User
    {
        $p = $challenge->payload;

        try {
            return DB::transaction(fn () => User::create([
                'name' => $p['name'],
                'company_name' => $p['company_name'],
                'mobile' => $challenge->mobile,
                'mobile_verified_at' => now(),
                'email' => $p['email'],
                'password' => $p['password'], // از قبل هش شده است
            ]));
        } catch (QueryException) {
            return null;
        }
    }

    private function ensureNotThrottled(string $key, int $max, string $field, string $bag = 'default', int $decay = 900): void
    {
        if (RateLimiter::tooManyAttempts($key, $max)) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
            throw ValidationException::withMessages([$field => "تعداد درخواست‌ها زیاد است؛ {$minutes} دقیقه دیگر تلاش کنید."])->errorBag($bag);
        }
    }

    private function normalizeMobile(mixed $value): string
    {
        $m = preg_replace('/\D/', '', $this->latinDigits((string) $value));
        if (str_starts_with($m, '0098')) {
            $m = '0'.substr($m, 4);
        } elseif (str_starts_with($m, '98') && strlen($m) === 12) {
            $m = '0'.substr($m, 2);
        } elseif (strlen($m) === 10 && str_starts_with($m, '9')) {
            $m = '0'.$m;
        }

        return $m;
    }

    private function latinDigits(string $s): string
    {
        return strtr($s, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }

    private function messages(): array
    {
        return [
            'mobile.required' => 'شماره موبایل را وارد کنید.',
            'mobile.regex' => 'شماره موبایل باید ۱۱ رقم و با ۰۹ شروع شود.',
            'mobile.unique' => 'این شماره موبایل قبلاً ثبت شده است؛ وارد حساب شوید.',
            'password.required' => 'رمز عبور را وارد کنید.',
            'password.confirmed' => 'رمز عبور و تکرار آن یکسان نیستند.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
            'password.letters' => 'رمز عبور باید شامل حروف باشد.',
            'password.numbers' => 'رمز عبور باید شامل عدد باشد.',
            'name.required' => 'نام و نام خانوادگی را وارد کنید.',
            'email.email' => 'ایمیل معتبر نیست.',
            'email.unique' => 'این ایمیل قبلاً ثبت شده است.',
            'terms.accepted' => 'پذیرش شرایط و قوانین الزامی است.',
        ];
    }
}

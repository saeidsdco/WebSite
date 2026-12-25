<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Jobs\SendTicketSmsNotification;
use App\Models\Product;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** تیکت‌های پشتیبانی در پنل کاربر (مشاهده، ثبت جدید، پاسخ، بستن و دانلود امن پیوست). */
class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tickets = $user->tickets()->with('product')->orderByDesc('last_message_at')->orderByDesc('id')->get();
        $active = $tickets->firstWhere('id', (int) $request->query('ticket')) ?? $tickets->first();
        $active?->load('messages.user');

        $products = $user->activeProducts();
        if ($products->isEmpty()) {
            $products = $tickets->pluck('product')->filter()->unique('id')->sortBy('name')->values();
        }

        return view('panel.tickets.index', [
            'tickets' => $tickets,
            'active' => $active,
            'products' => $products,
            'counts' => $tickets->countBy('status'),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $products = $user->activeProducts();
        if ($products->isEmpty() && $user->isAdmin()) {
            $products = Product::orderBy('name')->get();
        }

        return view('panel.tickets.create', [
            'products' => $products,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $activeProducts = $user->activeProducts();
        if ($activeProducts->isEmpty() && $user->isAdmin()) {
            $activeProducts = Product::orderBy('name')->get();
        }

        $productRules = match (true) {
            $activeProducts->count() === 1 => ['nullable'],
            $activeProducts->count() > 1 => ['required', 'integer', Rule::in($activeProducts->pluck('id')->all())],
            default => ['nullable', 'integer', 'exists:products,id'],
        };

        $data = $request->validate([
            'product_id' => $productRules,
            'subject' => ['required', 'string', 'max:200'],
            'priority' => ['nullable', Rule::in(array_keys(Ticket::PRIORITIES))],
            'body' => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:'.TicketMessage::MAX_KB],
        ], [
            'product_id.required' => 'نرم‌افزار مربوط به تیکت را انتخاب کنید.',
            'product_id.in' => 'نرم‌افزار انتخاب‌شده در محصولات شما نیست.',
            'subject.required' => 'عنوان تیکت را وارد کنید.',
            'subject.max' => 'عنوان تیکت حداکثر ۲۰۰ کاراکتر باشد.',
            'body.required' => 'شرح درخواست را بنویسید.',
            'body.max' => 'شرح درخواست حداکثر ۵۰۰۰ کاراکتر باشد.',
            'attachment.max' => 'حجم فایل پیوست حداکثر ۱۰ مگابایت می‌تواند باشد.',
        ]);

        // اگر کاربر دقیقاً یک محصول دارد، انتخاب محصول مخفی است و خودکار همان محصول ثبت می‌شود
        $productId = $activeProducts->count() === 1
            ? $activeProducts->first()->id
            : ($data['product_id'] ?? null);

        $ticket = $user->tickets()->create([
            'product_id' => $productId,
            'subject' => trim($data['subject']),
            'priority' => $data['priority'] ?? 'normal',
            'status' => 'waiting',
            'last_message_at' => now(),
        ]);

        $attachment = $request->hasFile('attachment')
            ? TicketMessage::storeAttachment($request->file('attachment'))
            : [];

        $ticket->messages()->create([
            'user_id' => $user->id,
            'is_staff' => false,
            'body' => trim($data['body']),
        ] + $attachment);

        SendTicketSmsNotification::dispatch($ticket->id, 'created');

        return redirect()->route('panel.tickets.index', ['ticket' => $ticket->id])
            ->with('status', "تیکت {$ticket->number} با موفقیت ثبت شد.");
    }

    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);

        if ($ticket->status === 'closed') {
            return redirect()->route('panel.tickets.index', ['ticket' => $ticket->id])
                ->withErrors(['body' => 'این تیکت بسته شده است و امکان ارسال پاسخ جدید ندارد.']);
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:'.TicketMessage::MAX_KB],
        ], [
            'body.required' => 'متن پاسخ را بنویسید.',
            'body.max' => 'متن پاسخ حداکثر ۵۰۰۰ کاراکتر باشد.',
            'attachment.max' => 'حجم فایل پیوست حداکثر ۱۰ مگابایت می‌تواند باشد.',
        ]);

        $attachment = $request->hasFile('attachment')
            ? TicketMessage::storeAttachment($request->file('attachment'))
            : [];

        $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'is_staff' => false,
            'body' => trim($data['body']),
        ] + $attachment);

        $ticket->update(['status' => 'waiting', 'last_message_at' => now()]);
        SendTicketSmsNotification::dispatch($ticket->id, 'customer_reply', $ticket->status_label);

        return redirect()->route('panel.tickets.index', ['ticket' => $ticket->id])
            ->with('status', "پاسخ شما برای تیکت {$ticket->number} ارسال شد.");
    }

    public function close(Request $request, Ticket $ticket): RedirectResponse
    {
        abort_unless($ticket->user_id === $request->user()->id, 403);

        $ticket->update(['status' => 'closed']);
        SendTicketSmsNotification::dispatch($ticket->id, 'closed');

        return redirect()->route('panel.tickets.index', ['ticket' => $ticket->id])
            ->with('status', "تیکت {$ticket->number} بسته شد.");
    }

    /** دانلود امن پیوست پیام تیکت (فقط صاحب تیکت یا مدیر). */
    public function attachment(Request $request, TicketMessage $message): StreamedResponse
    {
        $message->loadMissing('ticket');
        abort_unless(
            $request->user()->isStaff() || $message->ticket?->user_id === $request->user()->id,
            403
        );
        abort_unless(
            $message->attachment_path && Storage::disk(TicketMessage::DISK)->exists($message->attachment_path),
            404
        );

        return Storage::disk(TicketMessage::DISK)->download(
            $message->attachment_path,
            $message->attachment_name ?: 'attachment',
            ['X-Content-Type-Options' => 'nosniff']
        );
    }
}

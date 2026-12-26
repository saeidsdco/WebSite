<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendTicketSmsNotification;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\TicketTemplate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** پاسخگویی به تیکت‌ها (فقط Gate admin؛ در routes با middleware can:admin). */
class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $tickets = Ticket::with(['user.userProducts', 'product', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.tickets.index', [
            'tickets' => $tickets,
            'counts' => $tickets->countBy('status'),
        ]);
    }

    public function show(Ticket $ticket): View
    {
        $ticket->load(['user', 'product', 'messages.user']);

        return view('admin.tickets.show', [
            'ticket' => $ticket,
            'templates' => TicketTemplate::orderBy('subject')->get(),
        ]);
    }

    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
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

        $ticket->messages()->create(['user_id' => $request->user()->id, 'is_staff' => true, 'body' => trim($data['body'])] + $attachment);
        $ticket->update(['last_message_at' => now()] + ($request->boolean('mark_answered') ? ['status' => 'answered'] : []));
        SendTicketSmsNotification::dispatch($ticket->id, 'staff_reply', $ticket->status_label);

        return redirect()->route('admin.tickets.show', $ticket)->with('status', "پاسخ تیکت {$ticket->number} ارسال شد.");
    }

    public function status(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Ticket::STATUSES))]]);
        $previousStatus = $ticket->status;
        $ticket->update(['status' => $data['status']]);
        if ($previousStatus !== $ticket->status) {
            SendTicketSmsNotification::dispatch($ticket->id, 'status', $ticket->status_label);
        }

        return redirect()->route('admin.tickets.show', $ticket)->with('status', "وضعیت تیکت {$ticket->number} به «{$ticket->status_label}» تغییر کرد.");
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TicketTemplate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** مدیریت پاسخ‌های آماده‌ی بخش پشتیبانی تیکت‌ها. */
class TicketTemplateController extends Controller
{
    public function index(): View
    {
        return view('admin.tickets.templates', [
            'templates' => TicketTemplate::orderBy('subject')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $template = TicketTemplate::create($data);

        return redirect()->route('admin.tickets.templates.index')
            ->with('status', "متن آماده‌ی «{$template->subject}» اضافه شد.");
    }

    public function update(Request $request, TicketTemplate $ticketTemplate): RedirectResponse
    {
        $data = $this->validated($request, $ticketTemplate);
        $ticketTemplate->update($data);

        return redirect()->route('admin.tickets.templates.index')
            ->with('status', "متن آماده‌ی «{$ticketTemplate->subject}» ویرایش شد.");
    }

    public function destroy(TicketTemplate $ticketTemplate): RedirectResponse
    {
        $subject = $ticketTemplate->subject;
        $ticketTemplate->delete();

        return redirect()->route('admin.tickets.templates.index')
            ->with('status', "متن آماده‌ی «{$subject}» حذف شد.");
    }

    /** @return array{subject: string, template_text: string} */
    private function validated(Request $request, ?TicketTemplate $ticketTemplate = null): array
    {
        $request->merge([
            'subject' => trim((string) $request->input('subject')),
            'template_text' => trim((string) $request->input('template_text')),
        ]);

        $subjectRules = ['required', 'string', 'max:150'];
        $uniqueSubject = Rule::unique('ticket_templates', 'subject');
        if ($ticketTemplate) {
            $uniqueSubject->ignore($ticketTemplate->id);
        }
        $subjectRules[] = $uniqueSubject;

        return $request->validate([
            'subject' => $subjectRules,
            'template_text' => ['required', 'string', 'max:10000'],
        ], [
            'subject.required' => 'موضوع متن آماده را وارد کنید.',
            'subject.max' => 'موضوع حداکثر ۱۵۰ کاراکتر باشد.',
            'subject.unique' => 'متن آماده‌ای با این موضوع قبلاً ثبت شده است.',
            'template_text.required' => 'متن آماده را وارد کنید.',
            'template_text.max' => 'متن آماده حداکثر ۱۰٬۰۰۰ کاراکتر باشد.',
        ]);
    }
}

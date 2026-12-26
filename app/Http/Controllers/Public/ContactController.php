<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use AGC\Infrastructure\Persistence\Eloquent\Models\ContactMessage;
use AGC\Infrastructure\Persistence\Eloquent\Models\SiteSetting;
use App\Http\Controllers\Controller;
use App\Mail\ContactFormMail;
use App\Support\LocalizedUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

final class ContactController extends Controller
{
    public function index(): View
    {
        $settings = SiteSetting::get('contact_settings', []);
        $locale = app()->getLocale();

        $contact = [
            'title' => $settings['title'][$locale] ?? __('messages.contact.title'),
            'subtitle' => $settings['subtitle'][$locale] ?? __('messages.contact.subtitle'),
            'address' => $settings['address'] ?? __('messages.contact.address'),
            'phone' => $settings['phone'] ?? __('messages.contact.phone_value'),
            'email' => $settings['email_public'] ?? __('messages.contact.email_value'),
            'hours' => $settings['hours'][$locale] ?? __('messages.contact.hours_value'),
        ];

        return view('public.contact.index', compact('contact'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:2000'],
            'privacy' => ['accepted'],
        ]);

        $settings = SiteSetting::get('contact_settings', []);
        $raw = $settings['contact_destination_email'] ?? config('mail.from.address');
        $destinations = collect(explode(',', (string) $raw))
            ->map(fn (string $e) => trim($e))
            ->filter(fn (string $e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->values()
            ->all();

        if (empty($destinations)) {
            $destinations = [(string) config('mail.from.address', 'info@agcassessors.com')];
        }

        // The panel and the email back each other up: one of them is enough.
        $stored = rescue(static fn () => ContactMessage::create(Arr::except($data, 'privacy')));
        $emailed = rescue(static function () use ($destinations, $data): bool {
            Mail::to($destinations)->send(new ContactFormMail($data));

            return true;
        }, false);

        if ($stored !== null && $emailed) {
            rescue(static fn () => $stored->update(['email_sent' => true]));
        }

        if ($stored === null && ! $emailed) {
            return redirect()->to(LocalizedUrl::to('/contacte'))->with('error', __('messages.contact.email_failed'))->withInput();
        }

        return redirect()->to(LocalizedUrl::to('/contacte'))->with('success', true);
    }
}

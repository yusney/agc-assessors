<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use AGC\Infrastructure\Persistence\Eloquent\Models\NewsletterSubscriberModel;
use App\Http\Controllers\Controller;
use App\Mail\NewsletterUnsubscribeMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

final class NewsletterController extends Controller
{
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'newsletter_privacy' => ['accepted'],
        ]);

        $subscriber = NewsletterSubscriberModel::firstOrCreate(
            ['email' => $data['email']],
            [
                'is_active' => true,
                'subscribed_at' => now(),
            ],
        );

        // If previously unsubscribed, resubscribe
        if (! $subscriber->is_active) {
            $subscriber->subscribe();
        }

        if ($request->ajax() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json(['success' => true]);
        }

        return redirect()->back()->with('newsletter_success', true);
    }

    public function unsubscribeForm(): View
    {
        return view('public.newsletter.unsubscribe-form');
    }

    /**
     * Anyone can type any address here, so only its owner can confirm.
     */
    public function unsubscribeByForm(Request $request): View
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $subscriber = NewsletterSubscriberModel::where('email', $data['email'])->where('is_active', true)->first();

        $mailLimit = 'unsubscribe-mail:'.$subscriber?->getKey();

        if ($subscriber !== null && RateLimiter::attempt($mailLimit, 1, static fn (): bool => true, 600)) {
            $mail = new NewsletterUnsubscribeMail($subscriber, app()->getLocale());

            // Sent after the response so that neither a failure nor the time it
            // takes reveals who is subscribed.
            defer(static fn () => rescue(
                static fn () => Mail::to($subscriber->email)->send($mail),
                static fn () => RateLimiter::clear($mailLimit),
            ));
        }

        return view('public.newsletter.unsubscribe-message', [
            'title' => __('messages.newsletter.unsubscribe_requested_title'),
            'message' => __('messages.newsletter.unsubscribe_requested_message'),
        ]);
    }

    /**
     * Only asks for confirmation: mail scanners open every link they receive.
     */
    public function confirmUnsubscribe(Request $request, string $subscriber): View
    {
        NewsletterSubscriberModel::findOrFail($subscriber);

        return view('public.newsletter.unsubscribe-message', [
            'title' => __('messages.newsletter.unsubscribe_form_title'),
            'message' => __('messages.newsletter.unsubscribe_confirm_message'),
            'confirmAction' => $request->getRequestUri(),
        ]);
    }

    public function unsubscribe(string $subscriber): View
    {
        $model = NewsletterSubscriberModel::findOrFail($subscriber);

        if ($model->is_active) {
            $model->unsubscribe();
        }

        return view('public.newsletter.unsubscribe');
    }
}

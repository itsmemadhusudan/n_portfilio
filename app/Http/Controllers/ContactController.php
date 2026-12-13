<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactMessageConfirmation;
use App\Mail\ContactMessageReceived;
use App\Services\MailjetMailer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

class ContactController extends Controller
{
    public function store(ContactRequest $request, MailjetMailer $mailjet): JsonResponse|RedirectResponse
    {
        $data = $request->validated();
        $subject = filled($data['subject'] ?? null)
            ? $data['subject']
            : 'New message from '.$data['name'];

        // Always deliver the filled form data to this inbox.
        $ownerEmail = 'timmadh@gmail.com';
        $visitorEmail = $data['email'];
        $wantsJson = $request->expectsJson() || $request->ajax();

        dispatch(function () use ($mailjet, $data, $subject, $ownerEmail, $visitorEmail): void {
            try {
                $ownerMail = new ContactMessageReceived(
                    senderName: $data['name'],
                    senderEmail: $visitorEmail,
                    subjectLine: $subject,
                    bodyMessage: $data['message'],
                );

                $confirmMail = new ContactMessageConfirmation(
                    senderName: $data['name'],
                    subjectLine: $subject,
                    bodyMessage: $data['message'],
                );

                $mailjet->sendMessages([
                    $mailjet->message(
                        to: ['email' => $ownerEmail, 'name' => 'Madhusudan Timalsina'],
                        subject: 'New portfolio contact from '.$data['name'].' — '.$subject,
                        html: $ownerMail->render(),
                        replyTo: ['email' => $visitorEmail, 'name' => $data['name']],
                    ),
                    $mailjet->message(
                        to: ['email' => $visitorEmail, 'name' => $data['name']],
                        subject: $confirmMail->envelope()->subject ?? 'Thanks for reaching out | Madhusudan Timalsina',
                        html: $confirmMail->render(),
                        replyTo: ['email' => $ownerEmail, 'name' => 'Madhusudan Timalsina'],
                    ),
                ]);

                Log::info('Contact form mail sent via Mailjet', [
                    'to_owner' => $ownerEmail,
                    'to_visitor' => $visitorEmail,
                    'subject' => $subject,
                ]);
            } catch (Throwable $e) {
                Log::error('Contact form mail failed', [
                    'error' => $e->getMessage(),
                ]);
            }
        })->afterResponse();

        if ($wantsJson) {
            return response()->json([
                'ok' => true,
                'message' => config('portfolio.contact.form_success'),
            ]);
        }

        return redirect()
            ->route('contact')
            ->with('contact_success', config('portfolio.contact.form_success'))
            ->withFragment('contact-form');
    }
}

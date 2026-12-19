<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\GenericMessageMail;
use App\Mail\GenericTestMessageMail;
use App\Models\AuditLog;
use App\Models\Contact;
use App\Models\Message;
use App\Models\Subscription;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class MessagesController extends Controller
{
    public function __construct(private AuditLogService $auditLogService)
    {
    }

    public function index()
    {
        $messageLogCount = AuditLog::whereIn('model_type', [Message::class, Subscription::class])->count();

        $metricCards = [
            ['title' => Message::count(), 'subtitle' => 'Total Message Templates', 'bgColor' => 'bg-green-600', 'svgIcon' => '<i class="fi fi-tr-envelopes text-white"></i>', 'routeName' => 'admin.messages.templates.index'],
            ['title' => Subscription::count(), 'subtitle' => 'Total Subscription Lists', 'bgColor' => 'bg-green-600', 'svgIcon' => '<i class="fi fi-tr-address-book text-white"></i>', 'routeName' => 'admin.messages.subscriptions.index'],
            ['title' => $messageLogCount, 'subtitle' => 'Messages Logs', 'bgColor' => 'bg-green-600', 'svgIcon' => '<i class="fi fi-tr-newsletter-subscribe text-white"></i>', 'routeName' => 'admin.messages.logs.index'],
        ];

        return view('admin.messages.index', compact('metricCards'));
    }

    public function templates()
    {
        $messages = Message::latest()->get();

        return view('admin.messages.templates.index', compact('messages'));
    }

    public function create()
    {
        return view('admin.messages.templates.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title'   => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'body'    => 'required|string',
        ]);

        // Unique slug: "title", "title-2", "title-3", ...
        $base = Str::slug($request->title) ?: 'message';
        $slug = $base;
        $i = 1;
        while (Message::where('slug', $slug)->exists()) {
            $slug = $base . '-' . (++$i);
        }

        $message = Message::create([
            'title'   => $request->title,
            'slug'    => $slug,
            'subject' => $request->subject,
            'body'    => $request->body,
        ]);

        $this->auditLogService->log(
            action: 'create',
            model: $message,
            data: ['new' => $message->toArray()],
            description: 'Created a new message template'
        );

        return redirect()->route('admin.messages.templates.index')
            ->with('success', 'Message template created successfully.');
    }

    public function preview(Message $message)
    {
        $subscriptions = Subscription::withCount('contacts')->orderBy('title')->get();

        return view('admin.messages.templates.preview', compact('message', 'subscriptions'));
    }

    public function send(Request $request, Message $message)
    {
        $validated = $request->validate([
            'send_mode'       => 'required|in:subscription,custom',
            'subscription_id' => 'required_if:send_mode,subscription|nullable|exists:subscriptions,id',
            'recipient_type'  => 'required_if:send_mode,custom|nullable|in:all,individual',
            'users'           => 'required_if:recipient_type,individual|nullable|array',
            'users.*'         => 'exists:contacts,id',
        ]);

        try {
            if ($validated['send_mode'] === 'subscription') {
                $subscription = Subscription::findOrFail($validated['subscription_id']);
                $contacts = $subscription->contacts()->get();
                $details = ['send_mode' => 'subscription', 'subscription' => $subscription->only(['id', 'title'])];
            } else {
                $contacts = $validated['recipient_type'] === 'all'
                    ? Contact::whereNotNull('email_verified_at')->get()
                    : Contact::whereIn('id', $validated['users'] ?? [])->get();
                $details = ['send_mode' => 'custom', 'recipient_type' => $validated['recipient_type']];
            }

            if ($contacts->isEmpty()) {
                return back()->with('error', 'No contacts found for the selected recipients.');
            }

            $failed = [];
            foreach ($contacts as $contact) {
                try {
                    Mail::to($contact->email)->send(new GenericMessageMail($message, $contact));
                } catch (\Throwable $e) {
                    // One bad address must not abort the whole campaign.
                    $failed[] = $contact->email;
                    Log::warning('Message delivery failed', ['email' => $contact->email, 'error' => $e->getMessage()]);
                }
            }

            $sent = $contacts->count() - count($failed);

            $this->auditLogService->log(
                action: 'send_message',
                model: $message,
                data: ['new' => $details + [
                    'recipients'      => $contacts->pluck('email')->diff($failed)->values()->all(),
                    'failed'          => $failed,
                    'message_id'      => $message->id,
                    'message_subject' => $message->subject,
                ]],
                description: 'Message sent'
            );

            if ($failed) {
                return back()->with('warning', "Sent to {$sent} contacts. " . count($failed) . ' failed (see logs).');
            }

            return back()->with('success', "Message sent successfully to {$sent} contacts.");
        } catch (\Throwable $e) {
            Log::error('Message send error: ' . $e->getMessage(), ['message_id' => $message->id]);

            return back()->with('error', 'Something went wrong while sending the message.');
        }
    }

    public function countRecipients(Request $request)
    {
        if ($request->input('type') === 'recipient_type' && $request->input('recipient_type') === 'all') {
            return response()->json(['count' => Contact::whereNotNull('email_verified_at')->count()]);
        }

        return response()->json(['count' => 0]);
    }

    public function test(Message $message, Request $request)
    {
        $request->validate(['test_email' => 'required|email']);

        try {
            Mail::to($request->input('test_email'))->send(new GenericTestMessageMail($message));
        } catch (\Throwable $e) {
            Log::error('Test message failed: ' . $e->getMessage());

            return back()->with('error', 'Could not send the test message. Check the mail settings.');
        }

        return back()->with('success', 'Test message sent!');
    }
}

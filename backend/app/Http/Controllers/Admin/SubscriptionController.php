<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\VerifySubscriptionEmail;
use App\Models\Contact;
use App\Models\Subscription;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SubscriptionController extends Controller
{
    public function __construct(private AuditLogService $auditLogService)
    {
    }

    // ------------------------------------------------------------------
    // Admin screens
    // ------------------------------------------------------------------

    public function subscriptions()
    {
        $subscriptions = Subscription::withCount('contacts')->paginate(10);

        return view('admin.messages.subscriptions.index', compact('subscriptions'));
    }

    public function create()
    {
        return view('admin.messages.subscriptions.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'required|string|max:255',
        ]);

        $subscription = Subscription::create($validated);

        $this->auditLogService->log(
            'create_subscription',
            $subscription,
            ['old' => [], 'new' => $subscription->toArray()],
            'Subscription list created'
        );

        return redirect()->route('admin.messages.subscriptions.edit', $subscription->id)
            ->with('success', 'Subscription list created successfully!');
    }

    public function edit(Request $request, $id)
    {
        $subscription = Subscription::findOrFail($id);
        $contacts = $subscription->contacts()->paginate(25);

        return view('admin.messages.subscriptions.edit', compact('subscription', 'contacts'));
    }

    public function update(Request $request, $id)
    {
        // Contacts join a list themselves (website form); admins only edit the details.
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'required|string|max:500',
        ]);

        $subscription = Subscription::findOrFail($id);
        $oldData = $subscription->toArray();

        $subscription->update($validated);

        $this->auditLogService->log(
            'update_subscription',
            $subscription,
            ['old' => $oldData, 'new' => $subscription->fresh()->toArray()],
            'Subscription list updated'
        );

        return redirect()
            ->route('admin.messages.subscriptions.index')
            ->with('success', 'Subscription list updated successfully.');
    }

    // ------------------------------------------------------------------
    // Contact lookups (admin JSON)
    // ------------------------------------------------------------------

    private function contactQuery(Request $request)
    {
        $query = Contact::query();

        if ($request->filled(['start_date', 'end_date'])) {
            $query->whereBetween('created_at', [
                Carbon::parse($request->input('start_date'))->startOfDay(),
                Carbon::parse($request->input('end_date'))->endOfDay(),
            ]);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    private function contactRow(Contact $contact): array
    {
        return [
            'user_id'    => $contact->id,
            'full_name'  => $contact->full_name,
            'email'      => $contact->email,
            'created_at' => $contact->created_at,
        ];
    }

    public function fetchContacts(Request $request)
    {
        $offset = max(0, (int) $request->get('offset', 0));
        $limit  = max(1, min((int) $request->get('limit', 100), 100));

        $records = $this->contactQuery($request)
            ->orderBy('id')
            ->offset($offset)
            ->limit($limit)
            ->get()
            ->map(fn (Contact $c) => $this->contactRow($c));

        return response()->json($records);
    }

    public function fetchAll(Request $request)
    {
        $records = $this->contactQuery($request)
            ->orderBy('first_name')
            ->get()
            ->map(fn (Contact $c) => $this->contactRow($c));

        return response()->json($records);
    }

    // Total count + last updated timestamp
    public function meta(Request $request)
    {
        $query = $this->contactQuery($request);

        $lastUpdated = (clone $query)->max('updated_at');

        return response()->json([
            'total'        => (clone $query)->count(),
            'last_updated' => $lastUpdated ? Carbon::parse($lastUpdated)->toIso8601String() : null,
        ]);
    }

    // ------------------------------------------------------------------
    // Public endpoints
    // ------------------------------------------------------------------

    public function subscribe(Request $request, Subscription $subscription): JsonResponse
    {
        $validated = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        try {
            // "Ada" -> first "Ada", last "" (last_name is NOT NULL in the database)
            [$firstName, $lastName] = array_pad(
                preg_split('/\s+/', trim($validated['name']), 2),
                2,
                ''
            );

            $contact = Contact::firstOrCreate(
                ['email' => Str::lower(trim($validated['email']))],
                ['first_name' => $firstName, 'last_name' => $lastName]
            );

            if ($contact->email_verified_at) {
                $subscription->contacts()->syncWithoutDetaching([$contact->id]);

                return response()->json(['message' => 'Subscribed successfully.'], Response::HTTP_CREATED);
            }

            $token = (string) Str::uuid();

            Cache::put(
                "subscription_verify:{$token}",
                ['subscription_id' => $subscription->id, 'contact_id' => $contact->id],
                now()->addHours(24)
            );

            Mail::to($contact->email)->send(new VerifySubscriptionEmail($token, $subscription));

            return response()->json([
                'message' => 'Verification email sent. Please confirm to complete your subscription.',
            ], Response::HTTP_ACCEPTED);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'Subscription failed. Please try again later.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Link from the confirmation e-mail. Lands the visitor on the website.
     */
    public function verify(string $token)
    {
        $cacheKey = "subscription_verify:{$token}";
        $data = Cache::get($cacheKey);
        $landing = config('app.frontend_url') . '/subscription/confirmed';

        if (! $data) {
            return redirect()->away($landing . '?status=invalid');
        }

        try {
            DB::transaction(function () use ($data) {
                $contact = Contact::findOrFail($data['contact_id']);
                $subscription = Subscription::findOrFail($data['subscription_id']);

                $contact->update(['email_verified_at' => now()]);
                $subscription->contacts()->syncWithoutDetaching([$contact->id]);
            });

            Cache::forget($cacheKey);

            return redirect()->away($landing . '?status=ok');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->away($landing . '?status=error');
        }
    }

    /**
     * Only reachable through a signed URL (route middleware "signed"), e.g.
     * URL::signedRoute('api.subscriptions.unsubscribe', ['subscription' => $id, 'contact_id' => $cid]).
     */
    public function unsubscribe(Request $request, Subscription $subscription)
    {
        $contactId = (int) $request->query('contact_id');
        $landing = config('app.frontend_url') . '/subscription/confirmed';

        try {
            $subscription->contacts()->detach($contactId);
        } catch (\Throwable $e) {
            Log::error('Unsubscribe failed', ['error' => $e->getMessage()]);

            return redirect()->away($landing . '?status=error');
        }

        return redirect()->away($landing . '?status=unsubscribed');
    }
}

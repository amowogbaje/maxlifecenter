@extends('admin.layouts.app')

@section('content')
<div class="p-4 lg:p-[32px] space-y-6 lg:space-y-8">
    <div class="flex flex-col">
        <h1 class="text-xl lg:text-2xl font-bold text-foreground">Hi, {{ auth('admin')->user()->full_name }}</h1>
        <p class="text-sm lg:text-base font-bold">
            <span class="text-muted-foreground">Contacts who subscribed through the website</span>
            <span class="text-foreground"> · {{ date('M d, Y') }}</span>
        </p>
    </div>

    <div class="space-y-4">
        <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4">
            <h2 class="text-xl lg:text-2xl font-bold text-foreground">
                Contacts <span class="text-sm font-normal text-muted-foreground">({{ $users->total() }})</span>
            </h2>

            <form method="GET" action="{{ route('admin.users') }}" class="w-full lg:w-auto">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or email"
                       class="w-full lg:w-[412px] h-12 px-4 bg-white rounded-xl shadow-sm border border-gray-200 text-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </form>
        </div>

        <div class="space-y-3">
            @forelse($users as $contact)
                <div class="bg-white rounded-[24px] shadow-sm p-4 lg:p-5 border">
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                        <div class="min-w-0">
                            <span class="block text-sm text-text-light">Name</span>
                            <span class="block font-bold text-text-dark truncate" title="{{ $contact->full_name }}">{{ $contact->full_name }}</span>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-sm text-text-light">Email</span>
                            <span class="block text-text-dark truncate" title="{{ $contact->email }}">{{ $contact->email }}</span>
                        </div>
                        <div>
                            <span class="block text-sm text-text-light">Status</span>
                            @if($contact->email_verified_at)
                                <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-700">Verified</span>
                            @else
                                <span class="inline-block px-2 py-0.5 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">Unverified</span>
                            @endif
                            <span class="text-xs text-gray-500 ml-2">{{ $contact->subscriptions_count }} list(s)</span>
                        </div>
                        <div>
                            <span class="block text-sm text-text-light">Joined</span>
                            <span class="block text-text-dark">{{ $contact->created_at?->format('M d, Y') }}</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-12 text-gray-500">No contacts found.</div>
            @endforelse
        </div>

        <div>{{ $users->links() }}</div>
    </div>
</div>
@endsection

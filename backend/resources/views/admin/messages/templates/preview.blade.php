@extends('admin.layouts.app')

@section('content')
<div class="max-w-4xl mx-auto py-10 px-4">
    
    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
        <h1 class="text-3xl font-bold text-gray-800">Preview Message</h1>
        <a href="{{ route('admin.messages.templates.index') }}" 
           class="flex items-center gap-1 text-blue-600 hover:text-blue-800 text-sm font-medium transition">
            <svg xmlns="http://www.w3.org/2000/svg" 
                 class="w-4 h-4" fill="none" viewBox="0 0 24 24" 
                 stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
            </svg>
            Back to Messages
        </a>
    </div>

    <!-- Message Preview -->
    <div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 bg-gray-50 border-b">
            <h2 class="text-xl font-semibold text-gray-800">{{ $message->subject ?? '(No Subject)' }}</h2>
        </div>
        <div class="px-6 py-6 text-gray-700 leading-relaxed whitespace-pre-line">
            {!! nl2br(e($message->body ?? 'No message content available.')) !!}
        </div>
    </div>

    <!-- Message Sending Section -->
    <div x-data="messageTabs()" id="messageTabsRoot" class="mt-10 bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-6">

        <!-- Tabs -->
        <div class="flex flex-wrap gap-2">
            <button type="button"
                    @click="tab='subscription'"
                    :class="tab==='subscription' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700'"
                    class="px-4 py-2 rounded-lg font-medium transition">Subscription List</button>

            <button type="button"
                    @click="tab='custom'"
                    :class="tab==='custom' ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-700'"
                    class="px-4 py-2 rounded-lg font-medium transition">Recipients</button>
        </div>

        <!-- Send Message Form -->
        <form method="POST" action="{{ route('admin.messages.templates.send', $message) }}" class="space-y-5">
            @csrf
            <input type="hidden" name="send_mode" x-bind:value="tab">

            {{-- Subscription list --}}
            <div x-show="tab === 'subscription'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 mb-1">Send Message To</label>
                <select name="subscription_id" :disabled="tab !== 'subscription'" class="w-full rounded-lg border-gray-300 shadow-sm p-3">
                    <option value="">-- Select Subscription List --</option>
                    @foreach($subscriptions as $list)
                        <option value="{{ $list->id }}" @selected(old('subscription_id') == $list->id)>{{ $list->title }} ({{ $list->contact_count }})</option>
                    @endforeach
                </select>
            </div>

            {{-- Recipient type --}}
            <div x-show="tab === 'custom'" x-cloak>
                <label class="block text-sm font-medium text-gray-700 mb-1">Recipient Type</label>
                <select name="recipient_type" x-model="recipientType" @change="fetchCount()" :disabled="tab !== 'custom'"
                        class="w-full rounded-lg border-gray-300 shadow-sm p-3">
                    <option value="">-- Select Recipient Type --</option>
                    <option value="all">All verified contacts</option>
                    <option value="individual">Individual contacts</option>
                </select>

                <p class="text-sm text-gray-600 mt-2"
                   x-show="recipientCount > 0"
                   x-text="`👥 ${recipientCount} contact${recipientCount > 1 ? 's' : ''} selected`"></p>

                <div x-show="recipientType === 'individual'" x-cloak class="mt-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Contacts</label>
                    <select name="users[]" id="users" multiple class="w-full rounded-lg border-gray-300 shadow-sm p-3"></select>
                </div>
            </div>

            <button type="submit"
                    class="bg-green-600 hover:bg-green-700 text-white px-5 py-2.5 rounded-lg shadow font-medium transition">
                🚀 Send Message
            </button>
        </form>

        <!-- Divider -->
        <div class="flex items-center space-x-2 text-gray-400">
            <div class="flex-1 h-px bg-gray-200"></div>
            <span class="text-xs">OR</span>
            <div class="flex-1 h-px bg-gray-200"></div>
        </div>

        <!-- Test Message Form -->
        <form method="POST" action="{{ route('admin.messages.templates.test', $message) }}" class="space-y-4">
            @csrf
            <label for="test_email" class="block text-sm font-medium text-gray-700 mb-1">Test Email Address</label>
            <div class="flex rounded-lg shadow-sm overflow-hidden">
                <input type="email" id="test_email" name="test_email" value="{{ old('test_email', auth('admin')->user()->email) }}"
                       class="flex-1 border border-gray-300 px-3 py-2 text-sm focus:outline-none"
                       placeholder="Enter email" required>
                <button type="submit" 
                        class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 text-sm font-medium transition">
                    ✉️ Send Test
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('script')
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('messageTabs', () => ({
        tab: 'subscription',
        recipientType: '',
        recipientCount: 0,

        fetchCount() {
            if (this.recipientType !== 'all') {
                this.recipientCount = this.recipientType === 'individual' ? 0 : this.recipientCount;
                return;
            }

            fetch(`{{ route('admin.messages.templates.count') }}?type=recipient_type&recipient_type=all`)
                .then(res => res.json())
                .then(data => { this.recipientCount = data.count || 0; })
                .catch(() => { this.recipientCount = 0; });
        }
    }));
});

document.addEventListener('DOMContentLoaded', () => {
    const getComponent = () => {
        const el = document.querySelector('#messageTabsRoot');
        return el && el._x_dataStack ? el._x_dataStack[0] : null;
    };

    $('#users').select2({
        placeholder: 'Search and select contacts...',
        ajax: {
            url: '{!! route("admin.users.search") !!}',
            dataType: 'json',
            delay: 300,
            data: params => ({ query: params.term }),
            processResults: data => ({
                results: data.map(c => ({
                    id: c.id,
                    text: `${c.first_name} ${c.last_name} (${c.email})`.replace(/\s+/g, ' ')
                }))
            }),
            cache: true
        },
        minimumInputLength: 2
    }).on('change', function () {
        const component = getComponent();
        if (component) component.recipientCount = ($(this).val() || []).length;
    });
});
</script>
@endpush


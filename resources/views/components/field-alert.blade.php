@props(['messages'])

@if ($messages)
    <div role="alert"
        {{ $attributes->merge(['class' => 'mt-2 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700']) }}>
        <svg xmlns="http://www.w3.org/2000/svg" class="mt-0.5 h-4 w-4 shrink-0 text-red-500" fill="none"
            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round"
                d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
        </svg>
        <div class="space-y-0.5 font-medium">
            @foreach ((array) $messages as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    </div>
@endif

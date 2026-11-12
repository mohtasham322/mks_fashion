{{-- Floating WhatsApp chat button (bottom right). Number + greeting: Admin → Settings → Contact details. --}}
@php
    $wa = setting('store.whatsappButton', []);
    $waUrl = ($wa['enabled'] ?? true) ? whatsapp_url(setting('store.contact.whatsapp'), $wa['message'] ?? null) : null;
@endphp
@if ($waUrl)
    <a class="wa-float" href="{{ $waUrl }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp (opens WhatsApp)">
        <svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true" focusable="false"><path fill="currentColor" d="M16.04 3C9.4 3 4 8.36 4 14.97c0 2.11.56 4.17 1.62 5.99L4 29l8.25-1.6a12.1 12.1 0 0 0 3.79.6C22.67 28 28 22.64 28 16.03 28 9.42 22.67 3 16.04 3Zm0 22.86c-1.2 0-2.38-.2-3.5-.6l-.6-.2-4.9.95.98-4.73-.22-.62a9.8 9.8 0 0 1-1.5-5.69c0-5.43 4.33-9.83 9.74-9.83 5.4 0 9.78 4.4 9.78 9.83 0 5.43-4.38 10.89-9.78 10.89Zm5.36-7.36c-.29-.15-1.73-.86-2-.95-.27-.1-.47-.15-.66.15-.2.29-.76.95-.93 1.14-.17.2-.34.22-.63.07-.29-.15-1.23-.45-2.35-1.45a8.8 8.8 0 0 1-1.62-2.03c-.17-.3-.02-.45.13-.6.13-.13.29-.34.44-.51.14-.17.19-.3.29-.49.1-.2.05-.37-.03-.52-.07-.14-.66-1.6-.9-2.19-.24-.57-.48-.5-.66-.5h-.56c-.2 0-.51.08-.78.37-.27.3-1.03 1-1.03 2.45s1.05 2.84 1.2 3.04c.15.2 2.07 3.17 5.02 4.44.7.3 1.25.48 1.68.62.7.22 1.35.19 1.85.12.57-.09 1.73-.71 1.98-1.4.24-.68.24-1.27.17-1.4-.07-.12-.27-.2-.56-.34Z"/></svg>
        <span class="wa-float__label">{{ $wa['label'] ?? 'Chat with us' }}</span>
    </a>
@endif

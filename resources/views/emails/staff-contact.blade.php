@php use Illuminate\Support\Str; @endphp
<x-emails.layout :preheader="Str::limit($msg->message, 90)" :store-name="$storeName" :subject="$subject">
    <h1 style="margin:0 0 8px;font-size:20px;color:#023341;">New message from {{ $msg->name }}</h1>
    <p style="margin:0 0 8px;font-size:14px;">{{ collect([$msg->email, $msg->phone, $msg->topic, $msg->order_reference ? 're '.$msg->order_reference : null])->filter()->implode(' · ') }}</p>
    <p style="background:#faf7f1;border-radius:10px;padding:12px 14px;white-space:pre-line;">{{ $msg->message }}</p>
    <p style="font-size:13px;color:#5b6166;">Reply to this email to answer {{ strtok($msg->name, ' ') }} directly.</p>
    @include('emails.partials.button', ['href' => route('admin.messages'), 'label' => 'Open messages', 'bg' => '#023341'])
</x-emails.layout>

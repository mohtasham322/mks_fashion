<?php

namespace App\Livewire;

use App\Events\ContactMessageReceived;
use App\Models\ContactMessage;
use App\Rules\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/** Contact form (contact.html). Validation mirrors the prototype rules; messages are stored for Admin. */
class ContactForm extends Component
{
    public const TOPICS = ['Custom printing question', 'Bulk / business order', 'Existing order', 'Artwork help', 'Something else'];

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $topic = '';

    public string $order = '';

    /** Message text (named "body" so it doesn't clash with Blade's @error $message variable). */
    public string $body = '';

    public bool $sent = false;

    public string $sentName = '';

    public function mount(): void
    {
        if ($user = Auth::user()) {
            $this->name = $user->name;
            $this->email = $user->email;
            $this->phone = (string) $user->phone;
        }

        // Read ?order= here rather than as a prop: Livewire assigns props to the same-named
        // typed property before mount(), so a missing (null) or array value would throw.
        $order = request()->query('order');
        if (is_string($order) && trim($order) !== '') {
            $this->order = mb_substr(trim($order), 0, 40);
            $this->topic = 'Existing order';
        }
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', new Phone],
            'topic' => ['required', 'in:'.implode(',', self::TOPICS)],
            'order' => ['nullable', 'string', 'max:40'],
            'body' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    protected function messages(): array
    {
        return [
            'topic.in' => 'Choose a topic.',
        ];
    }

    protected function validationAttributes(): array
    {
        return ['body' => 'message'];
    }

    public function send(): void
    {
        $data = $this->validate();

        $key = 'contact:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('body', 'Too many messages — please try again in a few minutes.');

            return;
        }
        RateLimiter::hit($key, 600);

        $msg = ContactMessage::create([
            'user_id' => Auth::id(),
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?: null,
            'topic' => $data['topic'],
            'order_reference' => $data['order'] ?: null,
            'message' => $data['body'],
        ]);

        ContactMessageReceived::dispatch($msg);
        $this->sentName = strtok($data['name'], ' ') ?: $data['name'];
        $this->sent = true;
    }

    public function render()
    {
        return view('livewire.contact-form', ['topics' => self::TOPICS]);
    }
}

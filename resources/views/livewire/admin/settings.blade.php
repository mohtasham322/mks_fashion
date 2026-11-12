@php use App\Enums\Permission; use App\Enums\StaffRole; use App\Enums\StaffStatus; @endphp
<div>
    <div class="tabs" role="tablist" aria-label="Settings sections">
        <button type="button" class="tab" role="tab" id="tab-store" aria-selected="{{ $tab === 'store' ? 'true' : 'false' }}" wire:click="setTab('store')">Store</button>
        <button type="button" class="tab" role="tab" id="tab-staff" aria-selected="{{ $tab === 'staff' ? 'true' : 'false' }}" wire:click="setTab('staff')">Staff &amp; roles</button>
    </div>

    @if ($tab === 'store')
        <form wire:submit="saveStore" novalidate role="tabpanel" aria-labelledby="tab-store">
            <section class="panel">
                <div class="panel__head"><h2>Store details</h2></div>
                <div class="panel__body">
                    <div class="field-row">
                        <div class="field @error('s.storeName') is-invalid @enderror"><label class="label" for="s-name">Store name <span class="req">*</span></label><input class="input" id="s-name" wire:model="s.storeName">@error('s.storeName')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <div class="field"><label class="label" for="s-domain">Domain</label><input class="input" id="s-domain" wire:model="s.domain"></div>
                    </div>
                    <div class="field-row field-row--3">
                        <div class="field @error('s.currencyCode') is-invalid @enderror"><label class="label" for="s-cur">Currency code</label><input class="input" id="s-cur" maxlength="3" wire:model="s.currencyCode">@error('s.currencyCode')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <div class="field @error('s.currencySymbol') is-invalid @enderror"><label class="label" for="s-sym">Currency symbol</label><input class="input" id="s-sym" maxlength="4" wire:model="s.currencySymbol">@error('s.currencySymbol')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <div class="field @error('s.lowStockThreshold') is-invalid @enderror"><label class="label" for="s-low">Low stock threshold</label><input class="input" id="s-low" type="number" min="0" wire:model="s.lowStockThreshold">@error('s.lowStockThreshold')<p class="error-msg">{{ $message }}</p>@enderror</div>
                    </div>

                    <h3 class="h4 mt-3">Contact details</h3>
                    <p class="help">Shown in the footer and on the contact page. Empty fields show “to be added” on the storefront.</p>
                    <div class="field-row">
                        <div class="field @error('s.contact.phone') is-invalid @enderror"><label class="label" for="s-phone">Phone</label><input class="input" id="s-phone" type="tel" wire:model="s.contact.phone">@error('s.contact.phone')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <div class="field @error('s.contact.whatsapp') is-invalid @enderror"><label class="label" for="s-wa">WhatsApp</label><input class="input" id="s-wa" type="tel" wire:model.blur="s.contact.whatsapp" placeholder="0300 1234567">@error('s.contact.whatsapp')<p class="error-msg">{{ $message }}</p>@enderror</div>
                    </div>
                    <div class="field-row">
                        <div class="field @error('s.contact.email') is-invalid @enderror"><label class="label" for="s-email">Email</label><input class="input" id="s-email" type="email" wire:model="s.contact.email">@error('s.contact.email')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <div class="field"><label class="label" for="s-hours">Opening hours</label><input class="input" id="s-hours" wire:model="s.contact.hours"></div>
                    </div>
                    <div class="field"><label class="label" for="s-addr">Studio address</label><input class="input" id="s-addr" wire:model="s.contact.address"></div>

                    <fieldset class="card card--flat mt-2">
                        <legend class="label">Floating WhatsApp button</legend>
                        <label class="check"><input type="checkbox" wire:model.live="s.whatsappButton.enabled"><span>Show the WhatsApp chat button in the bottom-right corner of the website</span></label>
                        @if ($s['whatsappButton']['enabled'])
                            @php $waPreview = whatsapp_url($s['contact']['whatsapp'], $s['whatsappButton']['message']); @endphp
                            <div class="field-row mt-1">
                                <div class="field @error('s.whatsappButton.label') is-invalid @enderror"><label class="label" for="s-wal">Button text</label><input class="input" id="s-wal" maxlength="30" wire:model="s.whatsappButton.label"><p class="help">Shown next to the icon on larger screens.</p></div>
                                <div class="field @error('s.whatsappButton.message') is-invalid @enderror"><label class="label" for="s-wam">Pre-filled message</label><input class="input" id="s-wam" maxlength="300" wire:model.blur="s.whatsappButton.message"><p class="help">Customers can edit it before sending.</p></div>
                            </div>
                            <p class="help mb-0">
                                @if ($waPreview)
                                    Uses the WhatsApp number above. <a href="{{ $waPreview }}" target="_blank" rel="noopener">Test the link</a> (saved changes only appear on the site after “Save settings”).
                                @else
                                    <span class="error-msg">Add a WhatsApp number above — the button stays hidden until there is one.</span>
                                @endif
                            </p>
                        @endif
                    </fieldset>
                    <div class="field-row field-row--3">
                        @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok'] as $k => $l)
                            <div class="field @error('s.social.'.$k) is-invalid @enderror"><label class="label" for="s-so-{{ $k }}">{{ $l }} URL</label><input class="input" id="s-so-{{ $k }}" type="url" wire:model="s.social.{{ $k }}" placeholder="https://">@error('s.social.'.$k)<p class="error-msg">{{ $message }}</p>@enderror</div>
                        @endforeach
                    </div>

                    <h3 class="h4 mt-3">Orders &amp; quotes</h3>
                    <div class="field-row field-row--3">
                        <div class="field @error('s.orderPrefix') is-invalid @enderror"><label class="label" for="s-op">Order number prefix</label><input class="input" id="s-op" wire:model="s.orderPrefix">@error('s.orderPrefix')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <div class="field @error('s.quotePrefix') is-invalid @enderror"><label class="label" for="s-qp">Quote number prefix</label><input class="input" id="s-qp" wire:model="s.quotePrefix">@error('s.quotePrefix')<p class="error-msg">{{ $message }}</p>@enderror</div>
                        <div class="field @error('s.quoteValidityDays') is-invalid @enderror"><label class="label" for="s-qv">Quote valid for (days)</label><input class="input" id="s-qv" type="number" min="1" wire:model="s.quoteValidityDays">@error('s.quoteValidityDays')<p class="error-msg">{{ $message }}</p>@enderror</div>
                    </div>
                    <p class="help">Prefixes apply to new orders and quotes; existing numbers don’t change.</p>
                    <label class="check mt-2"><input type="checkbox" wire:model="s.requireArtworkApproval"><span>Require artwork approval before production</span></label>
                </div>
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Payments</h2></div>
                <div class="panel__body">
                    <fieldset class="@error('s.payments') is-invalid @enderror"><legend class="label mb-1">Payment methods shown at checkout</legend>
                        <div class="row">
                            <label class="check"><input type="checkbox" wire:model.live="s.payments.cod"><span>Cash on delivery</span></label>
                            <label class="check"><input type="checkbox" wire:model.live="s.payments.transfer"><span>Bank transfer</span></label>
                        </div>
                        @error('s.payments')<p class="error-msg">{{ $message }}</p>@enderror
                    </fieldset>
                    @if ($s['payments']['transfer'])
                        <h3 class="h4 mt-3">Bank transfer details</h3>
                        <p class="help">Shown at checkout and on the order confirmation when “Bank transfer” is chosen.</p>
                        <div class="field-row">
                            <div class="field"><label class="label" for="b-title">Account title</label><input class="input" id="b-title" wire:model="s.bank.accountTitle"></div>
                            <div class="field"><label class="label" for="b-bank">Bank name</label><input class="input" id="b-bank" wire:model="s.bank.bankName"></div>
                        </div>
                        <div class="field-row">
                            <div class="field @error('s.bank.accountNumber') is-invalid @enderror"><label class="label" for="b-acc">Account number</label><input class="input" id="b-acc" wire:model="s.bank.accountNumber">@error('s.bank.accountNumber')<p class="error-msg">{{ $message }}</p>@enderror</div>
                            <div class="field"><label class="label" for="b-iban">IBAN</label><input class="input" id="b-iban" wire:model="s.bank.iban"></div>
                        </div>
                        <div class="field"><label class="label" for="b-ins">Payment instructions</label><textarea class="textarea" id="b-ins" style="min-height:70px" wire:model="s.bank.instructions"></textarea></div>
                    @endif
                </div>
            </section>

            <section class="panel">
                <div class="panel__head"><h2>Staff notifications</h2></div>
                <div class="panel__body">
                    <div class="row">
                        <label class="check"><input type="checkbox" wire:model="s.notifications.newOrder"><span>New order</span></label>
                        <label class="check"><input type="checkbox" wire:model="s.notifications.newQuote"><span>New quote</span></label>
                        <label class="check"><input type="checkbox" wire:model="s.notifications.artworkChange"><span>Artwork approved / changes requested</span></label>
                    </div>
                    <p class="help mt-1 mb-0">Alerts go to the contact email above; if it’s empty, to every active admin and manager. Contact-form messages are always sent. Customer emails (order confirmation, proofs, quotes) are always sent.</p>
                    <button class="btn btn--primary mt-3" type="submit" wire:loading.attr="disabled" wire:target="saveStore"><x-icon name="save" class="icon--sm" />Save settings</button>
                </div>
            </section>
        </form>
    @else
        <div role="tabpanel" aria-labelledby="tab-staff">
            <section class="panel">
                <div class="panel__head"><h2>Staff</h2><button type="button" class="btn btn--dark btn--sm" wire:click="openInvite"><x-icon name="plus" class="icon--sm" />Invite staff</button></div>
                <div class="table-wrap"><table class="table a-table a-table--stack">
                    <caption class="sr-only">Staff</caption>
                    <thead><tr><th scope="col">Name</th><th scope="col">Role</th><th scope="col">Status</th><th scope="col">Last active</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        @foreach ($staffMembers as $m)
                            <tr wire:key="st-{{ $m->id }}-{{ $m->role?->value }}-{{ $m->staff_status?->value }}">
                                <td class="cell-main" data-label="Name"><div class="cell-flex"><span class="avatar avatar--sm">{{ initials($m->name) }}</span><div><strong>{{ $m->name }}</strong>@if ($m->id === $me->id) <span class="badge badge--muted">You</span>@endif<span class="sub">{{ $m->email }}</span></div></div></td>
                                <td data-label="Role"><label class="sr-only" for="role-{{ $m->id }}">Role for {{ $m->name }}</label>
                                    <select class="select select--sm" id="role-{{ $m->id }}" x-data x-on:change="$wire.setRole({{ $m->id }}, $event.target.value)">
                                        @foreach (StaffRole::cases() as $r)<option value="{{ $r->value }}" @selected($m->role === $r)>{{ $r->label() }}</option>@endforeach
                                    </select></td>
                                <td data-label="Status"><span class="badge badge--{{ match ($m->staff_status) { StaffStatus::Active => 'success', StaffStatus::Invited => 'warn', default => 'muted' } }}">{{ $m->staff_status?->label() ?? '—' }}</span></td>
                                <td data-label="Last active">{{ $m->last_active_at?->diffForHumans() ?? '—' }}</td>
                                <td data-label="Actions"><div class="row" style="gap:4px;flex-wrap:nowrap">
                                    @if ($m->staff_status === StaffStatus::Invited)
                                        <button type="button" class="btn btn--ghost btn--sm" wire:click="resendInvite({{ $m->id }})"><x-icon name="mail" class="icon--sm" />Resend invite</button>
                                    @elseif ($m->staff_status === StaffStatus::Active && $m->id !== $me->id)
                                        <button type="button" class="btn btn--ghost btn--sm" wire:click="setStatus({{ $m->id }}, 'disabled')" wire:confirm="Disable {{ $m->name }}? They won’t be able to sign in to the admin.">Disable</button>
                                    @elseif ($m->staff_status === StaffStatus::Disabled)
                                        <button type="button" class="btn btn--ghost btn--sm" wire:click="setStatus({{ $m->id }}, 'active')">Enable</button>
                                    @endif
                                    @if ($m->id !== $me->id)
                                        <button type="button" class="btn btn--ghost btn--icon btn--sm" wire:click="remove({{ $m->id }})" wire:confirm="Remove {{ $m->name }} from staff? They lose access to the admin; their account stays as a customer account." aria-label="Remove {{ $m->name }}"><x-icon name="trash" /></button>
                                    @endif
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
                <div class="panel__body">
                    <h3 class="h4">Role permissions</h3>
                    <p class="help">Enforced on every admin page and action.</p>
                    <div class="table-wrap"><table class="table table--compact matrix">
                        <caption class="sr-only">Permissions by role</caption>
                        <thead><tr><th scope="col">Permission</th>@foreach (StaffRole::cases() as $r)<th scope="col">{{ $r->label() }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach (Permission::cases() as $p)
                                <tr><td>{{ $p->label() }}</td>@foreach (StaffRole::cases() as $r)@php $y = $r->can($p); @endphp<td class="{{ $y ? 'yes' : 'no' }}">@if ($y)<x-icon name="check" /><span class="sr-only">Yes</span>@else—<span class="sr-only">No</span>@endif</td>@endforeach</tr>
                            @endforeach
                        </tbody>
                    </table></div>
                    <ul class="small muted mt-2">@foreach (StaffRole::cases() as $r)<li><strong>{{ $r->label() }}:</strong> {{ $r->description() }}</li>@endforeach</ul>
                </div>
            </section>
        </div>
    @endif

    @if ($inviting)
        <x-admin.modal title="Invite staff member" close="closeInvite">
            <form id="inv-form" wire:submit="sendInvite" novalidate>
                <div class="field @error('invite.name') is-invalid @enderror"><label class="label" for="i-name">Name <span class="req">*</span></label><input class="input" id="i-name" wire:model="invite.name" autocomplete="off">@error('invite.name')<p class="error-msg">{{ $message }}</p>@enderror</div>
                <div class="field @error('invite.email') is-invalid @enderror"><label class="label" for="i-email">Email <span class="req">*</span></label><input class="input" id="i-email" type="email" wire:model="invite.email" autocomplete="off">@error('invite.email')<p class="error-msg">{{ $message }}</p>@enderror</div>
                <div class="field"><label class="label" for="i-role">Role</label><select class="select" id="i-role" wire:model="invite.role">@foreach (StaffRole::cases() as $r)<option value="{{ $r->value }}">{{ $r->label() }} — {{ $r->description() }}</option>@endforeach</select></div>
                <p class="help mt-1 mb-0">They’ll get an email to set a password, then they can sign in at {{ route('admin.login') }}.</p>
            </form>
            <x-slot:footer>
                <button type="button" class="btn btn--ghost" wire:click="closeInvite">Cancel</button>
                <button type="submit" form="inv-form" class="btn btn--primary" wire:loading.attr="disabled"><x-icon name="mail" class="icon--sm" />Send invite</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>

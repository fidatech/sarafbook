<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;

/**
 * In-app notification about something another user did (entry added, edited, voided, restored),
 * or something waiting for action (an incoming hawala to pay, a subscription about to end).
 *
 * Only the event and its values are stored; the text is built when shown, in the reader's language.
 */
class LedgerActivity extends Notification
{
    /** @param array<string,mixed> $data */
    public function __construct(public string $event, public array $data) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['event' => $this->event] + $this->data;
    }

    /**
     * Notify every active user except the one who acted. With $permission, only users who have it.
     *
     * @param  array<string,mixed>  $data
     */
    public static function dispatchFor(string $event, array $data, ?string $permission = null): void
    {
        $actor = auth()->user();
        $data['actor'] = $actor?->name;
        $data['actor_id'] = $actor?->id;

        $users = User::query()->where('is_active', true)
            ->when($actor, fn ($q) => $q->whereKeyNot($actor->id))
            ->get()
            ->filter(fn (User $u) => ! $permission || $u->can($permission))
            ->filter(fn (User $u) => $u->wantsNotification($event));

        if ($users->isNotEmpty()) {
            Notifier::sendNow($users, new self($event, $data));
        }
    }

    /** Text of a stored notification, in the current language. */
    public static function render(array $d): array
    {
        $amount = isset($d['amount']) ? money($d['amount']).' '.($d['currency'] ?? '') : '';
        $side = ($d['side'] ?? null) === 'credit' ? __('credit') : __('debit');
        $type = isset($d['type']) ? __('tx.'.$d['type']) : '';

        [$icon, $tone, $title] = match ($d['event'] ?? '') {
            'created' => ['plus', 'brand', __(':actor added :type #:number', ['actor' => $d['actor'] ?? __('Someone'), 'type' => $type, 'number' => $d['number'] ?? ''])],
            'edited' => ['edit', 'accent', __(':actor edited #:old (now #:number)', ['actor' => $d['actor'] ?? __('Someone'), 'old' => $d['old_number'] ?? '', 'number' => $d['number'] ?? ''])],
            'voided' => ['trash', 'debit', __(':actor deleted :type #:number', ['actor' => $d['actor'] ?? __('Someone'), 'type' => $type, 'number' => $d['number'] ?? ''])],
            'restored' => ['undo', 'credit', __(':actor restored #:number', ['actor' => $d['actor'] ?? __('Someone'), 'number' => $d['number'] ?? ''])],
            'hawala_pending' => ['send', 'accent', __('Incoming hawala #:number waiting to be paid', ['number' => $d['number'] ?? ''])],
            'subscription' => ['clock', 'debit', __('Your subscription ends on :date', ['date' => $d['date'] ?? ''])],
            default => ['bell', 'brand', __('Notification')],
        };

        $body = match ($d['event'] ?? '') {
            'hawala_pending' => trim(($d['name'] ?? '').' · '.$amount, ' ·'),
            'subscription' => __('Renew to keep using Atlas without interruption.'),
            default => trim(($d['account'] ?? '').' · '.($amount ? $side.' '.$amount : ''), ' ·'),
        };

        return compact('icon', 'tone', 'title', 'body') + ['url' => $d['url'] ?? null];
    }
}

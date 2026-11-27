<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\DemoRequest;
use App\Models\NewsletterSubscriber;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\ContactReplied;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function messages(Request $request)
    {
        return view('admin.support.messages', [
            'messages' => ContactMessage::with('assignee')
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->when($request->query('q'), fn ($q, $t) => $q->where('email', 'like', "%{$t}%")->orWhere('subject', 'like', "%{$t}%"))
                ->latest()->paginate(25)->withQueryString(),
            'agents' => User::whereHas('roles', fn ($q) => $q->whereIn('slug', ['super-admin', 'admin', 'support']))->get(),
            'counts' => [
                'new'         => ContactMessage::where('status', 'new')->count(),
                'in_progress' => ContactMessage::where('status', 'in_progress')->count(),
                'replied'     => ContactMessage::where('status', 'replied')->count(),
            ],
        ]);
    }

    public function showMessage(ContactMessage $message)
    {
        if ($message->status === 'new') {
            $message->forceFill(['status' => 'in_progress'])->save();
        }

        return view('admin.support.message', [
            'message' => $message->load('assignee'),
            'agents'  => User::whereHas('roles', fn ($q) => $q->whereIn('slug', ['super-admin', 'admin', 'support']))->get(),
        ]);
    }

    public function replyToMessage(Request $request, ContactMessage $message)
    {
        $data = $request->validate([
            'reply'         => ['required', 'string', 'min:10', 'max:4000'],
            'internal_note' => ['nullable', 'string', 'max:1000'],
        ]);

        \Illuminate\Support\Facades\Notification::route('mail', $message->email)
            ->notify(new ContactReplied($message, $data['reply'], $request->user()));

        $message->forceFill([
            'status'        => 'replied',
            'replied_at'    => now(),
            'internal_note' => $data['internal_note'] ?? $message->internal_note,
            'assigned_to'   => $message->assigned_to ?? $request->user()->id,
        ])->save();

        return back()->with('success', __('admin.reply_sent', ['email' => $message->email]));
    }

    public function assignMessage(Request $request, ContactMessage $message)
    {
        $request->validate(['assigned_to' => ['required', 'exists:users,id']]);

        $message->forceFill([
            'assigned_to' => $request->input('assigned_to'),
            'status'      => 'in_progress',
        ])->save();

        return back()->with('success', __('admin.message_assigned'));
    }

    public function updateMessageStatus(Request $request, ContactMessage $message)
    {
        $request->validate(['status' => ['required', 'in:new,in_progress,replied,closed,spam']]);

        $message->forceFill(['status' => $request->input('status')])->save();

        return back()->with('success', __('admin.status_updated'));
    }

    public function destroyMessage(ContactMessage $message)
    {
        $message->delete();

        return back()->with('success', __('admin.message_deleted'));
    }

    /* ---------------- Tickets ---------------- */

    public function tickets(Request $request)
    {
        return view('admin.support.tickets', [
            'tickets' => Ticket::with('user', 'assignee')
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->when($request->query('priority'), fn ($q, $p) => $q->where('priority', $p))
                ->latest()->paginate(25)->withQueryString(),
            'agents'  => User::whereHas('roles', fn ($q) => $q->whereIn('slug', ['super-admin', 'admin', 'support']))->get(),
        ]);
    }

    public function showTicket(Ticket $ticket)
    {
        return view('admin.support.ticket', [
            'ticket' => $ticket->load('user', 'assignee', 'replies.user'),
            'agents' => User::whereHas('roles', fn ($q) => $q->whereIn('slug', ['super-admin', 'admin', 'support']))->get(),
        ]);
    }

    public function replyToTicket(Request $request, Ticket $ticket)
    {
        $data = $request->validate([
            'body'        => ['required', 'string', 'max:6000'],
            'is_internal' => ['nullable', 'boolean'],
            'status'      => ['nullable', 'in:open,pending,resolved,closed'],
        ]);

        $ticket->replies()->create([
            'user_id'     => $request->user()->id,
            'body'        => $data['body'],
            'is_internal' => $request->boolean('is_internal'),
        ]);

        $ticket->forceFill(array_filter([
            'first_response_at' => $ticket->first_response_at ?? now(),
            'status'            => $data['status'] ?? $ticket->status,
            'resolved_at'       => ($data['status'] ?? null) === 'resolved' ? now() : $ticket->resolved_at,
            'assigned_to'       => $ticket->assigned_to ?? $request->user()->id,
        ]))->save();

        return back()->with('success', __('admin.reply_added'));
    }

    /* ---------------- Demo requests & subscribers ---------------- */

    public function demoRequests(Request $request)
    {
        return view('admin.support.demos', [
            'requests' => DemoRequest::with('owner')
                ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->latest()->paginate(25)->withQueryString(),
            'owners'   => User::whereHas('roles', fn ($q) => $q->whereIn('slug', ['super-admin', 'admin', 'sales']))->get(),
        ]);
    }

    public function updateDemoRequest(Request $request, DemoRequest $demo)
    {
        $demo->update($request->validate([
            'status'        => ['required', 'in:requested,scheduled,completed,no_show,cancelled'],
            'scheduled_for' => ['nullable', 'date'],
            'owner_id'      => ['nullable', 'exists:users,id'],
            'notes'         => ['nullable', 'string', 'max:2000'],
        ]));

        return back()->with('success', __('admin.demo_updated'));
    }

    public function subscribers(Request $request)
    {
        return view('admin.support.subscribers', [
            'subscribers' => NewsletterSubscriber::when($request->query('q'), fn ($q, $t) => $q->where('email', 'like', "%{$t}%"))
                ->latest()->paginate(40)->withQueryString(),
            'counts' => [
                'active'       => NewsletterSubscriber::active()->count(),
                'unsubscribed' => NewsletterSubscriber::whereNotNull('unsubscribed_at')->count(),
            ],
        ]);
    }

    public function destroySubscriber(NewsletterSubscriber $subscriber)
    {
        $subscriber->delete();

        return back()->with('success', __('admin.subscriber_removed'));
    }
}

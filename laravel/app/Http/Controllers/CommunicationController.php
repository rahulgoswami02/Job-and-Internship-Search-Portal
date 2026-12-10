<?php

namespace App\Http\Controllers;

use App\Models\ApplicationNotification;
use App\Models\Conversation;
use App\Models\Job;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CommunicationController extends Controller
{
    public function inbox(Request $request): View
    {
        $conversations = Conversation::where(fn ($query) => $query
            ->where('student_id', $request->user()->id)->orWhere('company_id', $request->user()->id))
            ->with(['student', 'company', 'job', 'messages' => fn ($query) => $query->latest()->limit(1)])
            ->latest()->get();

        return view('messages.inbox', compact('conversations'));
    }

    public function start(Request $request, Job $job): RedirectResponse|View
    {
        abort_unless($request->user()->role === 'student', 403);
        abort_unless($job->is_active && (! $job->last_date || $job->last_date->isToday() || $job->last_date->isFuture()), 404);
        $conversation = Conversation::where('student_id', $request->user()->id)
            ->where('company_id', $job->company_id)->where('job_id', $job->id)->first();

        if ($request->isMethod('post')) {
            $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);
            $conversation = DB::transaction(function () use ($request, $job, $data) {
                $conversation = Conversation::firstOrCreate([
                    'student_id' => $request->user()->id,
                    'company_id' => $job->company_id,
                    'job_id' => $job->id,
                ]);
                $conversation->messages()->create(['sender_id' => $request->user()->id, 'body' => $data['body']]);

                return $conversation;
            });

            return redirect()->route('messages.show', $conversation)->with('success', 'Message sent.');
        }

        return view('messages.conversation', ['conversation' => $conversation, 'job' => $job, 'newConversation' => true]);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        abort_unless(in_array($request->user()->id, [$conversation->student_id, $conversation->company_id], true), 404);
        $conversation->load(['student.profile', 'company.profile', 'job', 'messages.sender']);
        $conversation->messages()->whereNull('read_at')->where('sender_id', '!=', $request->user()->id)->update(['read_at' => now()]);

        return view('messages.conversation', ['conversation' => $conversation, 'job' => $conversation->job, 'newConversation' => false]);
    }

    public function send(Request $request, Conversation $conversation): RedirectResponse
    {
        abort_unless(in_array($request->user()->id, [$conversation->student_id, $conversation->company_id], true), 404);
        $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);
        $conversation->messages()->create(['sender_id' => $request->user()->id, 'body' => $data['body']]);

        return redirect()->route('messages.show', $conversation)->with('success', 'Message sent.');
    }

    public function notifications(Request $request): View
    {
        return view('notifications', [
            'notifications' => $request->user()->notifications()->with('application.job')->latest()->paginate(20),
        ]);
    }

    public function markRead(Request $request, ApplicationNotification $notification): RedirectResponse
    {
        abort_unless($notification->recipient_id === $request->user()->id, 404);
        $notification->update(['is_read' => true]);

        return redirect()->route('notifications');
    }
}

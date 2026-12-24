<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Community\ReplyContactMessage;
use App\Enums\ContactStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** İletişim formu gelen kutusu (yönetici ve asistan): süzgeç, okuma, e-postayla yanıt, arşiv; silme yalnız yönetici. */
class MessageController extends Controller
{
    public function index(Request $request)
    {
        $this->allowed($request);
        $status = ContactStatus::tryFrom((string) $request->query('durum'));
        $q = trim((string) $request->query('q', ''));

        $messages = ContactMessage::query()
            ->when($status, fn ($w) => $w->where('status', $status), fn ($w) => $w->where('status', '!=', ContactStatus::Archived->value))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('subject', 'like', "%{$q}%")->orWhere('message', 'like', "%{$q}%")))
            ->latest('id')->paginate(25)->withQueryString();

        $counts = ContactMessage::query()->toBase()->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('admin.messages', [
            'messages' => $messages,
            'durum' => $status?->value ?? '',
            'q' => $q,
            'counts' => ['' => (int) $counts->except(ContactStatus::Archived->value)->sum()] + collect(ContactStatus::cases())->mapWithKeys(fn ($c) => [$c->value => (int) ($counts[$c->value] ?? 0)])->all(),
            'subscribers' => NewsletterSubscriber::whereNull('unsubscribed_at')->count(),
        ]);
    }

    public function show(Request $request, ContactMessage $message)
    {
        $this->allowed($request);
        if ($message->status === ContactStatus::New) {
            $message->update(['status' => ContactStatus::Read]);
        }

        return view('admin.messages-show', ['message' => $message->load('replier'), 'account' => \App\Models\User::where('email', $message->email)->first()]);
    }

    public function update(Request $request, ContactMessage $message)
    {
        $this->allowed($request);
        $message->update($request->validate(['status' => ['required', Rule::enum(ContactStatus::class)]]));

        return back()->with('status', __('Durum güncellendi: :s.', ['s' => $message->status->label()]));
    }

    public function reply(Request $request, ContactMessage $message, ReplyContactMessage $reply)
    {
        $this->allowed($request);
        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000']], [], ['body' => 'yanıt']);

        $reply->handle($message, $request->user(), $data['body']);

        return back()->with('status', __('Yanıt :email adresine gönderilecek.', ['email' => $message->email]));
    }

    public function destroy(Request $request, ContactMessage $message)
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
        $message->delete();

        return redirect()->route('admin.messages')->with('status', __('Mesaj silindi.'));
    }

    public function bulk(Request $request)
    {
        $this->allowed($request);
        $data = $request->validate(['action' => ['required', 'in:read,archive,delete'], 'ids' => ['required', 'array', 'max:200'], 'ids.*' => ['integer']]);
        abort_if($data['action'] === 'delete' && ! $request->user()->hasRole('yonetici'), 403);

        $query = ContactMessage::whereKey($data['ids']);
        $n = match ($data['action']) {
            'read' => $query->where('status', ContactStatus::New->value)->update(['status' => ContactStatus::Read->value]),
            'archive' => $query->update(['status' => ContactStatus::Archived->value]),
            'delete' => $query->delete(),
        };

        return back()->with('status', __(':n mesaj güncellendi.', ['n' => $n]));
    }

    /** Eski adres (admin.subscribers.export): bülten sayfasının dışa aktarımına yönlenir. */
    public function exportSubscribers(Request $request, NewsletterController $newsletter)
    {
        return $newsletter->export($request);
    }

    private function allowed(Request $request): void
    {
        abort_unless($request->user()->hasAnyRole(['yonetici', 'asistan']), 403);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Content\NotificationTemplateRequest;
use App\Models\NotificationLog;
use App\Models\NotificationTemplate;
use App\Services\Notifications\TemplateCatalog;
use Illuminate\Http\Request;

/**
 * Yönetim › Bildirim şablonları: işlemsel e-postaların konu/metin/düğme yazısı.
 * Kayıt yoksa (veya kapalıysa) koddaki varsayılan metin gider. Bu ekran e-posta GÖNDERMEZ; önizleme örnek veriyle.
 */
class NotificationTemplateController extends Controller
{
    public function index(Request $request)
    {
        $this->adminOnly($request);

        return view('admin.notification-templates.index', [
            'catalog' => collect(TemplateCatalog::visible())->groupBy('group', true),
            'saved' => NotificationTemplate::all()->keyBy('key'),
            'sent' => NotificationLog::where('created_at', '>=', now()->subDays(30))->selectRaw('template, count(*) as total')->groupBy('template')->pluck('total', 'template'),
        ]);
    }

    public function edit(Request $request, string $key)
    {
        $this->adminOnly($request);
        abort_unless(TemplateCatalog::has($key), 404);
        $def = TemplateCatalog::all()[$key];

        return view('admin.notification-templates.edit', [
            'key' => $key, 'def' => $def,
            'template' => NotificationTemplate::where('key', $key)->first(),
            'samples' => TemplateCatalog::samples($key),
        ]);
    }

    public function update(NotificationTemplateRequest $request, string $key)
    {
        abort_unless(TemplateCatalog::has($key), 404);
        $v = $request->validated();
        NotificationTemplate::updateOrCreate(['key' => $key], [
            'subject' => $v['subject'], 'body' => $v['body'], 'action_label' => $v['action_label'] ?? null,
            'is_active' => $request->boolean('is_active'), 'updated_by' => $request->user()->id,
        ]);

        return back()->with('status', __('Şablon kaydedildi.'));
    }

    /** Varsayılana dön: kayıt silinir, koddaki metin kullanılır. */
    public function destroy(Request $request, string $key)
    {
        $this->adminOnly($request);
        NotificationTemplate::where('key', $key)->delete();

        return redirect()->route('admin.notification-templates.edit', $key)->with('status', __('Varsayılan metne dönüldü.'));
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->hasRole('yonetici'), 403);
    }
}

{{-- Soru formu (ekle / düzenle). $action, $method ('POST'|'PUT'), $question (null = yeni) --}}
@php
    $q = $question ?? null;
    $type = $q?->type->value ?? 'single';
    $opts = $q ? $q->options->map(fn ($o) => ['id' => $o->id, 'body' => $o->body, 'ok' => (bool) $o->is_correct])->values()->all() : [];
    if ($type === 'true_false') {
        $tfIds = array_column($opts, 'id');
        $tf = collect($opts)->search(fn ($o) => $o['ok']);
        $opts = [];
    }
    if (! $opts) {
        $opts = [['id' => null, 'body' => '', 'ok' => true], ['id' => null, 'body' => '', 'ok' => false], ['id' => null, 'body' => '', 'ok' => false], ['id' => null, 'body' => '', 'ok' => false]];
    }
    $init = ['type' => $type, 'options' => $opts, 'tf' => isset($tf) && $tf !== false ? $tf : 0, 'tfIds' => $tfIds ?? [null, null]];
    $uid = 'qf'.($q?->id ?? 'new');
@endphp
<form method="POST" action="{{ $action }}" class="space-y-4"
    x-data="Object.assign({
        add() { if (this.options.length < 10) this.options.push({ id: null, body: '', ok: false }) },
        remove(i) { this.options.splice(i, 1) },
        pick(i, checked) { if (this.type === 'multiple') { this.options[i].ok = checked } else { this.options.forEach((o, j) => o.ok = (j === i)) } },
    }, @js($init))">
    @csrf @if ($method === 'PUT') @method('PUT') @endif
    <div class="grid gap-3 sm:grid-cols-[1fr_8rem]">
        <div>
            <x-ui.label for="{{ $uid }}-type">{{ __('Soru tipi') }}</x-ui.label>
            <select id="{{ $uid }}-type" name="type" x-model="type" class="block h-11 w-full rounded-md border border-line-strong bg-surface px-3 text-base focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none">
                @foreach (\App\Enums\QuestionType::cases() as $case)<option value="{{ $case->value }}" @selected($type === $case->value)>{{ $case->label() }}</option>@endforeach
            </select>
        </div>
        <x-ui.input name="points" type="number" min="1" max="100" :label="__('Puan')" :value="$q?->points ?? 1" />
    </div>
    <x-ui.textarea name="body" :label="__('Soru')" rows="2" required>{{ $q?->body }}</x-ui.textarea>

    <template x-if="type === 'single' || type === 'multiple'">
        <fieldset class="space-y-2">
            <legend class="mb-1 text-sm font-medium" x-text="type === 'multiple' ? @js(__('Seçenekler · doğruların tümünü işaretleyin')) : @js(__('Seçenekler · doğruyu işaretleyin'))"></legend>
            <template x-for="(opt, i) in options" :key="i">
                <div class="flex items-center gap-3">
                    <input :type="type === 'multiple' ? 'checkbox' : 'radio'" :name="type === 'multiple' ? 'correct[]' : 'correct'" :value="i" :checked="opt.ok" x-on:change="pick(i, $event.target.checked)" class="size-4 shrink-0 border-line-strong text-brand" :aria-label="@js(__('Doğru seçenek')) + ' ' + (i + 1)">
                    <input type="hidden" :name="`option_ids[${i}]`" :value="opt.id ?? ''">
                    <input type="text" :name="`options[${i}]`" x-model="opt.body" maxlength="500" :placeholder="@js(__('Seçenek')) + ' ' + (i + 1)" :aria-label="@js(__('Seçenek')) + ' ' + (i + 1)" class="block h-10 min-w-0 flex-1 rounded-md border border-line-strong bg-surface px-3 text-[0.95rem] focus:border-brand focus:ring-2 focus:ring-brand/20 focus:outline-none">
                    <button type="button" x-on:click="remove(i)" x-show="options.length > 2" class="grid size-9 shrink-0 place-items-center rounded-md text-muted hover:bg-paper hover:text-danger" :aria-label="@js(__('Seçeneği kaldır')) + ' ' + (i + 1)"><x-layouts.icon name="x" class="size-4" /></button>
                </div>
            </template>
            <button type="button" x-on:click="add()" x-show="options.length < 10" class="text-sm font-medium text-brand hover:underline">+ {{ __('Seçenek ekle') }}</button>
        </fieldset>
    </template>

    <template x-if="type === 'true_false'">
        <fieldset class="flex flex-wrap gap-5">
            <legend class="mb-1 text-sm font-medium">{{ __('Doğru cevap') }}</legend>
            <input type="hidden" name="option_ids[0]" :value="tfIds[0] ?? ''"><input type="hidden" name="option_ids[1]" :value="tfIds[1] ?? ''">
            <label class="flex items-center gap-2 text-[0.95rem]"><input type="radio" name="correct" value="0" x-model.number="tf" class="size-4 text-brand"> {{ __('Doğru') }}</label>
            <label class="flex items-center gap-2 text-[0.95rem]"><input type="radio" name="correct" value="1" x-model.number="tf" class="size-4 text-brand"> {{ __('Yanlış') }}</label>
        </fieldset>
    </template>

    <p x-show="type === 'open'" x-cloak class="text-sm text-muted">{{ __('Cevap eğitmen tarafından puanlanır.') }}</p>

    <x-ui.textarea name="explanation" :label="__('Açıklama (sonuçta gösterilir)')" rows="2">{{ $q?->explanation }}</x-ui.textarea>
    <div class="flex items-center gap-2">
        <x-ui.button type="submit" size="sm">{{ $q ? __('Soruyu kaydet') : __('Soruyu ekle') }}</x-ui.button>
        @if ($q)<x-ui.button type="button" size="sm" variant="ghost" x-on:click="$dispatch('close-edit')">{{ __('Vazgeç') }}</x-ui.button>@endif
    </div>
</form>

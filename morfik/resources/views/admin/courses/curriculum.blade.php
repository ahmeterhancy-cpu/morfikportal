<x-layouts.admin :title="$course->title">
    @include('admin.partials.course-tabs', ['course' => $course, 'tab' => 'mufredat'])
    @if (session('status'))<x-ui.alert tone="success" class="mb-4">{{ session('status') }}</x-ui.alert>@endif
    @if ($errors->any())<x-ui.alert tone="danger" class="mb-4">{{ $errors->first() }}</x-ui.alert>@endif

    @include('admin.courses._curriculum-editor', ['course' => $course, 'orphans' => $orphans])
</x-layouts.admin>

@extends('layouts.portal')
@section('title', __('Teacher dashboard'))
@section('heading', __('Assalamu alaikum, :name', ['name' => auth()->user()->name]))
@section('content')
@include('partials.dashboard-banner')
@include('partials.phone-verification')
<div class="mb-5 flex flex-wrap gap-3"><a href="{{ route('teacher.attendance.index') }}" class="rounded-xl bg-orange-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-orange-700">{{ __('Take / submit attendance') }}</a></div>@if(auth()->user()->isInstructor())<a href="{{ route('teacher.id-card') }}" class="rounded-xl border border-orange-600 px-4 py-2.5 text-sm font-bold text-orange-700">{{ __('My staff ID card') }}</a>@endif
@php $cur = \App\Models\Setting::get('currency', '৳'); @endphp

@if (\App\Models\Setting::get('dashboard_widget_teacher_stats', '1') === '1')
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ([
        [__('Courses'), $stats['courses'], 'orange'],
        [__('Students'), $stats[__('students')], 'indigo'],
        [__('Active enrolments'), $stats['active'], 'sky'],
        [__('Revenue'), $cur.number_format($stats['revenue']), 'amber'],
    ] as [$label, $value, $tone])
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">{{ $label }}</p>
            <p class="mt-2 text-2xl font-black text-slate-900">{{ $value }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $label === __('Revenue') ? __('from your paid enrolments') : __('across your courses') }}</p>
        </div>
    @endforeach
</div>@endif


<div class="mt-5 grid items-start gap-5 lg:grid-cols-3">
@if (\App\Models\Setting::get('dashboard_widget_teacher_trend', '1') === '1')
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="font-bold text-slate-800">{{ __('New enrolments (last 7 days)') }}</h2>
            <span class="text-sm text-slate-600">{{ __('Rating:') }} <b>{{ $stats['rating'] }}</b> / 5</span>
        </div>
        <div class="flex h-40 items-end gap-3">
            @php $max = max(1, $trend->max('count')); @endphp
            @foreach ($trend as $day)
                <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                    <span class="text-xs font-bold text-slate-600">{{ $day['count'] }}</span>
                    <div class="w-full rounded-t-lg bg-emerald-700" style="height: {{ max(4, (int) ($day['count'] / $max * 100)) }}px"></div>
                    <span class="text-xs text-slate-500">{{ $day['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>@endif


@if (\App\Models\Setting::get('dashboard_widget_teacher_upcoming', '1') === '1')
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-3 font-bold text-slate-800">{{ __('Upcoming live classes') }}</h2>
        <ul class="space-y-3 text-sm">
            @forelse ($upcoming as $class)
                <li class="rounded-xl border border-slate-100 bg-slate-50 p-3">
                    <p class="font-semibold text-slate-800">{{ \Illuminate\Support\Str::limit($class->title, 40) }}</p>
                    <p class="text-xs text-slate-500">{{ $class->starts_at?->format('d M, h:i A') }} · {{ $class->platform }}</p>
                </li>
            @empty
                <li class="text-slate-500">{{ __('Nothing scheduled.') }} <a href="{{ route('admin.live-classes.create') }}" class="font-semibold text-orange-700">{{ __('Schedule one') }}</a>.</li>
            @endforelse
        </ul>
        <a href="{{ route('admin.live-classes.index') }}" class="mt-4 inline-block text-sm font-bold text-orange-700">{{ __('Manage live classes →') }}</a>
    </div>@endif

</div>

<div class="mt-5 grid gap-5 lg:grid-cols-2">
    @if (\App\Models\Setting::get('dashboard_widget_teacher_courses', '1') === '1')
<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-3 font-bold text-slate-800">{{ __('Top courses') }}</h2>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($courses as $course)
                <li class="flex items-center justify-between py-2.5">
                    <div>
                        <p class="font-semibold text-slate-800">{{ \Illuminate\Support\Str::limit($course->title, 45) }}</p>
                        <p class="text-xs text-slate-500">{{ $course->lessons_count }} {{ __('lessons') }}</p>
                    </div>
                    <span class="rounded-full bg-orange-100 px-2.5 py-1 text-xs font-bold text-orange-800">{{ $course->enrollments_count }} {{ __('students') }}</span>
                </li>
            @empty
                <li class="py-3 text-slate-500">{{ __('No courses assigned to you yet.') }}</li>
            @endforelse
        </ul>
    </div>
@endif


    @if (\App\Models\Setting::get('dashboard_widget_teacher_students', '1') === '1')
<div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="mb-3 font-bold text-slate-800">{{ __('Latest students') }}</h2>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($recent as $enrollment)
                <li class="flex items-center gap-3 py-2.5">
                    <img src="{{ $enrollment->user?->avatarUrl() }}" class="h-8 w-8 rounded-full" alt="">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-800">{{ $enrollment->user?->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $enrollment->course?->title }}</p>
                    </div>
                    <span class="ml-auto shrink-0 text-xs text-slate-500">{{ $enrollment->created_at->diffForHumans() }}</span>
                </li>
            @empty
                <li class="py-3 text-slate-500">{{ __('No enrolments yet.') }}</li>
            @endforelse
        </ul>
    </div>
@endif

</div>
@endsection

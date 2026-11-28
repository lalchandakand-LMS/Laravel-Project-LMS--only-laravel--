@extends('layouts.admin')
@section('title', __('Courses'))
@section('heading', __('Courses'))
@section('actions')
    <a href="{{ route('admin.courses.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white">{{ __('+ New course') }}</a>
@endsection
@section('content')
<form method="GET" class="mb-4 flex gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="{{ __('Search courses…') }}" class="w-full max-w-sm rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">{{ __('Search') }}</button>
</form>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-5 py-3">{{ __('Course') }}</th>
                <th class="px-5 py-3">{{ __('Category') }}</th>
                <th class="px-5 py-3">{{ __('Instructor') }}</th>
                <th class="px-5 py-3">{{ __('Lessons') }}</th>
                <th class="px-5 py-3">{{ __('Students') }}</th>
                <th class="px-5 py-3">{{ __('Price') }}</th>
                <th class="px-5 py-3">{{ __('Status') }}</th>
                <th class="px-5 py-3 text-right">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($courses as $course)
                <tr>
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ $course->thumbnail_url }}" class="h-10 w-16 rounded object-cover" alt="">
                            <a href="{{ route('admin.courses.edit', $course) }}" class="font-semibold text-slate-800 hover:text-emerald-700">{{ Str::limit($course->title, 40) }}</a>
                        </div>
                    </td>
                    <td class="px-5 py-3 text-slate-500">{{ $course->categories->pluck('name')->join(', ') ?: ($course->category?->name ?? '—') }}</td>
                    <td class="px-5 py-3 text-slate-500">{{ $course->instructor?->name ?? '—' }}</td>
                    <td class="px-5 py-3">{{ $course->lessons_count }}</td>
                    <td class="px-5 py-3">{{ $course->enrollments_count }}</td>
                    <td class="px-5 py-3 font-semibold">৳{{ number_format($course->final_price) }}</td>
                    <td class="px-5 py-3">
                        <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $course->is_published ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $course->is_published ? __('Published') : __('Draft') }}
                        </span>
                    </td>
                    <td class="px-5 py-3 text-right">
                        <a href="{{ route('courses.show', $course->slug) }}" target="_blank" class="text-sm text-slate-600">{{ __('View') }}</a>
                        <a href="{{ route('admin.courses.edit', $course) }}" class="ml-3 text-sm font-semibold text-emerald-700">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('admin.courses.destroy', $course) }}" class="inline" onsubmit="return confirm('Archive this course? Student enrollments, payments, progress, certificates and uploaded files will be preserved. You can restore it from the Recycle Bin.')">
                            @csrf @method('DELETE')
                            <button class="ml-3 text-sm font-semibold text-amber-700">{{ __('Archive') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $courses->links() }}</div>
@endsection

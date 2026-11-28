@extends('layouts.admin')
@section('title', __('Exams'))
@section('heading', __('Exams'))
@section('actions')
    <a href="{{ route('admin.question-bank.index') }}" class="mr-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-bold text-slate-700">{{ __('Question Bank') }}</a>
    <a href="{{ route('admin.exams.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white">{{ __('+ New exam') }}</a>
@endsection
@section('content')
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
            <tr>
                <th class="px-5 py-3">{{ __('Exam') }}</th>
                <th class="px-5 py-3">{{ __('Course') }}</th>
                <th class="px-5 py-3">{{ __('Questions') }}</th>
                <th class="px-5 py-3">{{ __('Marks') }}</th>
                <th class="px-5 py-3">{{ __('Duration') }}</th>
                <th class="px-5 py-3">{{ __('Status') }}</th>
                <th class="px-5 py-3 text-right">{{ __('Actions') }}</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($exams as $exam)
                <tr>
                    <td class="px-5 py-3 font-semibold text-slate-800">{{ $exam->title }}</td>
                    <td class="px-5 py-3 text-slate-500">{{ optional($exam->course)->title ?? '—' }}</td>
                    <td class="px-5 py-3">{{ $exam->questions_count }}</td>
                    <td class="px-5 py-3">{{ $exam->total_marks }}</td>
                    <td class="px-5 py-3">{{ $exam->duration_minutes }}m</td>
                    <td class="px-5 py-3">
                        <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $exam->is_published ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">{{ $exam->is_published ? __('Published') : __('Draft') }}</span>
                    </td>
                    <td class="px-5 py-3 text-right">
                        <a href="{{ route('admin.exams.questions.index', $exam) }}" class="text-sm font-semibold text-emerald-700">{{ __('Questions') }}</a>
                        <a href="{{ route('admin.exams.results.index', $exam) }}" class="ml-3 text-sm font-semibold text-indigo-700">{{ __('Results') }}</a>
                        <a href="{{ route('admin.exams.analytics', $exam) }}" class="ml-3 text-sm font-semibold text-violet-700">{{ __('Analytics') }}</a>
                        <a href="{{ route('admin.exams.edit', $exam) }}" class="ml-3 text-sm font-semibold text-slate-600">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('admin.exams.destroy', $exam) }}" class="inline" onsubmit="return confirm('Delete exam?')">
                            @csrf @method('DELETE')<button class="ml-3 text-sm font-semibold text-rose-600">{{ __('Delete') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $exams->links() }}</div>
@endsection

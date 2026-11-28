@extends('layouts.admin')
@section('title', __('Users'))
@section('heading', __('Students & staff'))
@section('actions')
    @if (auth()->user()->isAdmin())
        <a href="{{ route('admin.staff-attendance.index') }}" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700">{{ __('Staff Attendance') }}</a>
        <a href="{{ route('admin.staff-payroll.index') }}" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700">{{ __('Staff Payroll') }}</a>
        <a href="{{ route('admin.users.create') }}" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-bold text-white">{{ __('+ New user') }}</a>
    @endif
@endsection
@section('content')
<div class="mb-4 flex flex-wrap items-center gap-2">
    @foreach (['' => __('All'), 'student' => __('Students'), 'instructor' => __('Teachers'), 'guardian' => __('Guardians'), 'branch_manager' => __('Branch managers'), 'admin' => __('Admins')] as $value => $label)
        <a href="{{ route('admin.users.index', array_filter(['role' => $value, 'q' => request('q')])) }}"
           class="rounded-lg px-3 py-1.5 text-sm font-semibold {{ request('role', '') === $value ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">
            {{ $label }} ({{ $counts[$value ?: 'all'] }})
        </a>
    @endforeach
    <form method="GET" class="ml-auto flex flex-wrap gap-2">
        <input type="hidden" name="role" value="{{ request('role') }}">
        <select name="branch" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">{{ __('All branches') }}</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected(request('branch') == $branch->id)>{{ $branch->name }}</option>@endforeach</select>
        <select name="status" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">{{ __('All statuses') }}</option>@foreach(['active'=>__('Active'),'inactive'=>__('Inactive'),'suspended'=>__('Suspended'),'graduated'=>__('Graduated'),'on_leave'=>__('On leave'),'resigned'=>__('Resigned'),'terminated'=>__('Terminated')] as $v=>$label)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $label }}</option>@endforeach</select>
        <input name="q" value="{{ request('q') }}" placeholder="Search name / email / phone" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">{{ __('Search') }}</button>
    </form>
</div>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
            <tr><th class="px-5 py-3">{{ __('Name') }}</th><th class="px-5 py-3">{{ __('Role') }}</th><th class="px-5 py-3">{{ __('Courses') }}</th><th class="px-5 py-3">{{ __('Enrollments') }}</th><th class="px-5 py-3">{{ __('Orders') }}</th><th class="px-5 py-3">{{ __('Status') }}</th><th class="px-5 py-3 text-right">{{ __('Actions') }}</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($users as $user)
                <tr>
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <img src="{{ $user->avatarUrl() }}" class="h-9 w-9 rounded-full" alt="">
                            <div>
                                <a href="{{ route('admin.users.show', $user) }}" class="font-semibold text-slate-800 hover:text-emerald-700">{{ $user->name }}</a>
                                <p class="text-xs text-slate-500">{{ $user->email }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-3 capitalize text-slate-600">
                        {{ $user->roleLabel() }}
                        @if ($user->branch)
                            <p class="text-xs text-slate-500">🏢 {{ $user->branch->name }}</p>
                        @endif
                    </td>
                    <td class="px-5 py-3">{{ $user->courses_count }}</td>
                    <td class="px-5 py-3">{{ $user->enrollments_count }}</td>
                    <td class="px-5 py-3">{{ $user->orders_count }}</td>
                    <td class="px-5 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $user->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $user->is_active ? __('Login active') : __('Login disabled') }}</span>@if($user->studentProfile)<p class="mt-1 text-xs text-slate-500">{{ __('Student:') }} {{ __(ucfirst($user->studentProfile->status)) }}</p>@elseif($user->staffProfile)<p class="mt-1 text-xs text-slate-500">{{ __('Employment:') }} {{ __(ucfirst(str_replace('_',' ',$user->staffProfile->employment_status))) }}</p>@endif</td>
                    <td class="px-5 py-3 text-right"><div class="inline-flex items-center gap-3"><a href="{{ route('admin.users.edit', $user) }}" class="text-sm font-semibold text-emerald-700">{{ __('Edit') }}</a><form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Move this account to the Recycle Bin?');">@csrf @method('DELETE')<button class="text-sm font-semibold text-rose-600">{{ __('Delete') }}</button></form></div></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection

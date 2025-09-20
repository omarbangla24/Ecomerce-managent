@extends('layouts.app')
@section('title','Tasks for Order #'.$order->id)

@section('content')
<div class="space-y-4 max-w-3xl">
  <h1 class="text-2xl font-bold">Tasks · Order #{{ $order->id }}</h1>

  <form method="POST" action="{{ route('orders.tasks.store', $order) }}" class="space-y-3">
    @csrf
    <input name="title" class="input" placeholder="Title" required>
    <textarea name="note" class="input" placeholder="Note (optional)"></textarea>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
      <select name="assign_to" class="input">
        <option value="">-- Assign to --</option>
        @foreach(\App\Models\User::orderBy('name')->get(['id','name']) as $u)
          <option value="{{ $u->id }}">{{ $u->name }}</option>
        @endforeach
      </select>
      <input type="datetime-local" name="due_at" class="input">
      <button class="btn-primary">Create Task</button>
    </div>
  </form>

  <div class="border rounded">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 dark:bg-gray-800">
        <tr>
          <th class="px-3 py-2">Title</th>
          <th class="px-3 py-2">Assignee</th>
          <th class="px-3 py-2">Due</th>
          <th class="px-3 py-2">Status</th>
          <th class="px-3 py-2">Action</th>
        </tr>
      </thead>
      <tbody>
        @foreach($tasks as $t)
          <tr class="border-t">
            <td class="px-3 py-2">{{ $t->title }}</td>
            <td class="px-3 py-2">{{ optional($t->assignee)->name }}</td>
            <td class="px-3 py-2">{{ optional($t->due_at)->format('Y-m-d H:i') }}</td>
            <td class="px-3 py-2">{{ $t->status }}</td>
            <td class="px-3 py-2">
              <form method="POST" action="{{ route('orders.tasks.update',$t) }}" class="inline">
                @csrf @method('PATCH')
                <select name="status" class="input" onchange="this.form.submit()">
                  @foreach(['open','in_progress','done','cancelled'] as $st)
                    <option value="{{ $st }}" @selected($t->status===$st)>{{ $st }}</option>
                  @endforeach
                </select>
              </form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection

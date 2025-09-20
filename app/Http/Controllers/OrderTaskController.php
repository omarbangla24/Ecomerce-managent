<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderTask;
use Illuminate\Http\Request;

class OrderTaskController extends Controller
{
    public function index(Order $order)
    {
        $tasks = $order->tasks()->with('assignee:id,name')->orderByRaw("FIELD(status,'open','in_progress','done','cancelled')")->get();
        return view('orders.tasks', compact('order','tasks'));
    }

    public function store(Request $request, Order $order)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'note'  => 'nullable|string',
            'assign_to' => 'nullable|exists:users,id',
            'due_at' => 'nullable|date',
        ]);
        $task = $order->tasks()->create($data);

        $order->activities()->create([
            'user_id'=>auth()->id(),
            'type'=>'task_created',
            'meta'=>['task_id'=>$task->id]
        ]);

        return back()->with('success','Task created');
    }

    public function update(Request $request, OrderTask $task)
    {
        $data = $request->validate([
            'status' => 'required|string|in:open,in_progress,done,cancelled'
        ]);
        $task->update($data);
        $task->order->activities()->create([
            'user_id'=>auth()->id(),
            'type'=>'task_status_changed',
            'meta'=>['task_id'=>$task->id,'to'=>$data['status']]
        ]);
        return back();
    }
}

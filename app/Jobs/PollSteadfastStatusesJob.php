<?php

namespace App\Jobs;

use App\Models\Courier;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Couriers\SteadfastCourier;
use App\Services\WooOrderService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class PollSteadfastStatusesJob implements ShouldQueue
{
    use InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $courier = Courier::where('slug','steadfast')->where('is_active',true)->first();
        if(!$courier) return;

        $svc = new SteadfastCourier($courier);

        // final statuses (আর পোল দরকার নেই)
        $final = ['delivered','partial_delivered','cancelled'];

        Shipment::with('order.site')
            ->whereHas('order', fn($q)=> $q->where('courier_slug','steadfast'))
            ->whereNull('deleted_at') // যদি soft delete করেন
            ->whereNotIn('status', $final)
            ->limit(200)
            ->get()
            ->each(function($sh) use ($svc){
                if(!$sh->consignment_id) return;

                try{
                    $res = $svc->statusByCid($sh->consignment_id);
                    $status = $res['delivery_status'] ?? null;
                    if(!$status) return;

                    // update shipment
                    $sh->update(['status'=>$status, 'response_payload'=>$res]);

                    // map courier → Woo/local
                    $map = [
                        'in_review'                     => 'processing',
                        'hold'                          => 'on-hold',
                        'delivered'                     => 'completed',
                        'partial_delivered'             => 'processing',
                        'cancelled'                     => 'cancelled',
                        'delivered_approval_pending'    => 'processing',
                        'partial_delivered_approval_pending' => 'processing',
                        'cancelled_approval_pending'    => 'processing',
                        'pending'                       => 'pending',
                        'unknown'                       => 'on-hold',
                        'unknown_approval_pending'      => 'on-hold',
                    ];
                    $to = $map[$status] ?? null;
                    if(!$to) return;

                    $order = $sh->order;
                    if(!$order) return;

                    // update local
                    if($order->status !== $to){
                        $old = $order->status;
                        $order->update(['status'=>$to]);
                        $order->activities()->create([
                            'user_id'=>null,
                            'type'=>'status_changed',
                            'meta'=>['from'=>$old,'to'=>$to,'via'=>'courier_poll']
                        ]);

                        // push to Woo if remote Woo
                        if($order->isRemoteWoo()){
                            try {
                                $woo = new WooOrderService($order->site);
                                $woo->updateOrderStatus((int)$order->remote_id, $to);
                            } catch(\Throwable $e) {
                                // ignore but log if you want
                            }
                        }
                    }
                } catch(\Throwable $e){
                    // ignore or log
                }
            });
    }
}

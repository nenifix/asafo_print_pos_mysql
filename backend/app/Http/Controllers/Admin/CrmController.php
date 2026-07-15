<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\SmsPromotion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CrmController extends Controller
{
    public function index()
    {
        return view('admin.crm.index', [
            'clientCount' => Client::count(),
            'clientsWithPhone' => Client::whereNotNull('phone')->where('phone', '!=', '')->count(),
            'clientsWithEmail' => Client::whereNotNull('email')->where('email', '!=', '')->count(),
            'campaigns' => SmsPromotion::withCount('logs')->latest()->limit(50)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'], 'message' => ['required', 'string', 'max:2000'],
            'channel' => ['required', 'in:sms,email,whatsapp,telegram'],
            'campaign_type' => ['required', 'in:promotion,holiday,gift_voucher'],
            'voucher_code' => ['nullable', 'string', 'max:100'], 'target_filter' => ['required', 'in:all'],
        ]);
        $promotion = DB::transaction(function () use ($data, $request) {
            $promotion = SmsPromotion::create([...$data, 'created_by' => $request->user()->username]);
            Client::query()->each(function (Client $client) use ($promotion, $data) {
                $destination = $data['channel'] === 'email' ? $client->email : $client->phone;
                if (! $destination) return;
                $promotion->logs()->create(['client_id' => $client->id, 'phone' => $client->phone ?: '', 'destination' => $destination, 'channel' => $data['channel'], 'message' => $data['message'], 'status' => 'pending']);
            });
            return $promotion;
        });
        return redirect()->route('admin.crm')->with('status', "Campaign queued for {$promotion->logs()->count()} clients.");
    }
}

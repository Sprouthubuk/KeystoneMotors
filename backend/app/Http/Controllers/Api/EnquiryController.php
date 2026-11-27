<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\NewEnquiry;
use App\Models\Car;
use App\Models\Enquiry;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class EnquiryController extends Controller
{
    /** POST /api/v1/enquiries — car enquiry or general contact form. */
    public function store(Request $request): JsonResponse
    {
        if ($this->isSpam($request)) {
            return $this->thanks();
        }

        $v = $request->validate([
            'type' => ['required', Rule::in(['vehicle', 'contact'])],
            'car_slug' => ['nullable', 'string', 'exists:cars,slug'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:190'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30'],
            'subject' => ['nullable', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:5000'],
            'part_ex_reg' => ['nullable', 'string', 'max:12'],
        ]);

        $enquiry = Enquiry::create([
            'type' => $v['type'],
            'car_id' => isset($v['car_slug']) ? Car::where('slug', $v['car_slug'])->value('id') : null,
            'name' => $v['name'],
            'email' => $v['email'] ?? null,
            'phone' => $v['phone'] ?? null,
            'subject' => $v['subject'] ?? null,
            'message' => $v['message'] ?? null,
            'details' => array_filter(['Part exchange reg' => isset($v['part_ex_reg']) ? strtoupper($v['part_ex_reg']) : null]) ?: null,
            'ip' => $request->ip(),
        ]);

        $this->notify($enquiry);

        return $this->thanks();
    }

    /** POST /api/v1/valuations — sell / part exchange form, with optional photos. */
    public function valuation(Request $request): JsonResponse
    {
        if ($this->isSpam($request)) {
            return $this->thanks();
        }

        $v = $request->validate([
            'mode' => ['required', Rule::in(['sell', 'part_exchange'])],
            'registration' => ['required', 'string', 'max:12'],
            'mileage' => ['required', 'string', 'max:20'],
            'service_history' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:190'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:30'],
            'interested_in' => ['nullable', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:5000'],
            'photos' => ['nullable', 'array', 'max:10'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:12288'],
        ]);

        $photos = collect($request->file('photos', []))
            ->map(fn ($file) => $file->store('valuations/'.now()->format('Y/m'), 'public'))
            ->all();

        $enquiry = Enquiry::create([
            'type' => 'valuation',
            'name' => $v['name'],
            'email' => $v['email'] ?? null,
            'phone' => $v['phone'] ?? null,
            'subject' => $v['mode'] === 'sell' ? 'Sell my car' : 'Part exchange',
            'message' => $v['message'] ?? null,
            'details' => array_filter([
                'Wants to' => $v['mode'] === 'sell' ? 'Sell outright' : 'Part exchange',
                'registration' => strtoupper(preg_replace('/\s+/', ' ', trim($v['registration']))),
                'Mileage' => $v['mileage'],
                'Service history' => $v['service_history'] ?? null,
                'Interested in' => $v['interested_in'] ?? null,
            ]),
            'photos' => $photos ?: null,
            'ip' => $request->ip(),
        ]);

        $this->notify($enquiry);

        return $this->thanks();
    }

    /** Hidden "website" field humans never fill, plus a minimum time on page. */
    protected function isSpam(Request $request): bool
    {
        if (filled($request->input('website'))) {
            return true;
        }
        $started = (int) $request->input('_t', 0);

        return $started > 0 && (now()->getTimestampMs() - $started) < 2500;
    }

    protected function notify(Enquiry $enquiry): void
    {
        $to = Setting::get('notifications.email') ?: Setting::get('business.email');
        if (! $to) {
            return;
        }
        try {
            Mail::to($to)->send(new NewEnquiry($enquiry->load('car')));
        } catch (\Throwable $e) {
            Log::warning('Enquiry email failed: '.$e->getMessage());
        }
    }

    protected function thanks(): JsonResponse
    {
        return response()->json(['ok' => true, 'message' => 'Thanks, we\'ll be in touch shortly.'], 201);
    }
}

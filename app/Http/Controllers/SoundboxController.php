<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\SoundEvent;
use App\Services\SoundService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Soundbox web: HP atau tablet membuka /soundbox, memasukkan token perangkat sekali (disimpan di localStorage),
 * lalu menanyakan event baru tiap 2 detik. Tiap request sekaligus heartbeat, jadi panel tahu perangkat mana yang
 * terputus.
 */
class SoundboxController extends Controller
{
    public function page(): View
    {
        return view('soundbox');
    }

    public function events(Request $request): JsonResponse
    {
        $device = $this->device($request);
        if (! $device) {
            return response()->json(['ok' => false, 'message' => 'Token perangkat tidak valid atau perangkat dinonaktifkan.'], 401);
        }

        $after = (int) $request->query('after', 0);
        $latestId = (int) SoundEvent::query()->max('id');

        $recent = SoundEvent::query()->latest('id')->limit(10)->get();

        // pertama kali tersambung: jangan membacakan tumpukan lama, cukup kirim posisi terakhir
        $events = $after <= 0 ? collect() : SoundEvent::query()
            ->where('id', '>', $after)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->orderBy('id')
            ->limit(20)
            ->get()
            ->filter(fn (SoundEvent $e) => $e->kind->value === 'test' || $device->wantsKind($e->kind->value))
            ->values();

        return response()->json([
            'ok' => true,
            'device' => ['name' => $device->name],
            'latest_id' => $latestId,
            'events' => $events->map(fn (SoundEvent $e) => $this->present($e))->all(),
            'recent' => $recent->map(fn (SoundEvent $e) => $this->present($e))->all(),
        ]);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        $device = $this->device($request);

        return response()->json(['ok' => (bool) $device], $device ? 200 : 401);
    }

    public function test(Request $request, SoundService $sound): JsonResponse
    {
        $device = $this->device($request);
        if (! $device) {
            return response()->json(['ok' => false], 401);
        }

        $event = $sound->test();

        return response()->json(['ok' => true, 'event' => $this->present($event)]);
    }

    private function device(Request $request): ?Device
    {
        $device = Device::findByToken($request->bearerToken());
        if ($device) {
            $device->forceFill([
                'last_seen_at' => now(),
                'last_ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 300),
            ])->saveQuietly();
        }

        return $device;
    }

    /** @return array<string, mixed> */
    private function present(SoundEvent $e): array
    {
        return [
            'id' => $e->id,
            'kind' => $e->kind->value,
            'label' => $e->kind->getLabel(),
            'amount' => $e->amount,
            'text' => $e->text,
            'at' => $e->created_at?->format('H:i:s'),
        ];
    }
}

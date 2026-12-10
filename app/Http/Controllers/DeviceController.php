<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function index()
    {
        $devices = Device::with('currentSlide')->orderByDesc('last_seen_at')->get();

        // Which slides each device plays: active, targeted at it (or at every device) and matching its orientation.
        $slides = \App\Models\Slide::playlist()->get();
        $now = now();
        $playlists = $devices->mapWithKeys(fn (Device $d) => [
            $d->id => $slides->filter(fn ($s) => $s->showsOn($d, $d->effectiveOrientation()))
                ->map(fn ($s) => [
                    'slide' => $s,
                    'on_air' => $s->scheduleState($now) === 'on',
                    'only_here' => (bool) $s->device_ids,
                ])->values(),
        ]);

        return view('admin.devices', compact('devices', 'playlists'));
    }

    /** Small JSON feed so the devices page can refresh online status without reloading. */
    public function status()
    {
        return Device::with('currentSlide')->get()->map(fn (Device $d) => [
            'id' => $d->id,
            'online' => $d->isOnline(),
            'last_seen' => $d->last_seen_at?->diffForHumans(),
            'showing' => $d->currentSlide ? ($d->currentSlide->name ?: \Illuminate\Support\Str::limit($d->currentSlide->title, 40)) : null,
            'ip' => $d->ip,
            'storage' => $d->storageText(),
            'storage_low' => $d->storageLow(),
        ]);
    }

    public function update(Request $request, Device $device)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:100',
            'orientation' => 'nullable|in:landscape,portrait,portrait-ccw',
            // loop | shuffle | fixed:<channel 1-9>
            'play' => ['nullable', 'regex:/^(loop|shuffle|fixed:[1-9])$/'],
        ]);
        $play = explode(':', $data['play'] ?? ($device->play_mode === 'fixed' ? 'fixed:'.$device->play_channel : ($device->play_mode ?: 'loop')));
        $device->update([
            'name' => ($data['name'] ?? null) ?: null,
            'orientation' => $data['orientation'] ?? null,
            'play_mode' => $play[0],
            'play_channel' => isset($play[1]) ? (int) $play[1] : null,
        ]);

        return back()->with('status', 'บันทึกแล้ว — ทีวีจะเปลี่ยนตามภายใน 5 วินาที');
    }

    public function command(Request $request, Device $device)
    {
        $data = $request->validate(['command' => 'required|in:reload,identify,clear']);
        $device->update(['command' => $data['command']]);

        $msg = ['reload' => 'สั่งโหลดหน้าจอใหม่แล้ว', 'identify' => 'สั่งแสดงชื่อเครื่องบนจอแล้ว',
            'clear' => 'สั่งล้างข้อมูลในกล่องแล้ว (ไฟล์จะโหลดใหม่จากเซิร์ฟเวอร์)'][$data['command']];

        return back()->with('status', $msg.' — เครื่องจะทำภายใน 5 วินาที (ถ้าออนไลน์อยู่)');
    }

    public function commandAll(Request $request)
    {
        $data = $request->validate(['command' => 'required|in:reload,identify']);
        Device::query()->update(['command' => $data['command']]);

        return back()->with('status', 'ส่งคำสั่งไปทุกเครื่องแล้ว');
    }

    public function destroy(Device $device)
    {
        $device->delete();

        return back()->with('status', 'ลบเครื่องออกจากรายการแล้ว (ถ้ายังเปิดอยู่จะกลับมาเองเมื่อเชื่อมต่อครั้งถัดไป)');
    }
}

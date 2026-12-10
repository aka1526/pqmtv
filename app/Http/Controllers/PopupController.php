<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Popup;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class PopupController extends Controller
{
    private const UPLOAD_DIR = 'uploads/popups';

    public function index()
    {
        $ongoing = Popup::ongoing()->orderBy('starts_at')->get();
        $history = Popup::whereNotNull('ends_at')->where('ends_at', '<=', now())
            ->orderByDesc('ends_at')->limit(15)->get();
        $devices = Device::orderBy('name')->orderBy('id')->get();

        return view('admin.popups', compact('ongoing', 'history', 'devices'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'style' => 'required|in:fullscreen,center,banner',
            'message' => 'nullable|string|max:1000|required_without:image_file',
            'text_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'bg_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'font_size' => 'required|integer|min:20|max:300',
            'image_file' => 'nullable|file|mimes:jpg,jpeg,png,webp,gif|max:20480',
            'start_mode' => 'required|in:now,later',
            'starts_at' => 'nullable|required_if:start_mode,later|date',
            'duration' => 'required|integer|min:0|max:10080',   // minutes, 0 = until stopped
            'target' => 'required|in:all,selected',
            'device_ids' => 'nullable|array|required_if:target,selected',
            'device_ids.*' => 'integer|exists:devices,id',
        ], [
            'message.required_without' => 'กรุณาใส่ข้อความ หรือเลือกรูปภาพ',
            'starts_at.required_if' => 'กรุณาเลือกเวลาเริ่ม',
            'device_ids.required_if' => 'กรุณาเลือกเครื่องอย่างน้อย 1 เครื่อง',
        ]);

        $start = $data['start_mode'] === 'later' ? Carbon::parse($data['starts_at']) : now();
        $popup = new Popup([
            'style' => $data['style'],
            'message' => $data['message'] ?? null,
            'text_color' => $data['text_color'],
            'bg_color' => $data['bg_color'],
            'font_size' => $data['font_size'],
            'chime' => $request->boolean('chime'),
            'starts_at' => $start,
            'ends_at' => $data['duration'] > 0 ? $start->copy()->addMinutes((int) $data['duration']) : null,
            'device_ids' => $data['target'] === 'selected' ? array_map('intval', $data['device_ids']) : null,
        ]);

        if ($file = $request->file('image_file')) {
            $dir = public_path(self::UPLOAD_DIR);
            if (! is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $name = Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension() ?: $file->extension());
            $file->move($dir, $name);
            $popup->image = self::UPLOAD_DIR.'/'.$name;
        }
        $popup->save();

        return redirect()->route('popups.index')->with('status', $start->gt(now())
            ? 'ตั้งเวลาข้อความด่วนแล้ว — จะขึ้นจอ '.$start->format('d/m/Y H:i')
            : 'ส่งข้อความด่วนแล้ว — จะขึ้นจอภายใน 5 วินาที');
    }

    /** End now (keeps it in the history list so it can be re-sent). */
    public function stop(Popup $popup)
    {
        $popup->update(['ends_at' => now()]);

        return back()->with('status', 'หยุดข้อความด่วนแล้ว');
    }

    public function stopAll()
    {
        Popup::ongoing()->update(['ends_at' => now()]);

        return back()->with('status', 'หยุดข้อความด่วนทั้งหมดแล้ว');
    }

    /** Send the same message again, now, for the same length of time. */
    public function resend(Popup $popup)
    {
        $copy = $popup->replicate();
        $minutes = $popup->ends_at ? max(1, (int) round($popup->starts_at->diffInMinutes($popup->ends_at))) : 0;
        $copy->starts_at = now();
        $copy->ends_at = $minutes ? now()->addMinutes($minutes) : null;
        if ($popup->image && is_file(public_path($popup->image))) {
            $copy->image = self::UPLOAD_DIR.'/'.Str::uuid()->toString().'.'.pathinfo($popup->image, PATHINFO_EXTENSION);
            copy(public_path($popup->image), public_path($copy->image));
        }
        $copy->save();

        return back()->with('status', 'ส่งซ้ำแล้ว');
    }

    public function destroy(Popup $popup)
    {
        if ($popup->image && str_starts_with($popup->image, self::UPLOAD_DIR.'/') && is_file(public_path($popup->image))) {
            @unlink(public_path($popup->image));
        }
        $popup->delete();

        return back()->with('status', 'ลบแล้ว');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\SusResponse;
use App\Services\SusService;
use Illuminate\Http\Request;

class SusController extends Controller
{
    /** The ten standard SUS statements (Brooke, 1996). Odd = positive, even = negative. */
    public const ITEMS = [
        'I think that I would like to use this system frequently.',
        'I found the system unnecessarily complex.',
        'I thought the system was easy to use.',
        'I think that I would need the support of a technical person to be able to use this system.',
        'I found the various functions in this system were well integrated.',
        'I thought there was too much inconsistency in this system.',
        'I would imagine that most people would learn to use this system very quickly.',
        'I found the system very cumbersome to use.',
        'I felt very confident using the system.',
        'I needed to learn a lot of things before I could get going with this system.',
    ];

    /** Cookie set after a response, so the same browser is not counted twice. */
    private const DONE_COOKIE = 'ps_sus_done';

    public function form(Request $request)
    {
        $type = $request->user()?->isDriver() ? 'driver' : 'passenger';
        return view('sus.form', ['items' => self::ITEMS, 'type' => $type, 'done' => $this->alreadyAnswered($request)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'respondent_type' => 'required|in:passenger,driver',
            'answers' => 'required|array|size:10',
            'answers.*' => 'required|integer|between:1,5',
            'device_token' => ['nullable', 'string', 'regex:/^[A-Za-z0-9-]{16,64}$/'],
        ]);
        if ($this->alreadyAnswered($request, $data['device_token'] ?? null)) {
            return redirect()->route('sus')->withErrors(['answers' => 'This phone or account has already answered the survey. Thank you.']);
        }
        ksort($data['answers']);
        $answers = array_values($data['answers']);

        SusResponse::create([
            'respondent_type' => $data['respondent_type'],
            'user_id' => $request->user()?->id,
            'device_token' => $data['device_token'] ?? null,
            'answers' => $answers,
            'score' => SusService::score($answers),   // equation 9
        ]);
        return redirect()->route('sus.thanks')->withCookie(cookie()->forever(self::DONE_COOKIE, '1'));
    }

    public function thanks()
    {
        return view('sus.thanks');
    }

    private function alreadyAnswered(Request $request, ?string $device = null): bool
    {
        if ($request->cookie(self::DONE_COOKIE) === '1') {
            return true;
        }
        if ($request->user() && SusResponse::where('user_id', $request->user()->id)->exists()) {
            return true;
        }
        return $device !== null && SusResponse::where('device_token', $device)->exists();
    }
}

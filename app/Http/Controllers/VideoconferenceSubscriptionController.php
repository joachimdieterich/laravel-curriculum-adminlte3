<?php

namespace App\Http\Controllers;

use App\Helpers\QRCodeHelper;
use App\Videoconference;
use App\VideoconferenceSubscription;
use Carbon\Carbon;
use Gate;

class VideoconferenceSubscriptionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return array|void
     */
    public function index()
    {
        $tokens = null;
        if (request()->wantsJson()) {
            $tokenCodes = VideoconferenceSubscription::where('videoconference_id', request('videoconference_id'))
                ->where('sharing_token', '!=', null)
                ->get();

            foreach ($tokenCodes as $token) {
                $tokens[] = [
                    'token' => $token,
                    'qr'    => new QRCodeHelper()
                        ->generateQRCodeByString(
                            config('app.url') . '/videoconferences/' . request('videoconference_id') . '/token?sharing_token=' . $token->sharing_token
                        ),
                ];
            }

            return [
                'tokens'        => $tokens ?? [],
                'subscriptions' => Videoconference::find(request('videoconference_id'))
                    ?->subscriptions()
                    ?->with('subscribable')
                    ->whereHasMorph('subscribable', '*', function ($q, $type) {
                        if ($type == 'App\\User') {
                            $q->whereNot('id', config('app.guest_user_id'));
                        }
                    })->get(),
            ];
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return VideoconferenceSubscription
     */
    public function store()
    {
        $input           = $this->validateRequest();
        $videoconference = Videoconference::select('id')->find($input['model_id']);
        abort_unless(Gate::allows('videoconference_create') && $videoconference->isAccessible(), 403);

        $subscribe = VideoconferenceSubscription::updateOrCreate([
            'videoconference_id' => $videoconference->id,
            'subscribable_type'  => $input['subscribable_type'],
            'subscribable_id'    => $input['subscribable_id'],
            'due_date'           => is_null($input['expire_date'])
                ? $input['expire_date']
                : Carbon::parse($input['expire_date'])->toDateTimeString(),
        ], [
            'editable' => $input['editable'] ?? false,
            'owner_id' => auth()->user()->id,
        ]);
        $subscribe->save();

        return $subscribe->with('videoconference:id,meetingName,bannerColor,owner_id')->with('subscribable')->find($subscribe->id);
    }

    /**
     * Update the specified resource in storage.
     *
     * @return array|void
     */
    public function update(VideoconferenceSubscription $videoconferenceSubscription)
    {
        abort_unless((Gate::allows('videoconference_edit') and $videoconferenceSubscription->isAccessible()), 403);
        $input = $this->validateRequest();

        $videoconferenceSubscription->update([
            'editable' => $input['editable'] ?? false,
            'owner_id' => auth()->user()->id,
        ]);

        if (request()->wantsJson()) {
            return ['editable' => $videoconferenceSubscription->editable];
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return array|void
     */
    public function destroy(VideoconferenceSubscription $videoconferenceSubscription)
    {
        abort_unless((Gate::allows('videoconference_delete') and $videoconferenceSubscription->isAccessible()), 403);

        if (request()->wantsJson()) {
            return ['message' => $videoconferenceSubscription->delete()];
        }
    }

    public function expel()
    {
        $input = $this->validateRequest();
        $vc    = Videoconference::select('id')->find($input['videoconference_id']);
        abort_unless(Gate::allows('videoconference_delete') && $vc->isAccessible(), 403);

        VideoconferenceSubscription::where([
            'videoconference_id' => $vc->id,
            'subscribable_id'    => $input['subscribable_id'],
            'subscribable_type'  => $input['subscribable_type'],
        ])->delete();
    }

    protected function validateRequest()
    {
        return request()->validate([
            'subscribable_type'  => 'sometimes|string',
            'subscribable_id'    => 'sometimes|integer',
            'editable'           => 'sometimes',
            'videoconference_id' => 'sometimes|integer',
            'model_id'           => 'sometimes',
            'expire_date'        => 'sometimes|nullable|date_format:Y-m-d\TH:i:s.vP',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Helpers\QRCodeHelper;
use App\Kanban;
use App\KanbanSubscription;
use App\User;
use Carbon\Carbon;
use Gate;

class KanbanSubscriptionController extends Controller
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
            $tokenCodes = KanbanSubscription::where('kanban_id', request('kanban_id'))
                ->where('sharing_token', '!=', null)
                ->get();

            foreach ($tokenCodes as $token) {
                $tokens[] = [
                    'token' => $token,
                    'qr'    => (new QRCodeHelper)
                        ->generateQRCodeByString(
                            config('app.url') . '/kanbans/' . request('kanban_id') . '/token?sharing_token=' . $token->sharing_token
                        ),
                ];
            }

            return [
                'tokens'        => $tokens ?? [],
                'subscriptions' => Kanban::find(request('kanban_id'))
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
     * @return KanbanSubscription
     */
    public function store()
    {
        $input  = $this->validateRequest();
        $kanban = Kanban::select('id')->find($input['model_id']);
        abort_unless(Gate::allows('kanban_create') && $kanban->isAccessible(), 403);

        $subscribe = KanbanSubscription::updateOrCreate([
            'kanban_id'         => $kanban->id,
            'subscribable_type' => $input['subscribable_type'],
            'subscribable_id'   => $input['subscribable_id'],
            'due_date'          => is_null($input['expire_date'])
                ? $input['expire_date']
                : Carbon::parse($input['expire_date'])->toDateTimeString(),
        ], [
            'editable' => $input['editable'] ?? false,
            'owner_id' => auth()->user()->id,
        ]);
        $subscribe->save();

        return $subscribe->with('kanban')->with('subscribable')->find($subscribe->id);
    }

    /**
     * Update the specified resource in storage.
     *
     * @return array|void
     */
    public function update(KanbanSubscription $kanbanSubscription)
    {
        abort_unless((Gate::allows('kanban_edit') and $kanbanSubscription->isAccessible()), 403);
        $input = $this->validateRequest();

        $kanbanSubscription->update([
            'editable' => $input['editable'] ?? false,
            'owner_id' => auth()->user()->id,
        ]);

        if (request()->wantsJson()) {
            return ['editable' => $kanbanSubscription->editable];
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return array|void
     */
    public function destroy(KanbanSubscription $kanbanSubscription)
    {
        abort_unless((Gate::allows('kanban_delete') and $kanbanSubscription->isAccessible()), 403);

        /** @var User $subscriber */
        $subscriber = $kanbanSubscription->subscribable;
        $is_user    = get_class($subscriber) == User::class;
        if ($is_user && $subscriber->sharing_token != null) {
            $subscriber->delete();
        }
        $result = $kanbanSubscription->delete();

        if (request()->wantsJson()) {
            return ['message' => $result];
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function expel()
    {
        $input  = $this->validateRequest();
        $kanban = Kanban::select('id')->find($input['kanban_id']);
        abort_unless(Gate::allows('kanban_create') && $kanban->isAccessible(), 403);

        KanbanSubscription::where([
            'kanban_id'         => $kanban->id,
            'subscribable_type' => $input['subscribable_type'],
            'subscribable_id'   => $input['subscribable_id'],
        ])->delete();
    }

    protected function validateRequest()
    {
        return request()->validate([
            'subscribable_type' => 'sometimes|string',
            'subscribable_id'   => 'sometimes|integer',
            'kanban_id'         => 'sometimes|integer',
            'model_id'          => 'sometimes|integer',
            'editable'          => 'sometimes',
            'expire_date'       => 'sometimes|nullable|date_format:Y-m-d\TH:i:s.vP',
        ]);
    }
}

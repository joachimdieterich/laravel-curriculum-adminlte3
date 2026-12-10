<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\KanbanController;
use App\Http\Controllers\LogbookController;
use App\Kanban;
use App\KanbanSubscription;
use App\Curriculum;
use App\CurriculumSubscription;
use App\LogbookSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use App\User;
use App\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class MoodleApiController extends Controller
{
    public function getModelTypes()
    {
        $modelTypes = [
            [
                "model" => "App\Curriculum",
                "url"   => "/curricula",
                "title"	=> trans('global.curriculum.title'),
            ],
            [
                "model" => "App\TerminalObjective",
                "url"	=> "/terminalObjectives",
                "title"	=> trans('global.terminalObjective.title'),
            ],
            [
                "model" => "App\EnabingObjective",
                "url"	=> "/enablingObjectives",
                "title"	=> trans('global.enablingObjective.title'),
            ],
            [
                "model" => "App\Logbook",
                "url"	=> "/logbooks",
                "title"	=> trans('global.logbook.title'),
            ],
            [
                "model" => "App\Kanban",
                "url"	=> "/kanbans",
                "title"	=> trans('global.kanban.title'),
            ]
        ];

        return $modelTypes;
    }

    public function getCurricula(Request $request)
    {
        $input = $this->validateRequest();
        $user_id = User::select('id')->where('common_name', $input['common_name'])->first()->id;

        //return $user->first()->curricula(['curricula.id', 'curricula.title']);

        return Curriculum::select('id', 'title')
            ->without('owner')
            ->where('type_id', 1)
            ->orWhere('owner_id', $user_id)
            ->get()
            ->makeHidden(['is_favourited']);
    }

    public function getTerminalObjectives(\App\Curriculum $curriculum,Request $request)
    {
        $this->validateRequest();
        $user = User::where('common_name', request()->input('common_name'));
        Auth::loginUsingId($user->first()->id);
        $curriculum->isAccessible();

        return $curriculum->terminalObjectives()
            ->with('enablingObjectives')
            ->get();
        //return $curriculum->terminalObjectives->map->only('id', 'title');
    }

    public function getEnablingObjectivesByTerminalObjectiveId(\App\TerminalObjective $terminalObjective, Request $request)
    {
        $this->validateRequest();
        $user = User::where('common_name', request()->input('common_name'));
        Auth::loginUsingId($user->first()->id);
        $terminalObjective->curriculum->isAccessible();

        return $terminalObjective->enablingObjectives->map->only('id', 'title');
    }

    public function getEnablingObjectives(\App\Curriculum $curriculum, Request $request)
    {
        $validator = Validator::make(request()->all(), [
            'common_name' => 'required|string|exists:users,common_name',
        ]);

        if ($validator->fails()) return response()->json('User with given common_name does not exist', 400);

        $common_name = $validator->validated()['common_name'];

        $user = User::select('id')->where('common_name', $common_name)->first();
        Auth::loginUsingId($user->id);

        if (!$curriculum->isAccessible()) return response()->json('Curriculum is not accessible for this user', 403);

        return $curriculum->enablingObjectives()
            ->select('id', 'title', 'terminal_objective_id')
            ->without(['terminalObjective', 'level'])
            ->get();
    }

    public function getLogbooks(Request $request)
    {
        $user = User::where('common_name', request('common_name'));
        $user = Auth::loginUsingId($user->first()->id);


        /*$logbooks = Logbook::where('owner_id', $user->id )
                        ->select('id', 'title')->get()
                        ->merge(
                            $user->logbooks()
                            ->select('logbooks.id', 'title')->get()
                        );*/
        $logbooks = (new LogbookController())->getLogbooks()->get(); //get all accessible logbooks

        return $logbooks->map->only('id', 'title')->unique('id');
    }

    public function getKanbans(Request $request)
    {
        $userId = User::select('id')->where('common_name', request('common_name'))->first()->id;
        Auth::loginUsingId($userId);

        return getSubscribedModels(Kanban::select('id', 'title'))->get();
    }

    public function getKanbanLink(Request $request)
    {
        if (empty(request('title'))) return response()->json("Missing required field 'title'", 400);
        if (!Kanban::where('id', request('id'))->exists()) return response()->json('Kanban not found', 404);

        $editable = request('editable') ?? false;
        if (gettype($editable) === 'string') $editable = ($editable === 'true' || $editable === '1');

        $token = KanbanSubscription::firstOrCreate(
            [
                'kanban_id' => request('id'),
                'title'     => request('title'),
            ],
            [
                'subscribable_type' => 'App\User',
                'subscribable_id'   => config('app.guest_user_id'),
                'owner_id'          => config('app.guest_user_id'),
                'sharing_token'     => \Illuminate\Support\Str::uuid(),
                'editable'          => $editable,
            ]
        )->sharing_token;

        $url = config('app.url') . '/kanbans/' . request('id') . '/token?sharing_token=' . $token;

        return response()->json($url);
    }

    public function getCourse(Request $request)
    {
        $validator = Validator::make(request()->all(), [
            'group_cn'      => 'required|string',
            'curriculum_id' => 'required|integer',
        ]);

        if ($validator->fails()) return response()->json($validator->messages(), 400);

        $input = $validator->getData();
        
        $group_id = Group::select('id')->where('common_name', $input['group_cn'])->first()?->id;
        if ($group_id === null) return response()->json(['error' => 'Group not found'], 404);

        $course_id = CurriculumSubscription::select('id')
            ->where([
                'curriculum_id'     => $input['curriculum_id'],
                'subscribable_type' => 'App\\Group',
                'subscribable_id'   => $group_id,
            ])
            ->first()?->id;

        if ($course_id === null) return response()->json(['error' => 'No existing course'], 404);

        return response()->json($course_id);
    }

    public function getGroups(Request $request)
    {
        $user = User::where('common_name', request('common_name'));
        $user = Auth::loginUsingId($user->first()->id);

        $groups = $user->groups()
            ->select('groups.id', 'groups.title')->get();

        return $groups->map->only('id', 'title')->unique('id');
    }

    public function enrolToGroup(Request $request)
    {
        $input = $this->validateRequest();

        if (empty($input['groups']) or empty($input['common_name'])) {
            return response()->json('Group common_names and user common_name are required', 400);
        }

        if (gettype($input['groups']) == 'string') $input['groups'] = json_decode($input['groups'], true);
        if (!empty($input['logbooks']) and gettype($input['logbooks']) == 'string') $input['logbooks'] = json_decode($input['logbooks'], true);
        if (!empty($input['kanbans']) and gettype($input['kanbans']) == 'string') $input['kanbans'] = json_decode($input['kanbans'], true);

        $groups = Group::whereIn('common_name', $input['groups'])->pluck('id');
        $owner = User::where('common_name', $input['common_name'])->first()->id;
        $response = [];

        foreach($groups AS $group_id)
        {
            // enrol to curricula
            // foreach($input['curricula'] AS $curriculum_id)
            // {
            //     $response['groups'] = Group::findOrFail($group_id)->curricula()->syncWithoutDetaching($curriculum_id);
            // }

            // enrol to logbooks
            if (!empty($input['logbooks'])) {
                $logbooks = [];

                foreach($input['logbooks'] AS $logbook_id)
                {
                    $subscribe = LogbookSubscription::updateOrCreate([
                        'logbook_id' => $logbook_id,
                        'subscribable_type' => "App\Group",
                        'subscribable_id' => $group_id,
                    ], [
                        'editable' => $input['editable'] ?? false,
                        'owner_id' => $owner,
                    ]);
                    array_push($logbooks, $subscribe);
                }

                $response['logbooks'] = $logbooks;
            }

            // enrol to kanbans
            if (!empty($input['kanbans'])) {
                $kanbans = [];

                foreach($input['kanbans'] AS $kanban_id)
                {
                    $subscribe = KanbanSubscription::updateOrCreate([
                        'kanban_id' => $kanban_id,
                        'subscribable_type' => "App\Group",
                        'subscribable_id' => $group_id,
                    ], [
                        'editable' => $input['editable'] ?? false,
                        'owner_id' => $owner,
                    ]);
                    array_push($kanbans, $subscribe);
                }

                $response['kanbans'] = $kanbans;
            }
        }

        return response()->json($response);
    }
    public function deleteGroup(Request $request)
    {
        if (getOAuthClientId() !== (int)\App\Config::where('key', 'moodle-client-id')->first()?->value) {
            return response()->json(['error' => 'Method not allowed'], 403);
        }

        $validator = Validator::make(request()->all(), [
            'common_name' => 'required|string|exists:groups',
        ]);

        if ($validator->fails()) return response()->json($validator->messages(), 404);

        $common_name = $validator->validated()['common_name'];

        return response()->json(Group::where('common_name', $common_name)->first()->delete());
    }

    public function enrolUsers(Request $request)
    {
        $input    = $this->validateRequest();
        $validate = $this->checkEnrolExpelInput($input);

        if ($validate instanceof JsonResponse) return $validate;

        [$input, $users, $trainers] = $validate;

        $groups       = null;
        $create_count = 0;

        if (!empty($input['groups'])) {
            $groups = Group::whereIn('common_name', $input['groups'])->get(['id', 'common_name']);
            // if not every common_name has a corresponding group
            if (count($groups) != count($input['groups'])) {
                // first check if organization is provided and exists
                if (empty($input['organization'])) {
                    return response()->json('Organization-common_name is required when enrolling users to groups', 400);
                }
    
                $organization = \App\Organization::select('id')->where('common_name', $input['organization'])->first();
                if (empty($organization)) {
                    return response()->json('Organization with common_name `'.$input['organization'].'` not found', 400);
                }

                $missing = array_diff($input['groups'], $groups->pluck('common_name')->toArray());
                foreach ($missing as $common_name) {
                    // create new group
                    $new_group = Group::create([
                        'title'           => $common_name,
                        'common_name'     => $common_name,
                        'grade_id'        => 999, // default grade
                        'period_id'       => 1, // default period
                        'organization_id' => $organization->id,
                    ]);

                    $groups->push($new_group);
                }
            }

            // enrol users to groups
            foreach ($groups as $group) {
                $user_ids = $users->pluck('id')->toArray();
                $group->users()->syncWithoutDetaching($user_ids);

                $trainer_ids = $trainers->pluck('id')->toArray();
                $group->users()->syncWithPivotValues($trainer_ids, ['evaluator' => true], false);

                $create_count += count($user_ids) + count($trainer_ids);
            }
        }

        // set subscription-type based on whether groups were provided or not
        [$model, $subscribable_type] = $groups !== null
            ? [$groups, "App\Group"]
            : [$users->merge($trainers), "App\User"];

        if (!empty($input['kanbans'])) {
            // create subscriptions for kanbans
            foreach ($input['kanbans'] as $kanban_id) {
                // check if kanban exists
                $owner_id = Kanban::select('owner_id')->find($kanban_id)?->owner_id;
                if (empty($owner_id)) return response()->json('Kanban with ID '.$kanban_id.' not found', 400);

                foreach ($model as $subscribable) {
                    KanbanSubscription::updateOrCreate([
                        'kanban_id' => $kanban_id,
                        'subscribable_type' => $subscribable_type,
                        'subscribable_id' => $subscribable->id,
                    ], [
                        'editable' => $input['editable'] ?? false,
                        'owner_id' => $owner_id,
                    ]);

                    $create_count++;
                }
            }
        }

        if (!empty($input['curricula'])) {
            // create subscriptions for curricula
            foreach ($input['curricula'] as $curriculum_id) {
                // check if curricula exists
                $owner_id = Curriculum::select('owner_id')->find($curriculum_id)?->owner_id;
                if (empty($owner_id)) return response()->json('Curriculum with ID '.$curriculum_id.' not found', 400);

                foreach ($model as $subscribable) {
                    CurriculumSubscription::updateOrCreate([
                        'curriculum_id' => $curriculum_id,
                        'subscribable_type' => $subscribable_type,
                        'subscribable_id' => $subscribable->id,
                    ], [
                        'owner_id' => $owner_id,
                    ]);

                    $create_count++;
                }
            }
        }

        return response()->json(['count' => $create_count]);
    }

    public function expelUsers(Request $request)
    {
        $input    = $this->validateRequest();
        $validate = $this->checkEnrolExpelInput($input);

        if ($validate instanceof JsonResponse) return $validate;

        [$input, $users] = $validate;
        $delete_count    = 0;

        if (!empty($input['groups'])) {
            $groups = Group::select('id')->whereIn('common_name', $input['groups'])->get();
            foreach ($groups as $group) { // missing groups can be ignored
                $delete_count += $group->users()->detach($users->pluck('id')->toArray());
            }
        }

        if (!empty($input['kanbans'])) {
            foreach ($input['kanbans'] as $kanban_id) {
                // check if kanban exists
                $owner_id = Kanban::select('owner_id')->find($kanban_id)?->owner_id;
                if (empty($owner_id)) return response()->json('Kanban with ID '.$kanban_id.' not found', 400);

                $delete_count += KanbanSubscription::where([
                    'kanban_id' => $kanban_id,
                    'subscribable_type' => "App\User",
                ])
                ->whereIn('subscribable_id', $users->pluck('id')->toArray())
                ->delete();
            }
        }

        if (!empty($input['curricula'])) {
            foreach ($input['curricula'] as $curriculum_id) {
                // check if curriculum exists
                $owner_id = Curriculum::select('owner_id')->find($curriculum_id)?->owner_id;
                if (empty($owner_id)) return response()->json('Curriculum with ID '.$curriculum_id.' not found', 400);

                $delete_count += CurriculumSubscription::where([
                    'curriculum_id' => $curriculum_id,
                    'subscribable_type' => "App\User",
                ])
                ->whereIn('subscribable_id', $users->pluck('id')->toArray())
                ->delete();
            }
        }

        return response()->json(['count' => $delete_count]);
    }

    protected function checkEnrolExpelInput(array $input): array|JsonResponse
    {
        // either users or trainers (for enrolment) need to be provided
        if (empty($input['users']) && empty($input['trainers'])) {
            return response()->json('No users (common_name) provided', 400);
        }
        if (empty($input['kanbans']) and empty($input['curricula']) and empty($input['groups'])) {
            return response()->json('At least one model needs to be provided (kanbans/curricula/groups)', 400);
        }

        // parse fields to arrays if they are strings
        if (!empty($input['users']) && gettype($input['users']) == 'string') {
            $input['users'] = json_decode($input['users'], true);
        }
        // trainers are optional for enrolment, but ignored for expulsion
        if (!empty($input['trainers']) && gettype($input['trainers']) == 'string') {
            $input['trainers'] = json_decode($input['trainers'], true);
        }
        if (!empty($input['groups']) && gettype($input['groups']) == 'string') {
            $input['groups'] = json_decode($input['groups'], true);
        }
        if (!empty($input['kanbans']) && gettype($input['kanbans']) == 'string') {
            $input['kanbans'] = json_decode($input['kanbans'], true);
        }
        if (!empty($input['curricula']) && gettype($input['curricula']) == 'string') {
            $input['curricula'] = json_decode($input['curricula'], true);
        }

        $users    = User::whereIn('common_name', $input['users']    ?? [])->get(['id', 'common_name']);
        $trainers = User::whereIn('common_name', $input['trainers'] ?? [])->get(['id', 'common_name']);
        // if not every common_name has a corresponding user, return those
        if (!empty($input['users']) && count($users) != count($input['users'])) {
            $missing = array_diff($input['users'], $users->pluck('common_name')->toArray());
            return response()->json('Users with common names ['.implode(', ', $missing).'] not found', 400);
        }

        // check trainers separately
        if (!empty($input['trainers']) && count($trainers) != count($input['trainers'])) {
            $missing = array_diff($input['trainers'], $trainers->pluck('common_name')->toArray());
            return response()->json('Trainers with common names ['.implode(', ', $missing).'] not found', 400);
        }

        return [$input, $users, $trainers];
    }

    protected function validateRequest()
    {
        return request()->validate([
            'common_name'   => 'sometimes|string',
            'users'         => is_array(request()->input('users')) ? 'sometimes|array' : 'sometimes|string',
            'trainers'      => is_array(request()->input('trainers')) ? 'sometimes|array' : 'sometimes|string',
            'groups'        => is_array(request()->input('groups')) ? 'sometimes|array' : 'sometimes|string',
            'organization'  => 'sometimes|string',
            'curricula'     => is_array(request()->input('curricula')) ? 'sometimes|array' : 'sometimes|string',
            'logbooks'      => 'sometimes|array',
            'kanbans'       => is_array(request()->input('kanbans')) ? 'sometimes|array' : 'sometimes|string',
            'editable'      => 'sometimes|boolean',
        ]);
    }
}
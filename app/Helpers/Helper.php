<?php

use App\Config;
use App\Medium;
use App\MediumSubscription;
use App\Tag;
use App\User;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Yajra\DataTables\DataTables;

if (! function_exists('getEntriesForSelect2ByModel')) {
    /**
     * helper function to paginate on select2 fields
     *
     * @param  string|array  $field  one or multiple fields to search term
     * @param  string  $orderby
     * @param  string  $text
     * @return JsonResponse
     */
    function getEntriesForSelect2ByModel($model, $field = 'title', $orderby = 'title', $text = 'title', $id = 'id')
    {
        $input = request()->validate([
            'page'     => 'sometimes|integer',
            'term'     => 'sometimes|string|max:255|nullable',
            'selected' => 'sometimes|nullable',
        ]);

        if (request()->has('selected')) {
            // dump($input['selected']);
            // dump($model::whereIn($id, (array)$input['selected'])->get());
            return response()->json($model::whereIn($id, explode(',', $input['selected']))->get());
        } else {
            $page        = $input['page'] ?? 1;
            $resultCount = 25;

            $offset = ($page - 1) * $resultCount;

            $term = $input['term'];

            $count = $model::where(   // count all enties FIRST with filter to get pagination working
                function ($query) use ($field, $term) {
                    foreach ((array) $field as $f) {
                        $query->orWhere($f, 'LIKE', '%' . $term . '%');
                    }
                })
                ->count();

            $entries = $model::where(
                function ($query) use ($field, $term) {
                    foreach ((array) $field as $f) {
                        $query->orWhere($f, 'LIKE', '%' . $term . '%');
                    }
                })
                ->orderBy($orderby)
                ->skip($offset)
                ->take($resultCount)
                ->get([DB::raw($id . ' as id,' . $text . ' as text')]); // match given $text and $id to get proper values

            $endCount  = $offset + $resultCount;
            $morePages = $count > $endCount;

            $results = [
                'results'    => $entries,
                'pagination' => [
                    'more' => $morePages,
                ],
            ];

            return response()->json($results);
        }

    }
}

if (! function_exists('getEntriesForSelect2ByCollection')) {
    /**
     * helper function to paginate on select2 fields. Actually needs a Builder instead of a Collection
     *
     * @param  string  $table
     * @param  string|array  $field  one or multiple table-columns to filter by
     * @param  string  $orderby
     * @param  string  $text
     * @param  string  $id  column to use as id
     * @return JsonResponse
     */
    function getEntriesForSelect2ByCollection($collection, $table = '', $field = 'title', $orderby = 'title', $text = 'title', $id = 'id')
    {
        $input = request()->validate([
            'page'     => 'sometimes|integer',
            'term'     => 'sometimes|string|max:255|nullable',
            'selected' => 'sometimes|nullable',
        ]);

        if (request()->has('selected')) {
            return response()->json($collection->whereIn($table . $id, (array) $input['selected'])->get());
        } else {
            $page        = $input['page'];
            $resultCount = 25;

            $offset = ($page - 1) * $resultCount;

            $term = $input['term'];

            $count = $collection->where(  // count all entries FIRST with filter to get pagination working
                function ($query) use ($field, $term) {
                    foreach ((array) $field as $f) {
                        $query->orWhere($f, 'LIKE', '%' . $term . '%');
                    }
                })
                ->count();

            // where-clause is kept from count-builder
            $entries = $collection
                ->orderBy($orderby)
                ->skip($offset)
                ->take($resultCount)
                ->select([$table . $id, DB::raw($text . ' as text')])
                ->get();

            $endCount  = $offset + $resultCount;
            $morePages = $count > $endCount;

            $results = [
                'results'    => $entries,
                'pagination' => [
                    'more' => $morePages,
                ],
            ];

            return response()->json($results);
        }
    }
}

if (! function_exists('getEntriesForSelect2ByCollectionAlternative')) {
    /**
     * helper function to paginate on select2 fields. Actually needs a Collection, not a Builder
     *
     * @param  string  $table
     * @param  string|array  $field  one or multiple table-columns to filter by
     * @param  string  $orderby
     * @param  string  $text
     * @param  string  $id  column to use as id
     * @return JsonResponse
     */
    function getEntriesForSelect2ByCollectionAlternative($collection, $table = '', $field = 'title', $orderby = 'title', $text = 'title', $id = 'id')
    {
        $input = request()->validate([
            'page'     => 'sometimes|integer',
            'term'     => 'sometimes|string|max:255|nullable',
            'selected' => 'sometimes|nullable',
        ]);

        if (request()->has('selected')) {
            return response()->json($collection->whereIn($table . $id, (array) $input['selected'])->values());
        }

        $page        = $input['page'];
        $resultCount = 25;

        $offset = ($page - 1) * $resultCount;

        $term       = strtolower($input['term']); // str_contains is case-sensitive
        $allEntries = $collection->filter(function ($obj) use ($field, $term) {
            // if any match is true, return the entry
            return array_any(
                (array) $field,
                function ($f) use ($obj, $term) {
                    return str_contains(strtolower($obj->{$f}), $term);
                }
            );
        });

        $count = count($allEntries);

        $entries = $allEntries
            ->sortBy($orderby, SORT_NATURAL)
            ->skip($offset)
            ->take($resultCount)
            ->select([$table . $id, $text])
            ->map(function ($entry) use ($table, $id, $text) {
                return [
                    'id'   => $entry[$table . $id],
                    'text' => $entry[$text],
                ];
            })
            ->values();

        $endCount  = $offset + $resultCount;
        $morePages = $count > $endCount;

        $results = [
            'results'    => $entries,
            'pagination' => [
                'more' => $morePages,
            ],
        ];

        return response()->json($results);
    }
}

if (! function_exists('getSubscribedModels')) {
    /**
     * generalized function to get all entries of a model that are subscribed to the user
     *
     * @param  string|Builder  $model  either model::class or a builder-instance, e.g. $user->kanbans()
     * @param  bool  $withOwned  also get entries owned by the user
     */
    function getSubscribedModels($model, $withOwned = true): Builder
    {
        // parse model to a query-builder if classname is given
        if (is_string($model)) {
            $model = $model::query();
        }

        $hasDueDate = Schema::hasColumn($model->getModel()->subscriptions()->getRelated()->getTable(), 'due_date');

        $model->where(function ($query) use ($withOwned, $hasDueDate) {
            $query->whereHas('subscriptions', function ($subquery) use ($hasDueDate) {
                if ($hasDueDate) {
                    $subquery->where(function ($dateQuery) {
                        $dateQuery->where('due_date', '>=', now())
                            ->orWhereNull('due_date');
                    });
                }

                $subquery->where(function ($subscribableQuery) {
                    $subscribableQuery->where([
                        'subscribable_type' => 'App\\User',
                        'subscribable_id'   => auth()->user()->id,
                    ])->orWhere(function ($q) {
                        $q->where('subscribable_type', 'App\\Group')
                            ->whereIn('subscribable_id', auth()->user()->groups()->pluck('groups.id'));
                    })->orWhere(function ($q) {
                        $q->where('subscribable_type', 'App\\Organization')
                            ->whereIn('subscribable_id', auth()->user()->organizations()->pluck('organizations.id'));
                    });
                });
            });

            if ($withOwned) {
                $query->orWhere('owner_id', auth()->user()->id);
            }
        });

        return $model;
    }
}

if (! function_exists('getDataTableWithEntries')) {
    /**
     * helper function to get all entries for select2 fields
     *
     * @param  Builder  $query  the model query to use, e.g. Kanban::select() or $user->kanbans() (without get()!)
     * @param  bool  $hasTags  does the model have tags?
     * @param  bool  $global  include resources that are globally available (e.g. for Curricula)
     */
    function getDataTableWithEntries($query, bool $hasTags = false, bool $global = false): JsonResponse
    {
        $withOwned      = false;
        $withSubscribed = false;
        $tags           = $hasTags ? request('tags') ?? [] : null;
        $negativeTags   = $hasTags ? request('negativeTags') ?? [] : null;

        // requests from /groups/{id} only need entries that are shared with the group
        if (request()->has(['group_id'])) {
            $group_id = request()->validate([
                'group_id' => 'required|integer',
            ])['group_id'];

            $query->whereHas('subscriptions', function ($q) use ($group_id) {
                $q->where([
                    'subscribable_type' => 'App\\Group',
                    'subscribable_id'   => $group_id,
                ]);
            });
        } else {
            // set flags based on TabList-filter
            switch (request('filter')) {
                case 'admin':
                    if (!is_admin()) {
                        abort(403);
                    }
                    // don't add any constraints, just return all entries for admins
                    break;
                case 'owner':           $withOwned = true;
                    break;
                case 'shared_with_me':  $withSubscribed = true;
                    break;
                case 'shared_by_me':    $query->where('owner_id', auth()->user()->id)->whereHas('subscriptions');
                    break;
                case 'by_organization': $query->whereHas('subscriptions', function ($query) {
                    $query->where([
                        'subscribable_type' => 'App\\Organization',
                        'subscribable_id'   => auth()->user()->current_organization_id,
                    ]);
                });
                    break;
                case 'all':             $withSubscribed = $withOwned = true;
                    break;
                case 'hidden':          $withSubscribed = $withOwned = true;
                    $tags[] = Tag::findFromString(trans('global.tag.hidden.singular'))?->id ?? 0;
                    break;
                case 'favourite':
                default:                $withSubscribed = $withOwned = true;
                    if ($hasTags) {
                        $tags[] = Tag::findFromString(trans('global.tag.favourite.singular'))?->id ?? 0;
                    }
                    break;
            }
        }

        try {
            if ($withSubscribed) {
                $query = getSubscribedModels($query, $withOwned);
            } elseif ($withOwned) {
                $query->orWhere('owner_id', auth()->user()->id);
            } // only get owned entries

            if ($global && request('filter') === 'all') {
                $query->orWhere('type_id', 1);
            }

            // only apply tag-filters if model has tags
            if ($hasTags) {
                $query->with(['tags' => function ($query) {
                    $query->select('id', 'name', 'slug')
                        ->where('user_id', auth()->user()->id);
                }]);

                $favouriteTagId = Tag::findFromString(trans('global.tag.favourite.singular'))?->id ?? 0;
                $hiddenTagId    = Tag::findFromString(trans('global.tag.hidden.singular'))?->id ?? 0;
                $tableName      = $query->getModel()->getTable();
                $modelName      = $query->getModel()::class;

                // append is_favourite and is_hidden as separate fields
                // we do it this way, because the built-in function would fire a separate query for each entry
                $query->addSelect(
                    DB::raw('EXISTS(select 1 from `taggables`
                        where `taggables`.`tag_id` = ' . $favouriteTagId . '
                        and `taggables`.`taggable_id` = `' . $tableName . '`.`id`
                        and `taggables`.`taggable_type` = \'' . $modelName . '\'
                    ) AS is_favourited'),
                    DB::raw('EXISTS(select 1 from `taggables`
                        where `taggables`.`tag_id` = ' . $hiddenTagId . '
                        and `taggables`.`taggable_id` = `' . $tableName . '`.`id`
                        and `taggables`.`taggable_type` = \'' . $modelName . '"\'
                    ) AS is_hidden'),
                );

                // if hidden-tag is not explicitly included in search-tags, exclude hidden entries
                if ($hiddenTagId !== 0 && ! in_array($hiddenTagId, $tags)) {
                    $negativeTags[] = $hiddenTagId;
                }

                // apply filter
                if (! empty($tags)) {
                    $tagCollection = Tag::whereIn('id', $tags)->get();

                    // If tag filter was applied but the tag doesn't exist the result has to be empty
                    if ($tagCollection->isEmpty()) {
                        $query->withAllTags(new Tag(['id' => 0]));
                    } else {
                        $query->withAllTags($tagCollection);
                    }
                }

                // apply negative-filter
                if (! empty($negativeTags)) {
                    $negativeTagCollection = Tag::whereIn('id', $negativeTags)->get();

                    // If tag filter was applied but the tag doesn't exist the result has to be empty
                    if ($negativeTagCollection->isEmpty()) {
                        $query->withoutTags(new Tag(['id' => 0]));
                    } else {
                        $query->withoutTags($negativeTagCollection);
                    }
                }
            }

            // return description as raw, in case it contains HTML
            return DataTables::of($query)->rawColumns(['description'])->make(true);
        } catch (Throwable $th) {
            return response()->json([
                'error'   => 'An error occurred while fetching the data.',
                'message' => $th->getMessage(),
            ], 500);
        }
    }
}

if (! function_exists('copyMediumSubscription')) {
    /**
     * helper function to copy a MediumSubscription to another model
     * 
     * @param  MediumSubscription  $subscription
     * @param  string  $model  the model class to copy the subscription to (e.g. 'App\\Kanban')
     * @param  int  $modelId  the id of the model to copy the subscription to
     */
    function copyMediumSubscription(MediumSubscription $subscription, string $model, int $modelId): void
    {
        $usage = null;

        // if Medium is external, we need to create a new usage
        if (! is_null($subscription->additional_data)) {
            $usage = app(App\Plugins\Repositories\edusharing\Edusharing::class)->createUsage(
                $model,
                $modelId,
                $subscription->additional_data['nodeId'],
                $subscription->medium()->pluck('owner_id')->first()
            );
        }

        $subscription->replicate()->fill([
            'subscribable_id' => $modelId,
            'owner_id'        => auth()->user()->id,
            'additional_data' => $usage,
        ])->save();
    }
}

if (! function_exists('format_select_input')) {

    /**
     * helper function for selects
     * if input is an array, it returns the first value of array
     * else it returns the input
     *
     * returns integer
     */
    function format_select_input($input)
    {
        if (is_array($input)) {
            return Arr::first($input);
        } else {
            return $input;
        }
    }
}
if (! function_exists('getImmediateChildrenByTagName')) {
    /**
     * Traverse an elements children and collect those nodes that
     * have the tagname specified in $tagName. Non-recursive
     * Source: http://stackoverflow.com/questions/3049648/php-domelementgetelementsbytagname-anyway-to-get-just-the-immediate-matching
     *
     * @param  string  $tagName
     * @return array
     */
    function getImmediateChildrenByTagName(DOMElement $element, $tagName)
    {
        $result = [];
        foreach ($element->childNodes as $child) {
            if ($child instanceof DOMElement && $child->tagName == $tagName) {
                $result[] = $child;
            }
        }

        return $result;
    }
}

if (! function_exists('relativeToAbsolutePaths')) {
    function relativeToAbsolutePaths($input)
    {
        return preg_replace_callback(
            '/<img\s+[^>]*(src="\/media\/(.*?)")(\s+[^>]*)?[^>]*>/mi',
            function ($match) {
                $media = Medium::find($match[2]);

                if (! file_exists($media->absolutePath())) {
                    return ''; // "<!--File does not exist-->"; //todo: remove from db?
                }
                if ($media !== null) {
                    return str_replace($match[1], 'src="' . $media->absolutePath() . '"', $match[0]);
                } else {
                    return ''; // "<!--Image not available-->";
                }
            },
            $input
        );
    }
}

if (! function_exists('str_singular')) {

    /**
     * helper function str_singular() translator to Str::singular
     */
    function str_singular($param)
    {
        return Str::singular($param);
    }
}

if (! function_exists('starts_with')) {

    /**
     * helper function starts_with() translator to Str::startsWith()
     */
    function starts_with($param1, $param2)
    {
        return Str::startsWith($param1, $param2);
    }
}

if (! function_exists('ends_with')) {

    /**
     * helper function starts_with() translator to Str::endsWith()
     */
    function ends_with($param1, $param2)
    {
        return Str::endsWith($param1, $param2);
    }
}

if (! function_exists('camel_case')) {

    /**
     * helper function camel_case() translator to Str::camel()
     */
    function camel_case($param)
    {
        return Str::camel($param);
    }
}

if (! function_exists('str_limit')) {

    /**
     * helper function str_limit() translator to Str::limit()
     */
    function str_limit($param1, $param2)
    {
        return Str::limit($param1, $param2);
    }
}

if (! function_exists('str_contains')) {

    /**
     * helper function str_contains() translator to Str::contains()
     */
    function str_contains($param1, $param2)
    {
        return Str::contains($param1, $param2);
    }
}

if (! function_exists('is_dir_empty')) {
    function is_dir_empty($dir)
    {
        if (! is_readable($dir)) {
            return null;
        }

        return count(scandir($dir)) == 2;
    }
}

if (! function_exists('find_all_files')) {
    function find_all_files($dir)
    {
        $result = [];
        $root   = scandir($dir);
        foreach ($root as $value) {
            if ($value === '.' || $value === '..') {
                continue;
            }
            if (is_file("$dir/$value")) {
                $result[] = "$dir/$value";

                continue;
            }
            foreach (find_all_files("$dir/$value") as $value) {
                $result[] = $value;
            }
        }

        return $result;
    }
}

if (! function_exists('now_online')) {
    function now_online()
    {

        // Get time session life time from config.
        $time = time() - (config('session.lifetime') * 60);

        // Total login users (user can be log on 2 devices will show once.)
        $totalActiveUsers = DB::table('sessions')
            ->where('last_activity', '>=', $time)->
         count(DB::raw('DISTINCT user_id'));

        return $totalActiveUsers;
    }
}

if (! function_exists('today_online')) {
    function today_online()
    {
        $time = time() - (24 * 60 * 60); // 24 Hours

        // Total login users (user can be log on 2 devices will show once.)
        $totalActiveUsers = DB::table('sessions')
            ->where('last_activity', '>=', $time)->
         count(DB::raw('DISTINCT user_id'));

        return $totalActiveUsers;
    }
}

if (! function_exists('is_admin')) {
    function is_admin(?User $user = null): bool
    {
        $user = $user ?? auth()->user();

        return $user?->role()?->id === 1;
    }
}

if (! function_exists('is_creator')) {
    function is_creator()
    {
        return auth()->user()?->role()->id == 2;
    }
}

if (! function_exists('is_schooladmin')) {
    function is_schooladmin()
    {
        return auth()->user()?->role()->id == 4;
    }
}

if (! function_exists('is_teacher')) {
    function is_teacher()
    {
        return auth()->user()?->role()->id == 5;
    }
}

if (! function_exists('is_student')) {
    function is_student()
    {
        return auth()->user()?->role()->id == 6;
    }
}

if (! function_exists('is_parent')) {
    function is_parent()
    {
        return auth()->user()?->role()->id == 7;
    }
}

if (! function_exists('is_guest')) {
    function is_guest()
    {
        return auth()->user()?->role()->id == 8;
    }
}

if (! function_exists('checkForEmbeddedMedia')) {

    function checkForEmbeddedMedia($model, $field = 'description')
    {
        preg_match_all('/src="\\/media\\/(.+?)"/s', $model->{$field}, $matches, PREG_SET_ORDER, 0);
        foreach ($matches as $match) {
            subscribeMediaToModel($model, Medium::find($match[1]));
        }
    }

    function subscribeMediaToModel($model, $medium)
    {
        $subscribe = MediumSubscription::updateOrCreate([
            'medium_id'         => $medium->id,
            'subscribable_type' => get_class($model),
            'subscribable_id'   => $model->id,
        ], [
            'sharing_level_id' => 1, // has to be global = 1
            'visibility'       => 1, // has to be public  = 1
            'owner_id'         => auth()->user()->id,
        ]);
        $subscribe->save();
    }
}

if (! function_exists('str_replace_special_chars')) {
    function str_replace_special_chars($string)
    {
        $replace = [
            '&lt;'   => '', '&gt;' => '', '&#039;' => '', '&amp;' => '',
            '&quot;' => '', 'À' => 'A', 'Á' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'Ae',
            '&Auml;' => 'A', 'Å' => 'A', 'Ā' => 'A', 'Ą' => 'A', 'Ă' => 'A', 'Æ' => 'Ae',
            'Ç'      => 'C', 'Ć' => 'C', 'Č' => 'C', 'Ĉ' => 'C', 'Ċ' => 'C', 'Ď' => 'D', 'Đ' => 'D',
            'Ð'      => 'D', 'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'Ē' => 'E',
            'Ę'      => 'E', 'Ě' => 'E', 'Ĕ' => 'E', 'Ė' => 'E', 'Ĝ' => 'G', 'Ğ' => 'G',
            'Ġ'      => 'G', 'Ģ' => 'G', 'Ĥ' => 'H', 'Ħ' => 'H', 'Ì' => 'I', 'Í' => 'I',
            'Î'      => 'I', 'Ï' => 'I', 'Ī' => 'I', 'Ĩ' => 'I', 'Ĭ' => 'I', 'Į' => 'I',
            'İ'      => 'I', 'Ĳ' => 'IJ', 'Ĵ' => 'J', 'Ķ' => 'K', 'Ł' => 'L', 'Ľ' => 'L',
            'Ĺ'      => 'L', 'Ļ' => 'L', 'Ŀ' => 'L', 'Ñ' => 'N', 'Ń' => 'N', 'Ň' => 'N',
            'Ņ'      => 'N', 'Ŋ' => 'N', 'Ò' => 'O', 'Ó' => 'O', 'Ô' => 'O', 'Õ' => 'O',
            'Ö'      => 'Oe', '&Ouml;' => 'Oe', 'Ø' => 'O', 'Ō' => 'O', 'Ő' => 'O', 'Ŏ' => 'O',
            'Œ'      => 'OE', 'Ŕ' => 'R', 'Ř' => 'R', 'Ŗ' => 'R', 'Ś' => 'S', 'Š' => 'S',
            'Ş'      => 'S', 'Ŝ' => 'S', 'Ș' => 'S', 'Ť' => 'T', 'Ţ' => 'T', 'Ŧ' => 'T',
            'Ț'      => 'T', 'Ù' => 'U', 'Ú' => 'U', 'Û' => 'U', 'Ü' => 'Ue', 'Ū' => 'U',
            '&Uuml;' => 'Ue', 'Ů' => 'U', 'Ű' => 'U', 'Ŭ' => 'U', 'Ũ' => 'U', 'Ų' => 'U',
            'Ŵ'      => 'W', 'Ý' => 'Y', 'Ŷ' => 'Y', 'Ÿ' => 'Y', 'Ź' => 'Z', 'Ž' => 'Z',
            'Ż'      => 'Z', 'Þ' => 'T', 'à' => 'a', 'á' => 'a', 'â' => 'a', 'ã' => 'a',
            'ä'      => 'ae', '&auml;' => 'ae', 'å' => 'a', 'ā' => 'a', 'ą' => 'a', 'ă' => 'a',
            'æ'      => 'ae', 'ç' => 'c', 'ć' => 'c', 'č' => 'c', 'ĉ' => 'c', 'ċ' => 'c',
            'ď'      => 'd', 'đ' => 'd', 'ð' => 'd', 'è' => 'e', 'é' => 'e', 'ê' => 'e',
            'ë'      => 'e', 'ē' => 'e', 'ę' => 'e', 'ě' => 'e', 'ĕ' => 'e', 'ė' => 'e',
            'ƒ'      => 'f', 'ĝ' => 'g', 'ğ' => 'g', 'ġ' => 'g', 'ģ' => 'g', 'ĥ' => 'h',
            'ħ'      => 'h', 'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ī' => 'i',
            'ĩ'      => 'i', 'ĭ' => 'i', 'į' => 'i', 'ı' => 'i', 'ĳ' => 'ij', 'ĵ' => 'j',
            'ķ'      => 'k', 'ĸ' => 'k', 'ł' => 'l', 'ľ' => 'l', 'ĺ' => 'l', 'ļ' => 'l',
            'ŀ'      => 'l', 'ñ' => 'n', 'ń' => 'n', 'ň' => 'n', 'ņ' => 'n', 'ŉ' => 'n',
            'ŋ'      => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'oe',
            '&ouml;' => 'oe', 'ø' => 'o', 'ō' => 'o', 'ő' => 'o', 'ŏ' => 'o', 'œ' => 'oe',
            'ŕ'      => 'r', 'ř' => 'r', 'ŗ' => 'r', 'š' => 's', 'ù' => 'u', 'ú' => 'u',
            'û'      => 'u', 'ü' => 'ue', 'ū' => 'u', '&uuml;' => 'ue', 'ů' => 'u', 'ű' => 'u',
            'ŭ'      => 'u', 'ũ' => 'u', 'ų' => 'u', 'ŵ' => 'w', 'ý' => 'y', 'ÿ' => 'y',
            'ŷ'      => 'y', 'ž' => 'z', 'ż' => 'z', 'ź' => 'z', 'þ' => 't', 'ß' => 'ss',
            'ſ'      => 'ss', 'ый' => 'iy', 'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G',
            'Д'      => 'D', 'Е' => 'E', 'Ё' => 'YO', 'Ж' => 'ZH', 'З' => 'Z', 'И' => 'I',
            'Й'      => 'Y', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N', 'О' => 'O',
            'П'      => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'У' => 'U', 'Ф' => 'F',
            'Х'      => 'H', 'Ц' => 'C', 'Ч' => 'CH', 'Ш' => 'SH', 'Щ' => 'SCH', 'Ъ' => '',
            'Ы'      => 'Y', 'Ь' => '', 'Э' => 'E', 'Ю' => 'YU', 'Я' => 'YA', 'а' => 'a',
            'б'      => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo',
            'ж'      => 'zh', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l',
            'м'      => 'm', 'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's',
            'т'      => 't', 'у' => 'u', 'ф' => 'f', 'х' => 'h', 'ц' => 'c', 'ч' => 'ch',
            'ш'      => 'sh', 'щ' => 'sch', 'ъ' => '', 'ы' => 'y', 'ь' => '', 'э' => 'e',
            'ю'      => 'yu', 'я' => 'ya',
        ];

        $string = str_replace(array_keys($replace), $replace, $string);

        return $string;
    }
}
if (! function_exists('limiter')) {
    /**
     * Check for Limit based on params
     *
     * @param  string  $referenceable_type
     * @param  mixed  $referenceable_id
     * @param  string  $key
     * @param  string  $model
     * @param  string  $model_key
     * @return bool
     */
    function limiter($referenceable_type = 'App\\Role', $referenceable_id = 1, $key = 'logbook_limiter', $model = 'App\Logbook', $model_key = 'owner_id')
    {
        $limit = optional(Config::where([
            ['referenceable_type', '=', $referenceable_type],
            ['referenceable_id', '=', $referenceable_id],
            ['key', '=', $key],
        ])->get()->first())->value ?: -1;

        return ($limit == -1)
            ? true
            : $model::where($model_key, auth()->user()->id)
                ->get()
                ->count() < $limit;
    }
}

if (! function_exists('getOAuthClientId')) {
    /**
     * Decodes bearer-token and returns its Client-ID
     *
     * @return int|null
     */
    function getOAuthClientId()
    {
        if (request()->bearerToken() === null) {
            return null;
        }

        return (int) JWT::decode(
            request()->bearerToken(),
            new Key(
                File::get(storage_path('oauth-public.key')),
                'RS256'
            )
        )->aud;
    }
}

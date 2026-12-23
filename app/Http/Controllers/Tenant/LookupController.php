<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Account search for the account picker: about 1 KB per keystroke batch, no list downloaded up front. */
class LookupController extends Controller
{
    public function accounts(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $types = array_filter(explode(',', (string) $request->query('types', '')));

        $rows = Account::query()
            ->where('is_active', true)
            ->when($types, fn ($w) => $w->whereIn('type', $types), fn ($w) => $w->where(fn ($w) => $w->where('is_system', false)->orWhere('system_key', Account::WALK_IN)))
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($w) use ($q) {
                    if (ctype_digit($q)) {
                        $w->where('number', $q)->orWhere('phone', 'like', "%{$q}%");
                    }
                    // every word, in any order; ي and ی, ك and ک count as the same letter
                    $w->orWhere(function ($w) use ($q) {
                        foreach (preg_split('/\s+/u', strtr($q, ['ي' => 'ی', 'ك' => 'ک'])) as $word) {
                            $w->whereRaw("replace(replace(name, 'ي', 'ی'), 'ك', 'ک') like ?", ["%{$word}%"]);
                        }
                    });
                });
            })
            ->orderByRaw('number = ? desc', [ctype_digit($q) ? $q : -1])
            ->orderBy('name')
            ->limit(12)
            ->get(['id', 'number', 'name', 'phone', 'type']);

        return response()->json($rows->map(fn ($a) => ['id' => $a->id, 'n' => $a->number, 'name' => $a->name, 'phone' => $a->phone, 'type' => __('account.'.$a->type)]));
    }
}

<?php

namespace App\Services\Central;

use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * A look inside one client's books for the control panel: read only, straight from the client's own database,
 * handed back as plain rows so nothing touches that database after the look is over.
 */
class Peek
{
    public const PER_PAGE = 40;

    /** group => [section => [label, icon]] in the order of the client's own menu. */
    public const SECTIONS = [
        'Company' => ['overview' => ['Overview', 'home'], 'accounts' => ['Accounts', 'users'], 'cash' => ['Cash', 'cash']],
        'Daily work' => ['transactions' => ['Journal', 'journal'], 'exchanges' => ['Exchange', 'exchange'], 'hawalas' => ['Hawala', 'send'], 'expenses' => ['Expenses', 'receipt']],
        'Administration' => ['users' => ['Users', 'lock'], 'activity' => ['Audit log', 'clock']],
    ];

    public static function has(string $section): bool
    {
        foreach (self::SECTIONS as $items) {
            if (isset($items[$section])) {
                return true;
            }
        }

        return false;
    }

    /** @param  array{from?:string,to?:string,q?:string,page?:int}  $f */
    public function section(Tenant $tenant, string $section, array $f = []): array
    {
        return $tenant->run(function () use ($section, $f) {
            $db = DB::connection();
            $codes = $db->table('currencies')->orderBy('id')->pluck('code', 'id')->all();
            $data = match ($section) {
                'accounts' => $this->accounts($db, $codes, $f),
                'cash' => $this->cash($db, $codes),
                'transactions' => $this->transactions($db, $codes, $f, null),
                'expenses' => $this->transactions($db, $codes, $f, 'expense'),
                'exchanges' => $this->exchanges($db, $codes, $f),
                'hawalas' => $this->hawalas($db, $codes, $f),
                'users' => $this->users($db),
                'activity' => $this->activity($db, $f),
                default => $this->overview($db, $codes),
            };

            return $data + ['codes' => $codes];
        });
    }

    private function range($query, string $column, array $f)
    {
        try {
            if (! empty($f['from'])) {
                $query->where($column, '>=', Carbon::parse($f['from'])->startOfDay());
            }
            if (! empty($f['to'])) {
                $query->where($column, '<=', Carbon::parse($f['to'])->endOfDay());
            }
        } catch (\Throwable) {
            // a date that cannot be read filters nothing
        }

        return $query;
    }

    private function page($query, array $f): array
    {
        $page = max(1, (int) ($f['page'] ?? 1));
        $total = (clone $query)->count();
        $rows = $query->forPage($page, self::PER_PAGE)->get()->map(fn ($r) => (array) $r)->all();

        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => max(1, (int) ceil($total / self::PER_PAGE))];
    }

    private function overview($db, array $codes): array
    {
        $bal = $db->table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')
            ->whereIn('a.type', ['customer', 'saraf', 'bank'])
            ->selectRaw('b.currency_id, SUM(GREATEST(b.credit_total - b.debit_total, 0)) owe, SUM(GREATEST(b.debit_total - b.credit_total, 0)) owed, COUNT(*) n')
            ->groupBy('b.currency_id')->get()->keyBy('currency_id');
        $cash = $db->table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')->where('a.system_key', 'cash_main')
            ->selectRaw('b.currency_id, b.debit_total - b.credit_total v')->pluck('v', 'currency_id');
        $positions = [];
        foreach ($codes as $id => $code) {
            if (isset($bal[$id]) || isset($cash[$id])) {
                $positions[] = ['code' => $code, 'owe' => (string) ($bal[$id]->owe ?? 0), 'owed' => (string) ($bal[$id]->owed ?? 0), 'cash' => (string) ($cash[$id] ?? 0)];
            }
        }
        $days = $db->table('transactions')->where('status', 'posted')->where('posted_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(posted_at) d, COUNT(*) n')->groupBy('d')->pluck('n', 'd');
        $chart = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $chart[] = ['d' => $d, 'n' => (int) ($days[$d] ?? 0)];
        }

        return [
            'positions' => $positions,
            'counts' => [
                'accounts' => $db->table('accounts')->where('is_system', false)->count(),
                'transactions' => $db->table('transactions')->where('status', 'posted')->count(),
                'today' => $db->table('transactions')->where('status', 'posted')->whereDate('posted_at', now()->toDateString())->count(),
                'deleted' => $db->table('transactions')->where('status', 'voided')->count(),
                'pending' => $db->table('hawalas')->where('status', 'pending')->count(),
                'users' => $db->table('users')->count(),
            ],
            'first' => $db->table('transactions')->min('posted_at'),
            'last' => $db->table('transactions')->max('created_at'),
            'chart' => $chart,
            'recent' => $this->transactions($db, $codes, ['page' => 1], null, 8)['rows'],
        ];
    }

    private function accounts($db, array $codes, array $f): array
    {
        $q = trim((string) ($f['q'] ?? ''));
        $query = $db->table('accounts')->where('is_system', false)
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('number', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")))
            ->orderBy('type')->orderBy('name')->select('id', 'number', 'type', 'name', 'phone', 'is_active', 'created_at');
        $out = $this->page($query, $f);
        $ids = array_column($out['rows'], 'id');
        $bal = $db->table('account_balances')->whereIn('account_id', $ids)->selectRaw('account_id, currency_id, credit_total - debit_total v')->get()->groupBy('account_id');
        $used = [];
        foreach ($out['rows'] as &$r) {
            $r['balances'] = [];
            foreach ($bal[$r['id']] ?? [] as $b) {
                if ((float) $b->v != 0.0) {
                    $r['balances'][$b->currency_id] = (string) $b->v;
                    $used[$b->currency_id] = true;
                }
            }
        }
        unset($r);
        $out['columns'] = array_intersect_key($codes, $used);

        return $out;
    }

    private function cash($db, array $codes): array
    {
        $rows = $db->table('account_balances as b')->join('accounts as a', 'a.id', '=', 'b.account_id')->whereIn('a.type', ['cash', 'bank'])
            ->selectRaw('a.name, a.type, b.currency_id, b.debit_total - b.credit_total v, b.line_count n')->orderBy('a.type')->orderBy('a.name')->get()
            ->map(fn ($r) => ['name' => $r->name, 'type' => $r->type, 'code' => $codes[$r->currency_id] ?? '', 'v' => (string) $r->v, 'n' => (int) $r->n])
            ->filter(fn ($r) => (float) $r['v'] != 0.0)->values()->all();

        return ['rows' => $rows];
    }

    private function transactions($db, array $codes, array $f, ?string $type, ?int $limit = null): array
    {
        $q = trim((string) ($f['q'] ?? ''));
        $query = $db->table('transaction_lines as l')->join('transactions as t', 't.id', '=', 'l.transaction_id')->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->leftJoin('users as u', 'u.id', '=', 't.created_by')->where('t.status', 'posted')
            ->when($type, fn ($w) => $w->where('t.type', $type)->where('a.type', 'expense'))
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('a.name', 'like', "%$q%")->orWhere('t.description', 'like', "%$q%")->orWhere('t.number', 'like', "%$q%")->orWhere('l.debit', 'like', "%$q%")->orWhere('l.credit', 'like', "%$q%")))
            ->orderByDesc('t.posted_at')->orderByDesc('l.id')
            ->select('t.number', 't.type', 't.posted_at', 't.description', 'a.name as account', 'a.number as account_no', 'l.currency_id', 'l.debit', 'l.credit', 'u.name as user');
        $this->range($query, 't.posted_at', $f);
        if ($limit) {
            return ['rows' => $query->limit($limit)->get()->map(fn ($r) => (array) $r)->all()];
        }

        return $this->page($query, $f);
    }

    private function exchanges($db, array $codes, array $f): array
    {
        $q = trim((string) ($f['q'] ?? ''));
        $query = $db->table('exchanges as e')->leftJoin('accounts as a', 'a.id', '=', 'e.account_id')->leftJoin('users as u', 'u.id', '=', 'e.created_by')
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('a.name', 'like', "%$q%")->orWhere('e.number', 'like', "%$q%")->orWhere('e.description', 'like', "%$q%")))
            ->orderByDesc('e.posted_at')->orderByDesc('e.id')
            ->select('e.number', 'e.posted_at', 'a.name as account', 'e.buy_currency_id', 'e.buy_amount', 'e.sell_currency_id', 'e.sell_amount', 'e.rate', 'e.profit_usd', 'e.status', 'u.name as user');

        return $this->page($this->range($query, 'e.posted_at', $f), $f);
    }

    private function hawalas($db, array $codes, array $f): array
    {
        $q = trim((string) ($f['q'] ?? ''));
        $query = $db->table('hawalas as h')->join('accounts as a', 'a.id', '=', 'h.partner_account_id')
            ->when($q !== '', fn ($w) => $w->where(fn ($w) => $w->where('a.name', 'like', "%$q%")->orWhere('h.number', 'like', "%$q%")->orWhere('h.sender_name', 'like', "%$q%")->orWhere('h.receiver_name', 'like', "%$q%")))
            ->orderByDesc('h.posted_at')->orderByDesc('h.id')
            ->select('h.number', 'h.direction', 'h.status', 'h.posted_at', 'a.name as saraf', 'h.sender_name', 'h.receiver_name', 'h.currency_id', 'h.amount', 'h.commission');

        return $this->page($this->range($query, 'h.posted_at', $f), $f);
    }

    private function users($db): array
    {
        $roles = $db->table('model_has_roles as m')->join('roles as r', 'r.id', '=', 'm.role_id')->select('m.model_id', 'r.name')->get()->groupBy('model_id');
        $rows = $db->table('users')->orderBy('id')->get()->map(fn ($u) => [
            'name' => $u->name, 'email' => $u->email, 'active' => (bool) ($u->is_active ?? true), 'last' => $u->last_seen_at ?? null, 'created' => $u->created_at,
            'roles' => collect($roles[$u->id] ?? [])->pluck('name')->implode(', '),
        ])->all();

        return ['rows' => $rows];
    }

    private function activity($db, array $f): array
    {
        $query = $db->table('activity_log as l')->leftJoin('users as u', 'u.id', '=', 'l.causer_id')->orderByDesc('l.id')
            ->select('l.created_at', 'l.log_name', 'l.description', 'l.properties', 'u.name as user');
        $out = $this->page($this->range($query, 'l.created_at', $f), $f);
        foreach ($out['rows'] as &$r) {
            $r['properties'] = json_decode((string) $r['properties'], true) ?: [];
        }

        return $out;
    }
}

<?php

namespace App\Support;

/**
 * Menus of the client app: the (short) sidebar, the quick-action bar, and the two hub pages that hold the rest
 * (Reports and Administration). One place, so the sidebar, the phone "More" page and the breadcrumbs agree.
 */
class Nav
{
    /** Sidebar items. @return list<array{route:string,icon:string,label:string,can:?string,match?:string}> */
    public static function main(): array
    {
        return [
            ['route' => 'dashboard', 'icon' => 'home', 'label' => __('Home'), 'can' => null],
            ['route' => 'accounts.index', 'icon' => 'users', 'label' => __('Accounts'), 'can' => 'accounts.view', 'match' => 'accounts.*'],
            ['route' => 'journal', 'icon' => 'journal', 'label' => __('Journal'), 'can' => 'accounts.view', 'match' => 'journal|entries.*'],
            ['route' => 'exchanges.index', 'icon' => 'exchange', 'label' => __('Exchange'), 'can' => 'exchanges.view', 'match' => 'exchanges.*'],
            ['route' => 'hawalas.index', 'icon' => 'send', 'label' => __('Hawala'), 'can' => 'hawalas.view', 'match' => 'hawalas.*'],
            ['route' => 'expenses.index', 'icon' => 'receipt', 'label' => __('Expenses'), 'can' => 'expenses.view', 'match' => 'expenses.*'],
            ['route' => 'reports', 'icon' => 'chart', 'label' => __('Reports'), 'can' => 'reports.view', 'match' => 'reports|reports.*'],
            ['route' => 'administration', 'icon' => 'gear', 'label' => __('Administration'), 'can' => 'administration', 'match' => 'administration|settings.*'],
        ];
    }

    /**
     * The sidebar, in the shape of the Fida Sarafi template: headings, single links and groups that open.
     * Only what the user may open is returned; a group with one child left becomes that child.
     *
     * @return list<array> ['heading' => text] | ['label','icon','url','current','badge'?] | ['label','icon','open','children' => [['label','url','current']]]
     */
    public static function tree(int $pendingIn = 0): array
    {
        $u = auth()->user();
        $can = fn (?string $p) => $p === null || ($p === 'administration' ? self::canAdminister() : $u->can($p));
        $is = fn (string ...$patterns) => request()->routeIs(...$patterns);
        $q = fn (string $key) => (string) request()->query($key, '');
        $link = fn (string $label, string $url, bool $current, ?string $perm = null) => $can($perm) ? ['label' => $label, 'url' => $url, 'current' => $current] : null;

        $raw = [
            ['label' => __('Dashboard'), 'icon' => 'gauge-high', 'url' => route('dashboard'), 'current' => $is('dashboard')],

            ['heading' => __('Daily work')],
            ['label' => __('Accounts'), 'icon' => 'address-book', 'children' => [
                $link(__('All accounts'), route('accounts.index'), ($is('accounts.index') && $q('type') === '') || $is('accounts.show', 'accounts.edit'), 'accounts.view'),
                $link(__('Customers'), route('accounts.index', ['type' => 'customer']), $is('accounts.index') && $q('type') === 'customer', 'accounts.view'),
                $link(__('Sarafs'), route('accounts.index', ['type' => 'saraf']), $is('accounts.index') && $q('type') === 'saraf', 'accounts.view'),
                $link(__('Banks'), route('accounts.index', ['type' => 'bank']), $is('accounts.index') && $q('type') === 'bank', 'accounts.view'),
                $link(__('New account'), route('accounts.create'), $is('accounts.create'), 'accounts.create'),
            ]],
            $can('accounts.view') ? ['label' => __('Journal'), 'icon' => 'book', 'url' => route('journal'), 'current' => $is('journal')] : null,
            $can('transactions.create') ? ['label' => __('Transactions'), 'icon' => 'right-left', 'url' => route('entries.create'), 'current' => $is('entries.create')] : null,
            ['label' => __('Exchange'), 'icon' => 'arrow-right-arrow-left', 'children' => [
                $link(__('Exchanges'), route('exchanges.index'), $is('exchanges.index'), 'exchanges.view'),
                $link(__('New exchange'), route('exchanges.create'), $is('exchanges.create'), 'exchanges.create'),
            ]],
            ['label' => __('Hawala'), 'icon' => 'paper-plane', 'badge' => $pendingIn, 'children' => [
                $link(__('Hawalas'), route('hawalas.index'), $is('hawalas.index'), 'hawalas.view'),
                $link(__('New hawala'), route('hawalas.create'), $is('hawalas.create'), 'hawalas.create'),
            ]],
            $u->can('expenses.view') || $u->can('expenses.create') ? ['label' => __('Expenses'), 'icon' => 'receipt', 'url' => route('expenses.index'), 'current' => $is('expenses.*')] : null,

            ['heading' => __('Reports')],
            ['label' => __('Reports'), 'icon' => 'chart-column', 'children' => [
                $link(__('All reports'), route('reports'), $is('reports'), 'reports.view'),
                $link(__('Cash'), route('reports.cash'), $is('reports.cash'), 'reports.view'),
                $link(__('Debtors'), route('reports.debtors'), $is('reports.debtors'), 'reports.view'),
                $link(__('Creditors'), route('reports.creditors'), $is('reports.creditors'), 'reports.view'),
                $link(__('Balance sheet'), route('reports.balance-sheet'), $is('reports.balance-sheet'), 'reports.view'),
                $link(__('Balances in dollars'), route('reports.usd-balances'), $is('reports.usd-balances'), 'reports.view'),
                $link(__('Account movements'), route('reports.movement'), $is('reports.movement'), 'reports.view'),
                $link(__('Commissions'), route('reports.commissions'), $is('reports.commissions'), 'reports.view'),
                $link(__('Closing balances'), route('reports.closing-balances'), $is('reports.closing-balances'), 'reports.view'),
                $link(__('Deleted entries'), route('reports.deleted'), $is('reports.deleted'), 'transactions.view_voided'),
                $link(__('Updated entries'), route('reports.updated'), $is('reports.updated'), 'transactions.view_voided'),
                $link(__('Profit & loss'), route('reports.profit'), $is('reports.profit'), 'reports.profit'),
            ]],

            ['heading' => __('Management')],
            ['label' => __('Administration'), 'icon' => 'gear', 'children' => [
                $link(__('Overview'), route('administration'), $is('administration'), 'administration'),
                $link(__('Company'), route('settings.company'), $is('settings.company'), 'settings.manage'),
                $link(__('Currencies & rates'), route('settings.currencies'), $is('settings.currencies'), 'rates.manage'),
                $link(__('Account grades'), route('settings.grades'), $is('settings.grades'), 'grades.manage'),
                $link(__('Users'), route('settings.users'), $is('settings.users'), 'users.manage'),
                $link(__('Roles & permissions'), route('settings.roles'), $is('settings.roles'), 'roles.manage'),
                $link(__('Audit log'), route('settings.activity'), $is('settings.activity'), 'users.manage'),
            ]],
            ['label' => __('Support'), 'icon' => 'headset', 'url' => route('support'), 'current' => $is('support')],
        ];

        $out = [];
        foreach ($raw as $item) {
            if ($item === null) {
                continue;
            }
            if (isset($item['children'])) {
                $item['children'] = array_values(array_filter($item['children']));
                if (! $item['children']) {
                    continue;
                }
                if (count($item['children']) === 1) {
                    $item = ['label' => $item['label'], 'icon' => $item['icon'], 'url' => $item['children'][0]['url'], 'current' => $item['children'][0]['current'], 'badge' => $item['badge'] ?? 0];
                } else {
                    $item['open'] = (bool) array_filter(array_column($item['children'], 'current'));
                }
            }
            $out[] = $item;
        }

        // a heading with nothing under it is dropped
        return array_values(array_filter($out, fn ($item, $i) => ! isset($item['heading']) || (isset($out[$i + 1]) && ! isset($out[$i + 1]['heading'])), ARRAY_FILTER_USE_BOTH));
    }

    /** Daily-work buttons under the top bar. @return list<array{url:string,icon:string,tone:string,label:string,can:string}> */
    public static function quick(): array
    {
        return [
            ['url' => route('entries.create', ['side' => 'credit']), 'icon' => 'up', 'tone' => 'credit', 'label' => __('Credit'), 'can' => 'transactions.create'],
            ['url' => route('entries.create', ['side' => 'debit']), 'icon' => 'down', 'tone' => 'debit', 'label' => __('Debit'), 'can' => 'transactions.create'],
            ['url' => route('entries.create', ['mode' => 'transfer']), 'icon' => 'transfer', 'tone' => 'brand', 'label' => __('Transfer'), 'can' => 'transactions.create'],
            ['url' => route('exchanges.create'), 'icon' => 'exchange', 'tone' => 'accent', 'label' => __('Exchange'), 'can' => 'exchanges.create'],
            ['url' => route('hawalas.create'), 'icon' => 'send', 'tone' => 'brand', 'label' => __('Hawala'), 'can' => 'hawalas.create'],
            ['url' => route('expenses.index', ['new' => 1]), 'icon' => 'receipt', 'tone' => 'muted', 'label' => __('Expense'), 'can' => 'expenses.create'],
            ['url' => route('accounts.create'), 'icon' => 'plus', 'tone' => 'brand', 'label' => __('New account'), 'can' => 'accounts.create'],
        ];
    }

    /** Cards of the Reports page. @return list<array{group:string, items:list<array>}> */
    public static function reports(): array
    {
        return [
            ['group' => __('Money and balances'), 'items' => [
                ['route' => 'reports.cash', 'icon' => 'cash', 'tone' => 'brand', 'label' => __('Cash'), 'text' => __('Cash in the till per currency, its value in dollars, and the money in and out of any day.'), 'can' => 'reports.view', 'figure' => 'cash'],
                ['route' => 'reports.debtors', 'icon' => 'down', 'tone' => 'debit', 'label' => __('Debtors'), 'text' => __('Everyone who owes you, per currency, with a WhatsApp reminder.'), 'can' => 'reports.view', 'figure' => 'debtors'],
                ['route' => 'reports.creditors', 'icon' => 'up', 'tone' => 'credit', 'label' => __('Creditors'), 'text' => __('Everyone you owe, per currency.'), 'can' => 'reports.view', 'figure' => 'creditors'],
                ['route' => 'accounts.index', 'icon' => 'users', 'tone' => 'brand', 'label' => __('Account statements'), 'text' => __('Open any customer, saraf or bank and see every line with its running balance.'), 'can' => 'accounts.view', 'figure' => 'accounts'],
            ]],
            ['group' => __('Business'), 'items' => [
                ['route' => 'reports.profit', 'icon' => 'trend', 'tone' => 'credit', 'label' => __('Profit & loss'), 'text' => __('Exchange profit and hawala commissions, less expenses, for any period, in dollars.'), 'can' => 'reports.profit', 'figure' => 'profit'],
                ['route' => 'exchanges.index', 'icon' => 'exchange', 'tone' => 'accent', 'label' => __('Exchanges'), 'text' => __('Every exchange by day, with its rate and profit.'), 'can' => 'exchanges.view', 'figure' => 'exchanges'],
                ['route' => 'hawalas.index', 'icon' => 'send', 'tone' => 'accent', 'label' => __('Hawalas'), 'text' => __('Sent and received hawalas, and the ones waiting to be paid.'), 'can' => 'hawalas.view', 'figure' => 'hawalas', 'params' => ['tab' => 'all']],
                ['route' => 'expenses.index', 'icon' => 'receipt', 'tone' => 'debit', 'label' => __('Expenses'), 'text' => __('Expenses of the month by type.'), 'can' => 'expenses.view', 'figure' => 'expenses'],
            ]],
            ['group' => __('Activity'), 'items' => [
                ['route' => 'reports.balance-sheet', 'icon' => 'journal', 'tone' => 'brand', 'label' => __('Balance sheet'), 'text' => __('Cash, what is owed to us and what we owe in every currency, and one final balance in dollars: positive or negative.'), 'can' => 'reports.view', 'figure' => null],
                ['route' => 'reports.usd-balances', 'icon' => 'chart', 'tone' => 'credit', 'label' => __('Final balances in dollars'), 'text' => __('One final figure per account: its credit and debit balances in every currency, added up in dollars. PDF and Excel.'), 'can' => 'reports.view', 'figure' => null],
                ['route' => 'reports.commissions', 'icon' => 'cash', 'tone' => 'credit', 'label' => __('Commissions'), 'text' => __('Commission earned on hawalas, by currency and by saraf, with the total in dollars.'), 'can' => 'reports.view', 'figure' => null],
                ['route' => 'reports.closing-balances', 'icon' => 'lock', 'tone' => 'brand', 'label' => __('Closing balances'), 'text' => __('The balances you closed from the dashboard, kept as they were at that moment.'), 'can' => 'reports.view', 'figure' => null],
                ['route' => 'reports.deleted', 'icon' => 'trash', 'tone' => 'debit', 'label' => __('Deleted entries'), 'text' => __('Every deleted entry: who deleted it, when and why. It can be put back.'), 'can' => 'transactions.view_voided', 'figure' => null],
                ['route' => 'reports.updated', 'icon' => 'edit', 'tone' => 'accent', 'label' => __('Updated entries'), 'text' => __('Every changed entry: what it was before and what it is now, and who changed it.'), 'can' => 'transactions.view_voided', 'figure' => null],
                ['route' => 'reports.movement', 'icon' => 'transfer', 'tone' => 'accent', 'label' => __('Account movements'), 'text' => __('Between two dates: what each account was credited and debited, per currency. PDF and Excel.'), 'can' => 'reports.view', 'figure' => null],
                ['route' => 'settings.activity', 'icon' => 'clock', 'tone' => 'muted', 'label' => __('Audit log'), 'text' => __('Who signed in and who changed settings, rates or users.'), 'can' => 'users.manage', 'figure' => null],
            ]],
        ];
    }

    /** Cards of the Administration page, in groups. @return list<array{group:string, items:list<array>}> */
    public static function administration(): array
    {
        return [
            ['group' => __('Company'), 'items' => [
                ['route' => 'settings.company', 'icon' => 'building', 'tone' => 'brand', 'label' => __('Company'), 'text' => __('Name, logo, phone numbers, email, address and the language of the system.'), 'can' => 'settings.manage', 'figure' => null],
                ['route' => 'settings.currencies', 'icon' => 'globe', 'tone' => 'accent', 'label' => __('Currencies & rates'), 'text' => __('The currencies you work with and today\'s rates against the dollar.'), 'can' => 'rates.manage', 'figure' => 'currencies'],
                ['route' => 'settings.grades', 'icon' => 'filter', 'tone' => 'muted', 'label' => __('Account grades'), 'text' => __('Groups for your accounts, used in lists and reports.'), 'can' => 'grades.manage', 'figure' => 'grades'],
                ['route' => 'backup.download', 'icon' => 'upload', 'tone' => 'credit', 'label' => __('Download backup'), 'text' => __('A copy of your own data as an SQL file, made now and saved on your computer.'), 'can' => 'settings.manage', 'figure' => null, 'download' => true],
            ]],
            ['group' => __('People and security'), 'items' => [
                ['route' => 'settings.users', 'icon' => 'users', 'tone' => 'brand', 'label' => __('Users'), 'text' => __('Who can sign in, their role, and new passwords.'), 'can' => 'users.manage', 'figure' => 'users'],
                ['route' => 'settings.roles', 'icon' => 'lock', 'tone' => 'debit', 'label' => __('Roles & permissions'), 'text' => __('What each role may see and do.'), 'can' => 'roles.manage', 'figure' => 'roles'],
                ['route' => 'settings.activity', 'icon' => 'clock', 'tone' => 'muted', 'label' => __('Audit log'), 'text' => __('Sign-ins and every change to settings, users and rates.'), 'can' => 'users.manage', 'figure' => null],
            ]],
        ];
    }

    public static function allowed(array $item): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if (($item['can'] ?? null) === 'administration') {
            return self::canAdminister();
        }

        return empty($item['can']) || $user->can($item['can']);
    }

    public static function canAdminister(): bool
    {
        $user = auth()->user();

        return (bool) $user && collect(['settings.manage', 'users.manage', 'roles.manage', 'rates.manage', 'currencies.manage', 'grades.manage'])
            ->contains(fn ($p) => $user->can($p));
    }

    public static function active(array $item): bool
    {
        return request()->routeIs(...explode('|', $item['match'] ?? $item['route']));
    }

    /** Breadcrumbs above the page title: Home › (Reports | Administration) › page. @return list<array{0:string,1:?string}> */
    public static function crumbs(?string $title): array
    {
        $crumbs = [[__('Home'), route('dashboard')]];
        if (request()->routeIs('reports.*')) {
            $crumbs[] = [__('Reports'), route('reports')];
        } elseif (request()->routeIs('settings.*', 'profile', 'support')) {
            $crumbs[] = [__('Administration'), route('administration')];
        } elseif (request()->routeIs('accounts.show', 'accounts.edit', 'accounts.create')) {
            $crumbs[] = [__('Accounts'), route('accounts.index')];
        } elseif (request()->routeIs('exchanges.create')) {
            $crumbs[] = [__('Exchange'), route('exchanges.index')];
        } elseif (request()->routeIs('hawalas.create')) {
            $crumbs[] = [__('Hawala'), route('hawalas.index')];
        }
        if (! request()->routeIs('dashboard')) {
            $crumbs[] = [$title, null];
        }

        return $crumbs;
    }

    /** Icon of the current page, for the page header. */
    public static function icon(): string
    {
        foreach ([...self::main(), ...array_merge(...array_column(self::reports(), 'items')), ...array_merge(...array_column(self::administration(), 'items'))] as $item) {
            if (request()->routeIs($item['route'])) {
                return $item['icon'];
            }
        }

        return match (true) {
            request()->routeIs('entries.*') => 'journal',
            request()->routeIs('accounts.*') => 'users',
            request()->routeIs('exchanges.*') => 'exchange',
            request()->routeIs('hawalas.*') => 'send',
            request()->routeIs('notifications') => 'bell',
            default => 'home',
        };
    }
}

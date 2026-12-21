<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Models\AccountGrade;
use App\Models\Currency;
use App\Models\Hawala;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fills a client with demo data shaped like a real Sarafi's: the same currencies, kinds of entries, sizes of
 * amounts and daily rhythm as the clients of the old system, but every name, phone and address is invented.
 * Everything is posted through the ledger, so balances, statements and reports agree.
 */
class DemoData extends Command
{
    protected $signature = 'atlas:demo {tenant=demo} {--days=90} {--fresh : delete the client\'s accounts and transactions first} {--seed=7}';

    protected $description = 'Fill a client with realistic invented demo data';

    private const FIRST = ['نورالله', 'عبدالرحمن', 'محمد ګل', 'شفیق الله', 'حکمت الله', 'ضیاالحق', 'جمال الدین', 'احمد شاه', 'نجیب الله', 'عبدالولي', 'سمیع الله', 'فضل الرحمن',
        'روح الله', 'ذبیح الله', 'میرویس', 'اجمل', 'بریالی', 'خالد', 'فرید', 'نصیر احمد', 'ګل آغا', 'عبدالقادر', 'حمید الله', 'اسدالله', 'ولي محمد', 'شیر علي', 'رحمت الله', 'عزیز الله'];

    private const LAST = ['احمدزی', 'صافي', 'مومند', 'شینواري', 'کاکړ', 'ستانکزی', 'وردګ', 'نیازی', 'لودین', 'هوتک', 'یوسفزی', 'جبارخیل', 'سلیمانخیل', 'اندړ', 'تره کی'];

    private const PLACES = ['سرای شهزاده', 'منډوی', 'ده افغانان', 'کوټه سنګي', 'میرویس میدان', 'کارته نو', 'شاه شهید', 'خیرخانه', 'جاده میوند', 'پل باغ عمومي', 'جلال آباد', 'هرات', 'کندهار', 'مزارشریف'];

    private const CITIES = ['جلال آباد', 'پېښور', 'کندهار', 'هرات', 'مزارشریف', 'دوبۍ', 'کوټه', 'غزني', 'خوست'];

    private array $cash = [];

    private Carbon $now;

    public function handle(Posting $posting): int
    {
        mt_srand((int) $this->option('seed'));
        $tenant = Tenant::query()->find($this->argument('tenant'));
        if (! $tenant) {
            $this->error('No such client.');

            return self::FAILURE;
        }

        $tenant->is_demo = true; // reset every night (routes/console.php)
        $tenant->save();
        $tenant->run(function () use ($posting) {
            if ($this->option('fresh')) {
                $this->wipe();
            } elseif (DB::table('transactions')->exists()) {
                $this->error('This client already has transactions. Use --fresh to replace them.');

                return;
            }
            $this->now = now();
            app()->setLocale(Setting::get('locale') ?: 'fa');
            $owner = $this->users();
            Auth::setUser($owner);
            $this->company();
            $c = $this->currencies();
            [$customers, $sarafs, $banks, $expenses] = $this->accounts();
            $this->line('Accounts: '.count($customers).' customers, '.count($sarafs).' sarafs, '.count($banks).' banks');
            $this->history($posting, $c, $customers, $sarafs, $banks, $expenses, (int) $this->option('days'));
            DB::table('notifications')->delete();
            Lookups::forgetCounters();
            Auth::forgetUser();
        });
        cache()->forget('tenant:'.$tenant->id.':pending_in');

        return self::SUCCESS;
    }

    private function wipe(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (['notifications', 'cash_closings', 'hawalas', 'exchanges', 'account_balances', 'transaction_lines', 'transactions'] as $t) {
            DB::table($t)->truncate();
        }
        Schema::enableForeignKeyConstraints();
        Account::query()->where('is_system', false)->delete();
        if (Schema::hasTable('activity_log')) {
            DB::table('activity_log')->delete();
        }
    }

    private function users(): User
    {
        // Public demo logins, put back every time (visitors may change them). Password: demo12345.
        $owner = null;
        foreach ([['حاجی صاحب', 'demo@sarafbook.com', 'Owner'], ['کاشیر - احمد', 'cashier@sarafbook.com', 'Cashier'], ['مدیر - فرید', 'manager@sarafbook.com', 'Manager']] as [$name, $email, $role]) {
            $u = User::query()->firstOrNew(['email' => $email]);
            $u->forceFill(['name' => $name, 'password' => 'demo12345', 'is_active' => true, 'locale' => null])->save();
            $u->syncRoles([$role]);
            $owner ??= $u;
        }
        User::query()->where('email', 'accountant@sarafbook.com')->delete();

        return $owner;
    }

    private function company(): void
    {
        Setting::put('company_name', Setting::get('company_name') ?: 'Demo Sarafi');
        Setting::put('company_phones', json_encode(['+93 700 123 456', '+93 780 654 321']));
        Setting::put('company_phone', '+93 700 123 456');
        Setting::put('company_email', 'info@demo-sarafi.af');
        Setting::put('company_address', 'سرای شهزاده، منزل دوم، دکان ۱۴، کابل');
    }

    /** Today's rates, as the old system's clients have them. */
    private function currencies(): array
    {
        $rates = ['USD' => '1', 'AFN' => '66.8', 'PKR' => '285', 'EUR' => '0.926', 'AED' => '3.67', 'SAR' => '3.775'];
        $out = [];
        foreach ($rates as $code => $rate) {
            $cur = Currency::query()->where('code', $code)->first();
            if ($cur) {
                $cur->update(['rate_to_usd' => $rate, 'is_active' => true]);
                $out[$code] = $cur;
            }
        }
        Currency::query()->whereNotIn('code', array_keys($rates))->update(['is_active' => false]);

        return $out;
    }

    private function name(): string
    {
        return $this->pick(self::FIRST).' '.$this->pick(self::LAST);
    }

    private function phone(): string
    {
        return '+93 7'.mt_rand(0, 9).mt_rand(0, 9).' '.str_pad((string) mt_rand(0, 999), 3, '0', STR_PAD_LEFT).' '.str_pad((string) mt_rand(0, 999), 3, '0', STR_PAD_LEFT);
    }

    private function accounts(): array
    {
        $grades = AccountGrade::query()->pluck('id', 'code');
        $n = (int) Account::query()->max('number') + 1;
        $make = function (string $type, string $name, ?string $grade = null, bool $phone = true) use (&$n, $grades) {
            $p = $phone ? $this->phone() : null;

            return Account::query()->create([
                'number' => $n++, 'type' => $type, 'name' => $name, 'phone' => $p, 'whatsapp' => $p,
                'address' => $type === 'expense' ? null : $this->pick(self::PLACES), 'grade_id' => $grade ? $grades[$grade] ?? null : null,
            ]);
        };
        $customers = [];
        $used = [];
        while (count($customers) < 38) {
            $name = $this->name();
            if (isset($used[$name])) {
                continue;
            }
            $used[$name] = true;
            $r = mt_rand(1, 100);
            $customers[] = $make('customer', (mt_rand(1, 5) === 1 ? 'حاجی ' : '').$name, $r <= 8 ? 'A' : ($r <= 20 ? 'B' : 'C'));
        }
        $sarafs = [
            $make('saraf', 'صرافی '.$this->pick(self::LAST).' - جلال آباد', 'A'),
            $make('saraf', 'صرافی '.$this->pick(self::LAST).' - پېښور', 'A'),
            $make('saraf', 'صرافی '.$this->pick(self::LAST).' - دوبۍ', 'B'),
        ];
        $banks = [$make('bank', 'عزیزی بانک - حساب جاری', null, false), $make('bank', 'افغانستان بین المللی بانک', null, false)];
        $expenses = [];
        foreach (['کرایه دکان', 'معاش کارمندان', 'برق او انټرنیټ', 'چای او مېلمستیا', 'ټرانسپورټ'] as $e) {
            $expenses[$e] = $make('expense', $e, null, false);
        }

        return [$customers, $sarafs, $banks, $expenses];
    }

    private function pick(array $a): mixed
    {
        return $a[array_rand($a)];
    }

    /** A size of amount like the old clients' entries: most small, some large. */
    private function amount(string $code, float $skew = 1.8): string
    {
        [$min, $max, $round] = match ($code) {
            'USD' => [50, 25000, 10], 'AFN' => [3000, 1500000, 500], 'PKR' => [20000, 4000000, 1000],
            'EUR' => [100, 6000, 10], 'AED' => [500, 30000, 50], 'SAR' => [500, 20000, 50],
        };
        $v = exp(log($min) + (log($max) - log($min)) * (mt_rand() / mt_getrandmax()) ** $skew);

        return (string) max($round, (int) (round($v / $round) * $round));
    }

    private function currency(): string
    {
        $r = mt_rand(1, 100);

        return match (true) {
            $r <= 45 => 'AFN', $r <= 78 => 'USD', $r <= 93 => 'PKR', $r <= 97 => 'EUR', $r <= 99 => 'AED', default => 'SAR'
        };
    }

    private function canPay(string $code, string $amount): bool
    {
        return bccomp($this->cash[$code] ?? '0', $amount, 4) >= 0;
    }

    private function cashMove(string $code, string $amount): void
    {
        $this->cash[$code] = bcadd($this->cash[$code] ?? '0', $amount, 4);
    }

    private function creditText(): string
    {
        return $this->pick(['درک بدست خود', 'درک بدست خود', 'درک بدست '.$this->pick(self::FIRST), 'درک اکونټ', 'رسید نقدي', 'درک حواله '.$this->pick(self::CITIES), 'امانت']);
    }

    private function debitText(): string
    {
        return $this->pick(['برد بدست خود', 'برد بدست خود', 'برد بدست '.$this->pick(self::FIRST), 'برد اکونټ عزیزی بانک', 'برد نقدي', 'برد حواله '.$this->pick(self::CITIES)]);
    }

    private function history(Posting $p, array $c, array $customers, array $sarafs, array $banks, array $expenses, int $days): void
    {
        $start = $this->now->copy()->subDays($days)->startOfDay();
        $favourites = array_slice($customers, 0, 12); // a few customers come almost every day
        $count = ['entries' => 0, 'exchanges' => 0, 'hawalas' => 0, 'expenses' => 0];

        // Opening: the owner's capital in the till, and each customer's first deposit.
        $open = $start->copy()->setTime(8, 30);
        foreach (['USD' => '150000', 'AFN' => '9000000', 'PKR' => '12000000', 'EUR' => '15000', 'AED' => '40000', 'SAR' => '30000'] as $code => $amt) {
            $p->entry(Account::system(Account::OPENING_EQUITY), $c[$code], $amt, 'credit', true, 'سرمایه اولیه', $open);
            $this->cashMove($code, $amt);
        }
        foreach ($customers as $i => $a) {
            $code = $i % 3 === 0 ? 'AFN' : ($i % 3 === 1 ? 'USD' : $this->currency());
            $amt = $this->amount($code);
            $p->entry($a, $c[$code], $amt, 'credit', true, 'بیلانس اولیه', $open->copy()->addMinutes($i));
            $this->cashMove($code, $amt);
            $count['entries']++;
        }

        for ($day = $start->copy()->addDay(); $day->lte($this->now); $day->addDay()) {
            if ($day->isFriday()) {
                continue;
            }
            $today = $day->isSameDay($this->now);
            $endMinute = $today ? max(9 * 60, min(17 * 60 + 30, $this->now->hour * 60 + $this->now->minute - 5)) : 17 * 60 + 30;
            $ops = mt_rand(14, 26);
            $times = [];
            for ($i = 0; $i < $ops; $i++) {
                $times[] = mt_rand(8 * 60 + 15, $endMinute);
            }
            sort($times);

            foreach ($times as $m) {
                $at = $day->copy()->setTime(intdiv($m, 60), $m % 60, mt_rand(0, 59));
                $who = mt_rand(1, 100) <= 55 ? $this->pick($favourites) : $this->pick($customers);
                $r = mt_rand(1, 100);
                $code = $this->currency();
                $amt = $this->amount($code);

                if ($r <= 35) {                       // deposit: cash, or through the bank
                    if (mt_rand(1, 100) <= 88) {
                        $p->entry($who, $c[$code], $amt, 'credit', true, $this->creditText(), $at);
                        $this->cashMove($code, $amt);
                    } else {
                        $p->transfer($this->pick($banks), $who, $c[$code], $amt, 'درک اکونټ بانک', $at);
                    }
                    $count['entries']++;
                } elseif ($r <= 60) {                 // withdrawal: cash if the till has it, or to the bank
                    if (mt_rand(1, 100) <= 88) {
                        if (! $this->canPay($code, $amt)) {
                            continue;
                        }
                        $p->entry($who, $c[$code], $amt, 'debit', true, $this->debitText(), $at);
                        $this->cashMove($code, '-'.$amt);
                    } else {
                        $p->transfer($who, $this->pick($banks), $c[$code], $amt, 'برد اکونټ بانک', $at);
                    }
                    $count['entries']++;
                } elseif ($r <= 65) {                 // from one customer to another, or to a bank
                    $to = mt_rand(1, 4) === 1 ? $this->pick($banks) : $this->pick($customers);
                    if ($to->is($who)) {
                        continue;
                    }
                    $p->transfer($who, $to, $c[$code], $amt, 'انتقال '.$who->name.' ← '.$to->name, $at);
                    $count['entries']++;
                } elseif ($r <= 93) {                 // exchange
                    $this->exchange($p, $c, $who, $at) && $count['exchanges']++;
                } elseif ($r <= 98) {                 // outgoing hawala
                    $hc = mt_rand(1, 100) <= 70 ? 'USD' : 'AFN';
                    $ha = $this->amount($hc);
                    $comm = $hc === 'USD' ? (string) max(5, (int) round($ha * 0.01)) : (string) max(200, (int) (round($ha * 0.01 / 50) * 50));
                    $funding = mt_rand(1, 100) <= 60 ? 'cash' : 'account';
                    $out = $p->hawalaOut($this->pick($sarafs), $c[$hc], $ha, $comm, $funding, $funding === 'account' ? $who : null, [
                        'number' => (string) mt_rand(1000, 99999), 'sender_name' => $who->name, 'sender_phone' => $who->phone,
                        'receiver_name' => $this->name(), 'receiver_phone' => $this->phone(), 'origin' => 'کابل', 'destination' => $this->pick(self::CITIES),
                    ], $at);
                    $funding === 'cash' && $this->cashMove($hc, bcadd($ha, $comm, 4));
                    $count['hawalas']++;
                } else {                              // incoming hawala, paid out the same day or waiting
                    $hc = mt_rand(1, 100) <= 70 ? 'USD' : 'PKR';
                    $ha = $this->amount($hc);
                    $h = $p->hawalaIn($this->pick($sarafs), $c[$hc], $ha, '0', [
                        'number' => (string) mt_rand(1000, 99999), 'sender_name' => $this->name(), 'receiver_name' => $who->name,
                        'receiver_phone' => $who->phone, 'origin' => $this->pick(self::CITIES), 'destination' => 'کابل',
                    ], $at);
                    if (! $day->gte($this->now->copy()->subDays(3)) && $this->canPay($hc, $ha)) {
                        $this->payHawala($p, $h, $at);
                        $this->cashMove($hc, '-'.$ha);
                    }
                    $count['hawalas']++;
                }
            }

            // expenses: tea every day, rent and salaries at the start of the month, power mid-month
            $tea = (string) (mt_rand(4, 12) * 50);
            $p->expense($expenses['چای او مېلمستیا'], $c['AFN'], $tea, 'چای او ډوډۍ', $day->copy()->setTime(13, mt_rand(0, 40)));
            $this->cashMove('AFN', '-'.$tea);
            $count['expenses']++;
            if ($day->day === 1 || ($day->day === 2 && $day->copy()->subDay()->isFriday())) {
                foreach ([['کرایه دکان', 'USD', '600', 'کرایه د میاشتې'], ['معاش کارمندان', 'AFN', '95000', 'معاش د '.$day->copy()->subMonth()->format('m').' میاشتې']] as [$e, $code, $amt, $text]) {
                    $p->expense($expenses[$e], $c[$code], $amt, $text, $day->copy()->setTime(9, 10));
                    $this->cashMove($code, '-'.$amt);
                    $count['expenses']++;
                }
            }
            if ($day->day === 15) {
                $p->expense($expenses['برق او انټرنیټ'], $c['AFN'], (string) (mt_rand(80, 140) * 100), 'برق او انټرنیټ', $day->copy()->setTime(11, 20));
                $count['expenses']++;
            }
        }
        $this->line('Posted: '.json_encode($count));
    }

    /** Hawala paid in cash at the time it arrived (payHawala posts "now", so the date is moved back to the day). */
    private function payHawala(Posting $p, Hawala $h, Carbon $at): void
    {
        $paidAt = $at->copy()->addMinutes(mt_rand(20, 180));
        if ($at->gt($this->now)) {
            $paidAt = $at;
        }
        if ($paidAt->gt($this->now)) {
            $paidAt = $this->now->copy()->subMinute();
        }
        Carbon::setTestNow($paidAt);
        try {
            $p->payHawala($h, 'cash');
        } finally {
            Carbon::setTestNow();
        }
    }

    /** A customer sells one currency and buys another, at a rate a little in the Sarafi's favour. */
    private function exchange(Posting $p, array $c, Account $who, Carbon $at): bool
    {
        $pairs = [['USD', 'AFN', 38], ['AFN', 'USD', 22], ['PKR', 'USD', 14], ['AFN', 'PKR', 10], ['PKR', 'AFN', 6], ['USD', 'PKR', 5], ['EUR', 'USD', 3], ['USD', 'EUR', 2]];
        $r = mt_rand(1, 100);
        $acc = 0;
        foreach ($pairs as [$buy, $sell, $w]) {
            $acc += $w;
            if ($r <= $acc) {
                break;
            }
        }
        $buyAmt = $this->amount($buy, 1.1);
        $usd = bcdiv($buyAmt, (string) $c[$buy]->rate_to_usd, 6);
        $margin = 1 - mt_rand(40, 120) / 10000;                    // 0.4% – 1.2% spread
        $sellAmt = bcmul(bcmul($usd, (string) $c[$sell]->rate_to_usd, 6), (string) $margin, 6);
        $sellAmt = (string) max(1, (int) round((float) $sellAmt / ($sell === 'USD' || $sell === 'EUR' ? 1 : 10)) * ($sell === 'USD' || $sell === 'EUR' ? 1 : 10));
        $byAccount = mt_rand(1, 100) <= 30;
        if (! $byAccount && ! $this->canPay($sell, $sellAmt)) {
            return false;
        }
        $rate = bcdiv($sell === 'USD' ? $buyAmt : $sellAmt, $sell === 'USD' ? $sellAmt : $buyAmt, 4);
        $p->exchange($who, $c[$buy], $buyAmt, $c[$sell], $sellAmt, $byAccount ? 'account' : 'cash', $rate, 'تبادله '.$buy.' → '.$sell, $at);
        if (! $byAccount) {
            $this->cashMove($buy, $buyAmt);
            $this->cashMove($sell, '-'.$sellAmt);
        }

        return true;
    }
}

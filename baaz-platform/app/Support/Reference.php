<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Human-friendly reference numbers: RFQ2612120007, PU2612120003 … (prefix + yymmdd + 4-digit daily sequence). */
class Reference
{
    public static function next(string $prefix, string $table, string $column = 'reference'): string
    {
        $stem = $prefix.now()->format('ymd');
        $last = DB::table($table)->where($column, 'like', $stem.'%')->orderByDesc($column)->value($column);
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $stem.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** AWB: BZ + 10 digits with a mod-7 check digit, like most Indian carriers. */
    public static function awb(): string
    {
        do {
            $body = (string) random_int(100000000, 999999999);
            $awb = 'BZ'.$body.($body % 7);
        } while (DB::table('shipments')->where('awb', $awb)->exists());

        return $awb;
    }
}

<?php
/**
 * Mesin perhitungan CarFit (satu-satunya sumber kebenaran rumus).
 * Rumus identik dengan versi JavaScript pada proyek awal.
 */
const CF_RATE = 0.08;          // bunga sederhana (flat) 8% per tahun
const CF_TENOR_MIN = 12;
const CF_TENOR_MAX = 84;
const CF_TENOR_STEP = 12;
const CF_LIMITS = ['kerja' => 0.30, 'keluarga' => 0.25, 'hobi' => 0.10];
const CF_DEFAULT_PROFILE = [
    'income' => 8000000, 'expenses' => 3000000, 'installments' => 500000, 'savings' => 40000000,
    'distance' => 1000, 'purpose' => 'kerja', 'method' => 'credit', 'dp' => 30000000, 'tenor' => 48,
];

function rp($n)
{
    return 'Rp' . number_format(round((float) $n), 0, ',', '.');
}

function pct($n)
{
    $s = number_format((float) $n, 1, ',', '.');
    return rtrim(rtrim($s, '0'), ',') . '%';
}

function cf_norm_purpose($v)
{
    return (is_string($v) && isset(CF_LIMITS[$v])) ? $v : 'kerja';
}

function cf_options_from_profile(array $p)
{
    return [
        'method'   => ($p['method'] ?? 'credit') === 'cash' ? 'cash' : 'credit',
        'dp'       => (float) ($p['dp'] ?? 0),
        'tenor'    => (int) ($p['tenor'] ?? 48) ?: 48,
        'distance' => (float) ($p['distance'] ?? 0),
        'purpose'  => cf_norm_purpose($p['purpose'] ?? 'kerja'),
    ];
}

/**
 * @param array $car  baris mobil (price, kmpl, energy_price, tax, service, reserve, initial)
 * @param array $p    profil (income, expenses, installments, savings)
 * @param array $o    opsi (method, dp, tenor, distance, purpose)
 */
function cf_calculate(array $car, array $p, array $o)
{
    $G = (float) ($p['income'] ?? 0);
    $O = (float) ($p['expenses'] ?? 0);
    $A = (float) ($p['installments'] ?? 0);
    $savings = (float) ($p['savings'] ?? 0);
    $distance = max((float) ($o['distance'] ?? 0), 0);

    $price = (float) $car['price'];
    $kmpl = (float) $car['kmpl'];

    $E = $kmpl > 0 ? ($distance / $kmpl) * (float) $car['energy_price'] : 0.0;
    $T = (float) $car['tax'] / 12;
    $S = (float) $car['service'] / 12;
    $R = (float) $car['reserve'] / 12;
    $C = $E + $T + $S + $R;

    $M = 0.0;
    $principal = 0.0;
    $interest = 0.0;

    if (($o['method'] ?? 'credit') === 'credit') {
        $tenor = (int) ($o['tenor'] ?? 0) > 0 ? (int) $o['tenor'] : 48;
        $dp = min(max((float) ($o['dp'] ?? 0), 0), $price);
        $principal = $price - $dp;
        $interest = $principal * CF_RATE * ($tenor / 12);
        $M = ($principal + $interest) / $tenor;
        $upfront = $dp + (float) $car['initial'];
    } else {
        $upfront = $price + (float) $car['initial'];
    }

    $V = $C + $M;
    $limitPct = CF_LIMITS[cf_norm_purpose($o['purpose'] ?? 'kerja')];
    $L = $limitPct * $G;
    $B = $G > 0 ? ($V / $G) * 100 : 100.0;
    $left = $G - $O - $A - $V;

    $fundsOk = $savings >= $upfront;
    $loadOk = $G > 0 && $V <= $L + 1e-6;
    $cashOk = $left >= 0;

    $reasons = [];
    if (!$fundsOk) {
        $reasons[] = 'Dana awal kurang ' . rp($upfront - $savings) . ' (butuh ' . rp($upfront) . ', tersedia ' . rp($savings) . ').';
    }
    if (!$cashOk) {
        $reasons[] = 'Pengeluaran dan kewajiban bulanan melebihi penghasilan sebesar ' . rp(-$left) . '.';
    }
    if (!$loadOk) {
        $reasons[] = 'Beban kendaraan ' . pct($B) . ' dari penghasilan bersih, melampaui batas '
            . round($limitPct * 100) . '% (' . rp($L) . ').';
    }

    $status = (!$fundsOk || !$cashOk) ? 'BELUM SESUAI' : (!$loadOk ? 'PERLU PERTIMBANGAN' : 'SESUAI');

    if (!$reasons) {
        $reasons[] = 'Dana awal mencukupi, rasio beban kendaraan ' . pct($B) . ' memenuhi batas '
            . round($limitPct * 100) . '%, dan sisa uang bulanan ' . rp($left) . '.';
    }

    return [
        'E' => $E, 'T' => $T, 'S' => $S, 'R' => $R, 'C' => $C, 'M' => $M,
        'principal' => $principal, 'interest' => $interest, 'upfront' => $upfront,
        'V' => $V, 'L' => $L, 'limitPct' => $limitPct, 'B' => $B, 'left' => $left,
        'fundsOk' => $fundsOk, 'loadOk' => $loadOk, 'cashOk' => $cashOk,
        'status' => $status, 'reasons' => $reasons,
    ];
}

/** Hitung semua mobil lalu urutkan: status terbaik dulu, lalu beban terendah. */
function cf_rank(array $cars, array $profile, array $opts)
{
    $out = [];
    foreach ($cars as $c) {
        $r = cf_calculate($c, $profile, $opts);
        $r['car'] = car_brief($c);
        $out[] = $r;
    }
    $order = ['SESUAI' => 0, 'PERLU PERTIMBANGAN' => 1, 'BELUM SESUAI' => 2];
    usort($out, function ($a, $b) use ($order) {
        $d = $order[$a['status']] <=> $order[$b['status']];
        return $d !== 0 ? $d : ($a['V'] <=> $b['V']);
    });
    return $out;
}

/** Ringkasan hasil untuk daftar alternatif. */
function cf_alt_summary(array $r)
{
    return ['car' => $r['car'], 'status' => $r['status'], 'V' => $r['V'], 'B' => $r['B'], 'limitPct' => $r['limitPct']];
}

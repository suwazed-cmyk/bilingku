<?php
/** scrypt murni PHP (RFC 7914) untuk memverifikasi hash kata sandi dari backup versi VPS ("scrypt$salt$hash", N=16384 r=8 p=1). Hasilnya diganti bcrypt saat login. */
function bk_salsa208(array $B)
{
    $x = $B;
    for ($i = 0; $i < 8; $i += 2) {
        $x[4] ^= bk_rotl(($x[0] + $x[12]) & 0xffffffff, 7);  $x[8] ^= bk_rotl(($x[4] + $x[0]) & 0xffffffff, 9);
        $x[12] ^= bk_rotl(($x[8] + $x[4]) & 0xffffffff, 13); $x[0] ^= bk_rotl(($x[12] + $x[8]) & 0xffffffff, 18);
        $x[9] ^= bk_rotl(($x[5] + $x[1]) & 0xffffffff, 7);   $x[13] ^= bk_rotl(($x[9] + $x[5]) & 0xffffffff, 9);
        $x[1] ^= bk_rotl(($x[13] + $x[9]) & 0xffffffff, 13); $x[5] ^= bk_rotl(($x[1] + $x[13]) & 0xffffffff, 18);
        $x[14] ^= bk_rotl(($x[10] + $x[6]) & 0xffffffff, 7); $x[2] ^= bk_rotl(($x[14] + $x[10]) & 0xffffffff, 9);
        $x[6] ^= bk_rotl(($x[2] + $x[14]) & 0xffffffff, 13); $x[10] ^= bk_rotl(($x[6] + $x[2]) & 0xffffffff, 18);
        $x[3] ^= bk_rotl(($x[15] + $x[11]) & 0xffffffff, 7); $x[7] ^= bk_rotl(($x[3] + $x[15]) & 0xffffffff, 9);
        $x[11] ^= bk_rotl(($x[7] + $x[3]) & 0xffffffff, 13); $x[15] ^= bk_rotl(($x[11] + $x[7]) & 0xffffffff, 18);
        $x[1] ^= bk_rotl(($x[0] + $x[3]) & 0xffffffff, 7);   $x[2] ^= bk_rotl(($x[1] + $x[0]) & 0xffffffff, 9);
        $x[3] ^= bk_rotl(($x[2] + $x[1]) & 0xffffffff, 13);  $x[0] ^= bk_rotl(($x[3] + $x[2]) & 0xffffffff, 18);
        $x[6] ^= bk_rotl(($x[5] + $x[4]) & 0xffffffff, 7);   $x[7] ^= bk_rotl(($x[6] + $x[5]) & 0xffffffff, 9);
        $x[4] ^= bk_rotl(($x[7] + $x[6]) & 0xffffffff, 13);  $x[5] ^= bk_rotl(($x[4] + $x[7]) & 0xffffffff, 18);
        $x[11] ^= bk_rotl(($x[10] + $x[9]) & 0xffffffff, 7); $x[8] ^= bk_rotl(($x[11] + $x[10]) & 0xffffffff, 9);
        $x[9] ^= bk_rotl(($x[8] + $x[11]) & 0xffffffff, 13); $x[10] ^= bk_rotl(($x[9] + $x[8]) & 0xffffffff, 18);
        $x[12] ^= bk_rotl(($x[15] + $x[14]) & 0xffffffff, 7); $x[13] ^= bk_rotl(($x[12] + $x[15]) & 0xffffffff, 9);
        $x[14] ^= bk_rotl(($x[13] + $x[12]) & 0xffffffff, 13); $x[15] ^= bk_rotl(($x[14] + $x[13]) & 0xffffffff, 18);
    }
    for ($i = 0; $i < 16; $i++) $B[$i] = ($B[$i] + $x[$i]) & 0xffffffff;
    return $B;
}
function bk_rotl($v, $c) { return (($v << $c) | ($v >> (32 - $c))) & 0xffffffff; }
function bk_blockmix(array $B, $r)
{
    $X = array_slice($B, (2 * $r - 1) * 16, 16);
    $Y = [];
    for ($i = 0; $i < 2 * $r; $i++) {
        for ($j = 0; $j < 16; $j++) $X[$j] ^= $B[$i * 16 + $j];
        $X = bk_salsa208($X);
        $Y[$i] = $X;
    }
    $out = [];
    for ($i = 0; $i < $r; $i++) foreach ($Y[2 * $i] as $v) $out[] = $v;
    for ($i = 0; $i < $r; $i++) foreach ($Y[2 * $i + 1] as $v) $out[] = $v;
    return $out;
}
function bk_scrypt($pw, $salt, $N, $r, $p, $len)
{
    $B = hash_pbkdf2('sha256', $pw, $salt, 1, $p * 128 * $r, true);
    $out = '';
    for ($k = 0; $k < $p; $k++) {
        $X = array_values(unpack('V*', substr($B, $k * 128 * $r, 128 * $r)));
        $V = [];
        for ($i = 0; $i < $N; $i++) { $V[$i] = pack('V*', ...$X); $X = bk_blockmix($X, $r); }
        $w = 32 * $r;
        for ($i = 0; $i < $N; $i++) {
            $j = $X[(2 * $r - 1) * 16] & ($N - 1);
            $Vj = array_values(unpack('V*', $V[$j]));
            for ($t = 0; $t < $w; $t++) $X[$t] ^= $Vj[$t];
            $X = bk_blockmix($X, $r);
        }
        $out .= pack('V*', ...$X);
    }
    return hash_pbkdf2('sha256', $pw, $out, 1, $len, true);
}

/** Cocokkan kata sandi admin: bcrypt (versi PHP) atau scrypt (dari backup versi VPS). */
function verify_pw($pw, $hash)
{
    $hash = (string)$hash;
    if (strpos($hash, 'scrypt$') === 0) {
        $p = explode('$', $hash);
        if (count($p) !== 3) return false;
        @ini_set('memory_limit', '128M');
        @set_time_limit(60);
        $a = bk_scrypt((string)$pw, base64_decode($p[1]), 16384, 8, 1, 32);
        return hash_equals(base64_decode($p[2]), $a);
    }
    return password_verify((string)$pw, $hash);
}

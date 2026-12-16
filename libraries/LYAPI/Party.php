<?php

/**
 * 政黨名稱 → 內政部政黨資訊網的政黨編號與黨徽
 * 黨徽：各政黨在內政部備案的黨徽，歐噴資料庫縮成 32x32 透明背景 PNG
 * （資料集 tw.gov.moi~ref~party，授權標注「CC-BY 歐噴資料庫, 內政部」；著作權及商標權屬各政黨）
 * 只列立法院資料裡出現過的黨籍；內政部名稱不同的照立法院的寫法對（台灣團結聯盟＝內政部「台聯黨」）
 */
class LYAPI_Party
{
    // 立法院黨籍名稱 => [內政部政黨編號, 是否有黨徽]
    const MAP = [
        '中國國民黨' => [1, true],
        '民主進步黨' => [16, true],
        '新黨' => [74, true],
        '建國黨' => [82, false],
        '親民黨' => [90, true],
        '台灣團結聯盟' => [95, true],
        '無黨團結聯盟' => [106, true],
        '時代力量' => [267, true],
        '民國黨' => [268, true],
        '台灣基進' => [303, true],
        '台灣民眾黨' => [350, true],
    ];

    public static function id($name)
    {
        return self::MAP[trim((string)$name)][0] ?? null;
    }

    public static function logo($name)
    {
        $m = self::MAP[trim((string)$name)] ?? null;
        return ($m and $m[1]) ? "https://lydata.ronny-s3.click/party-icon/{$m[0]}.png" : null;
    }
}

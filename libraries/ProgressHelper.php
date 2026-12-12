<?php

class ProgressHelper
{
    public static function isRelatedBill($a, $b)
    {
        $match_keys = [];
        foreach ([$a, $b] as $idx => $bill) {
            // check 關聯議案
            $billNos = [$bill->議案編號];
            if ($bill->關連議案) {
                foreach ($bill->關連議案 as $related_bill) {
                    if ($related_bill->議案編號 ?? false) {
                        $billNos[] = $related_bill->議案編號;
                    }
                }
            }
            foreach ($billNos as $key) {
                if (!array_key_exists($key, $match_keys)) {
                    $match_keys[$key] = $idx;
                } elseif ($idx != $match_keys[$key]) {
                    return true;
                }
            }

            foreach ($bill->議案流程 as $log) {
                if (in_array($log->狀態, [
                    '委員會發文',
                ])) {
                    // 如果委員會已經發文，就不用審查會議來連結了，以免造成誤判
                    continue;
                }
                if (in_array($log->狀態, [
                    '委員會審查',
                ])) {
                    // 有會議代碼就用會議代碼比對：同一場審查，議事網流程寫「司法及法制委員會」，
                    // 從會議議程補上的寫「委員會」，用院會/委員會＋日期會對不上
                    if ($log->會議代碼 ?? false) {
                        $key = "{$log->狀態}-{$log->會議代碼}";
                    } else {
                        $key = "{$log->狀態}-{$log->{'院會/委員會'}}-{$log->日期[0]}";
                    }
                    if (!array_key_exists($key, $match_keys)) {
                        $match_keys[$key] = $idx;
                    } elseif ($idx != $match_keys[$key]) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    public static function dfs($bills, $node, &$visited, &$group)
    {
        $visited[$node] = true;
        $group[] = $bills[$node];
        foreach ($bills as $idx => $bill) {
            if ($node == $idx) {
                continue;
            }
            if (isset($visited[$idx])) {
                continue;
            }
            if (!self::isRelatedBill($bills[$node], $bill)) {
                continue;
            }
            self::dfs($bills, $idx, $visited, $group);
        }

    }

    public static function groupBills($bills)
    {
        $visited = [];
        $groups = [];
        foreach ($bills as $idx => $bill) {
            if (isset($visited[$idx])) {
                continue;
            }
            $group = [];
            self::dfs($bills, $idx, $visited, $group);
            $groups[] = $group;
        }

        // 跟其他議案都連不上的單獨議案：只有一讀（還沒審查）的才收進「未分類」；
        // 自己有走到審查、協商、三讀等進度的自成一組，不然「未分類」會被它的進度冠上 id，
        // 只有一讀的孤兒提案看起來就像也被審查過
        $singles = [];
        $logs = [];
        foreach ($groups as $group) {
            $log = self::getLogFromBills($group);
            if (count($group) == 1 and $log->id == '未分類') {
                $singles[] = $group[0];
            } else {
                $logs[] = $log;
            }
        }
        array_unshift($logs, self::getLogFromBills($singles));
        return $logs;
    }

    public static function getLogFromBills($bills)
    {
        $ret = new StdClass;
        $ret->id = "未分類";
        // 一組裡有走到不同進度的議案時，id 取走最遠的進度（三讀 > 審查完成 > 委員會審查），同一種進度取日期較晚的；
        // 以前是最後一筆議案說了算，三讀的議案後面接一筆只有委員會審查的併案，整組就被標成委員會審查（例：老年農民福利津貼暫行條例第 11 屆）
        $rank = ['未分類' => 0, '委員會審查' => 1, '審查完成' => 2, '三讀' => 3];
        $id_rank = 0;
        $id_date = '';
        $set_id = function ($stage, $date, $id) use ($ret, $rank, &$id_rank, &$id_date) {
            if ($rank[$stage] > $id_rank or ($rank[$stage] == $id_rank and $date >= $id_date)) {
                $ret->id = $id;
                $id_rank = $rank[$stage];
                $id_date = $date ?? '';
            }
        };
        $bill_log = [];
        foreach ($bills as $bill) {
            if ($bill->提案來源 == '審查報告') {
            } else {
                $bill_log["提案-{$bill->議案編號}"] = [
                    '關係文書' => [
                        '連結' => $bill->相關附件[0]->網址 ?? null,
                        'billNo' => $bill->議案編號,
                        '類型' => '提案',
                    ],
                    '主提案' => $bill->提案人[0] ?? $bill->{'提案單位/提案委員'},
                    '進度' => '一讀',
                    '該提案最新狀態' => $bill->議案狀態,
                    // 少數議案沒有提案日期（匯入時拿不到 first_time），退回流程第一筆的日期
                    '會議日期' => $bill->提案日期 ?? ($bill->議案流程[0]->日期[0] ?? null),
                    '會議代碼' => $bill->議案流程[0]->會議代碼 ?? '',
                ];
            }

            foreach ($bill->議案流程 as $log) {
                $log_date = $log->日期[0] ?? null;
                if ($log->狀態 == '委員會發文' and $bill->提案來源 == '審查報告') {
                    $set_id('審查完成', $log_date, "審查完成-{$log_date}-{$bill->議案編號}");
                    $bill_log["發文-{$bill->議案編號}"] = [
                        '關係文書' => [
                            '連結' => $bill->相關附件[0]->網址 ?? null,
                            'billNo' => $bill->議案編號,
                            '類型' => '審查報告',
                        ],
                        '進度' => '委員會發文',
                        '會議日期' => $log_date,
                        '會議代碼' => $log->會議代碼 ?? '',
                    ];
                } elseif ($log->狀態 == '委員會審查') {
                    $set_id('委員會審查', $log_date, "委員會審查-{$log_date}-{$log->會議代碼}");
                    $bill_log["審查-{$log_date}"] = [
                        '進度' => '委員會審查',
                        '會議日期' => $log_date,
                        '會議代碼' => $log->會議代碼 ?? '',
                    ];
                } elseif ($log->狀態 == '排入院會(討論事項)') {
                    $bill_log["院會-{$log_date}"] = [
                        '進度' => '二讀(討論)',
                        '會議日期' => $log_date,
                        '會議代碼' => $log->會議代碼 ?? '',
                    ];
                } elseif ($log->狀態 == '撤案') {
                    $bill_log["撤案-{$bill->議案編號}-{$log_date}"] = [
                        '關係文書' => [
                            '連結' => $bill->相關附件[0]->網址 ?? null,
                            'billNo' => $bill->議案編號,
                            '類型' => '提案',
                        ],
                        '進度' => '撤案',
                        '會議日期' => $log_date,
                        '會議代碼' => $log->會議代碼 ?? '',
                    ];
                } elseif ($log->狀態 == '黨團協商') {
                    $bill_log["黨團協商-{$log->會議代碼}"] = [
                        '進度' => '黨團協商',
                        '會議日期' => $log_date,
                        '會議代碼' => $log->會議代碼 ?? '',
                    ];
                } elseif ($log->狀態 == '三讀') {
                    $set_id('三讀', $log_date, "三讀-{$log_date}");
                    $bill_log["三讀-{$log_date}"] = [
                        '進度' => '三讀',
                        '會議日期' => $log_date,
                        '會議代碼' => $log->會議代碼 ?? '',
                    ];
                } elseif ($log->狀態 == '咨請公布') {
                    // 三讀後立法院發文咨請總統公布；併案的議案各自都有這筆，以發文字號合併
                    $entry = [
                        '進度' => '咨請公布',
                        '會議日期' => $log_date,
                        '發文字號' => $log->發文字號 ?? null,
                        '網址' => $log->網址 ?? null,
                    ];
                    if ($log->公布狀態 ?? false) {
                        $entry['公布狀態'] = $log->公布狀態;
                    }
                    $bill_log['咨請公布-' . ($log->發文字號 ?? $log_date)] = $entry;
                } elseif ($log->狀態 == '覆議') {
                    // 行政院移請覆議；被覆議那次咨請公布的每個議案都有這筆，以覆議案編號合併
                    $entry = [
                        '進度' => '覆議',
                        '會議日期' => $log_date,
                        '覆議範圍' => $log->覆議範圍 ?? null,
                        '被覆議發文字號' => $log->被覆議發文字號 ?? null,
                        '關係文書' => array_map(fn($no) => ['billNo' => $no, '類型' => '覆議案'], $log->覆議案 ?? []),
                    ];
                    foreach (['表決日期', '會議代碼', '覆議結果'] as $k) {
                        if ($log->{$k} ?? false) {
                            $entry[$k] = $log->{$k};
                        }
                    }
                    $bill_log['覆議-' . implode(',', $log->覆議案 ?? [$log_date])] = $entry;
                } elseif ($log->狀態 == '總統公布') {
                    $entry = [
                        '進度' => '總統公布',
                        '會議日期' => $log_date,
                        '總統令字號' => $log->總統令字號 ?? null,
                        '令id' => $log->令id ?? null,
                        '公報網址' => $log->公報網址 ?? null,
                    ];
                    $bill_log['總統公布-' . ($log->令id ?? $log_date)] = $entry;
                }
            }
        }

        $bill_log = array_values($bill_log);
        usort($bill_log, function ($a, $b) {
            // 會議日期優先
            if ($a['會議日期'] != $b['會議日期']) {
                return strtotime($a['會議日期'] ?? '') - strtotime($b['會議日期'] ?? '');
            }
            // 一讀最不優先
            if ($a['進度'] == '一讀' and $b['進度'] != '一讀') {
                return -1;
            }
            if ($b['進度'] == '一讀' and $a['進度'] != '一讀') {
                return 1;
            }
            // 包含二讀的一定要比包含三讀的優先
            if (strpos($a['進度'], '二讀') !== false and strpos($b['進度'], '三讀') !== false) {
                return -1;
            }
            if (strpos($b['進度'], '二讀') !== false and strpos($a['進度'], '三讀') !== false) {
                return 1;
            }
            // 三讀之後的流程排在同一天的其他進度之後（會期最後一天可能三讀當天就發文）；
            // 同一天依 覆議 → 咨請公布（覆議後再咨請）→ 總統公布
            $post = ['覆議' => 1, '咨請公布' => 2, '總統公布' => 3];
            return ($post[$a['進度']] ?? 0) <=> ($post[$b['進度']] ?? 0);
        });
        if ($ret->id == '未分類') {
            // 未分類就只包含議案
            $bill_log = array_values(array_filter($bill_log, function ($log) {
                if ($log['關係文書']['billNo'] ?? false) {
                    return true;
                }
            }));
        }
        $ret->bill_log = $bill_log;
        return $ret;
    }
}

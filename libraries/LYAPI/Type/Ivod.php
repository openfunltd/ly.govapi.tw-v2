<?php

class LYAPI_Type_Ivod extends LYAPI_Type
{
    public static function getTypeSubject()
    {
        return 'IVOD';
    }

    public static function getFilterFieldsInfo(): array
    {
        return [
            '屆' => [
                'es_field' => 'meet.term',
                'description' => '屆 [例: 11]',
                'type' => 'integer',
            ],
            '會期' => [
                'es_field' => 'meet.sessionPeriod',
                'description' => '會期 [例: 2]',
                'type' => 'integer',
            ],
            '會議.會議代碼' => [
                'es_field' => 'meet.id.keyword',
                'description' => '會議.會議代碼 [例: 委員會-11-2-22-5]',
                'type' => 'string',
            ],
            '委員名稱' => [
                'es_field' => '委員名稱.keyword',
                'description' => '委員名稱 [例: 陳培瑜]',
                'type' => 'string',
            ],
            '會議資料.委員會代碼' => [
                'es_field' => '',
                'description' => '會議資料.委員會代碼 [例: 22]',
                'type' => 'integer',
            ],
            '會議資料.會議代碼' => [
                'es_field' => 'meet.id.keyword',
                'description' => '會議資料.會議代碼 [例: 委員會-11-2-22-5]',
                'type' => 'string',
            ],
            '日期' => [
                'es_field' => '',
                'description' => '日期 [例: 2024-10-24]',
                'type' => 'string',
            ],
            '影片種類' => [
                'es_field' => 'type.keyword',
                'description' => '影片種類',
                'type' => 'string',
                'enum' => ['Clip', 'Full'],
            ],
            'IVOD代碼' => [
                'es_field' => 'key',
                'description' => 'IVOD代碼 [例: full-17941]',
                'type' => 'string',
            ],
            'IVOD_ID' => [
                'es_field' => 'id',
                'description' => 'IVOD_ID [例: 17941]（Clip 和 Full 的編號是兩套，要確定是哪一支請搭配 影片種類，或改用 IVOD代碼）',
                'type' => 'integer',
            ],
            '支援功能' => [
                'es_field' => 'features.keyword',
                'description' => '支援功能 [例: ai-transcript]（有 AI 逐字稿的影片）',
                'type' => 'string',
            ],
        ];
    }

    public static function getFieldMap()
    {
        return [
            'key' => 'IVOD代碼',
            'id' => 'IVOD_ID',
            'url' => 'IVOD_URL',
            'date' => '日期',
            'meet' => '會議資料',
            'meet.id' => '會議代碼',
            'meet.term' => '屆',
            'meet.sessionPeriod' => '會期',
            'meet.sessionTimes' => '會次',
            'meet.tmpMeeting' => '臨時會會次',
            'meet.type' => '種類',
            'meet.committees' => '委員會代碼',
            'meet.title' => '標題',
            'type' => '影片種類',
            'start_time' => '開始時間',
            'end_time' => '結束時間',
            'duration' => '影片長度',
            'features' => '支援功能',
        ];
    }

    public static function getIdFieldsInfo()
    {
        return [
            // 立法院的 Clip 和 Full 是兩套獨立編號（同一個數字兩邊都可能有），所以用 full-{編號}／clip-{編號}。
            // 舊的純數字網址仍可用：< 50000 當 Full、其他當 Clip（見 ApiController::itemAction）
            'IVOD代碼' => [
                'path_name' => 'key',
                'type' => 'string',
                'example' => 'full-17941',
            ],
        ];
    }

    public static function aggMap()
    {
        return [
            '會議資料.委員會代碼' => ['committee', ['委員會代號', '委員會名稱']],
            '會議資料.會議代碼' => ['meet', ['會議代碼', '會議標題']],
        ];
    }

    public static function sortFields()
    {
        return [
            '會議時間',
        ];
    }

    public static function outputFields()
    {
        return [
            'video_url',
            '會議時間',
            '會議名稱',
            '委員名稱',
            '影片長度',
            '委員發言時間',
            'IVOD代碼',
            'IVOD_ID',
            'IVOD_URL',
            '日期',
            '會議資料',
            '影片種類',
            '開始時間',
            '結束時間',
            '支援功能',
        ];
    }

    public static function getItemProperties()
    {
        return [
            'IVOD代碼' => [
                'type' => 'string',
                'description' => 'IVOD 代碼：full-{IVOD_ID}／clip-{IVOD_ID}（Clip 和 Full 的 IVOD_ID 是兩套獨立編號，數字可能重複）',
            ],
            'IVOD_ID' => [
                'type' => 'integer',
                'description' => 'IVOD 編號（立法院 IVOD 網址上的數字；要搭配 影片種類 才能確定是哪一支）',
            ],
            'IVOD_URL' => [
                'type' => 'string',
                'format' => 'uri',
                'description' => 'IVOD 播放頁面 URL',
            ],
            '日期' => [
                'type' => 'string',
                'format' => 'date',
                'description' => '會議日期',
            ],
            '會議資料' => [
                'type' => 'object',
                'properties' => [
                    '會議代碼' => [
                        'type' => 'string',
                        'description' => '會議代碼',
                    ],
                    '會議代碼:str' => [
                        'type' => 'string',
                        'description' => '即會議標題',
                    ],
                    '屆' => [
                        'type' => 'integer',
                        'description' => '屆數',
                    ],
                    '會期' => [
                        'type' => 'integer',
                        'description' => '會期數',
                    ],
                    '臨時會會次' => [
                        'type' => 'string',
                        'description' => '臨時會會次',
                    ],
                    '種類' => [
                        'type' => 'string',
                        'description' => '會議種類',
                    ],
                    '委員會代碼' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'integer',
                            'description' => '委員會代碼',
                        ],
                    ],
                    '委員會代碼:str' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'string',
                            'description' => '委員會名稱',
                        ],
                    ],
                    '標題' => [
                        'type' => 'string',
                        'description' => '會議標題',
                    ],
                ],
            ],
            '影片種類' => [
                'type' => 'string',
                'enum' => ['Clip', 'Full'],
            ],
            '開始時間' => [
                'type' => 'string',
                'format' => 'date-time',
            ],
            '結束時間' => [
                'type' => 'string',
                'format' => 'date-time',
            ],
            '影片長度' => [
                'type' => 'string',
                'pattern' => '^\\d{2}:\\d{2}:\\d{2}$',
                'description' => '影片長度',
            ],
            '支援功能' => [
                'type' => 'array',
                'items' => [ 'type' => 'string' ],
            ],
            'video_url' => [
                'type' => 'string',
                'format' => 'uri',
                'description' => '影片 m3u8 網址',
            ],
            '委員名稱' => [
                'type' => 'string',
                'description' => '委員名稱，若為完整會議時則為「完整會議」',
            ],
            '委員發言時間' => [
                'type' => 'string',
            ],
            '會議時間' => [
                'type' => 'string',
                'format' => 'date-time',
            ],
            '會議名稱' => [
                'type' => 'string',
            ],
            'transcript' => [
                'type' => 'object',
                'properties' => [
                    'pyannote' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'speaker' => [ 'type' => 'string' ],
                                'start' => [ 'type' => 'number' ],
                                'end' => [ 'type' => 'number' ],
                            ],
                            'required' => ['speaker', 'start', 'end'],
                        ],
                    ],
                    'whisperx' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'start' => [ 'type' => 'number' ],
                                'end' => [ 'type' => 'number' ],
                                'text' => [ 'type' => 'string' ],
                            ],
                            'required' => ['start', 'end', 'text'],
                        ],
                    ],
                ],
            ],
            'gazette' => [
                'type' => 'object',
                'properties' => [
                    'lineno' => [
                        'type' => 'integer',
                        'description' => '卷',
                    ],
                    'blocks' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'string',
                                'description' => '公報逐字稿內文',
                            ],
                        ],
                    ],
                    'agenda' => [
                        'type' => 'object',
                        'properties' => [
                            'page_start' => [
                                'type' => 'integer',
                                'description' => '公報議程開始頁碼',
                            ],
                            'page_end' => [
                                'type' => 'integer',
                                'description' => '公報議程結束頁碼',
                            ],
                            'meet_id' => [
                                'type' => 'string',
                                'description' => '會議代碼',
                            ],
                            'speakers' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'string',
                                    'description' => '發言人姓名',
                                ],
                            ],
                            'meetingDate' => [
                                'type' => 'string',
                                'format' => 'date',
                                'description' => '會議日期',
                            ],
                            'gazette_id' => [
                                'type' => 'string',
                                'description' => '公報 ID',
                            ],
                            'agenda_lcidc_ids' => [
                                'type' => 'array',
                                'items' => [
                                    'type' => 'string',
                                    'description' => 'LCIDC 編號',
                                ],
                            ],
                            'meet_name' => [
                                'type' => 'string',
                                'description' => '會議名稱',
                            ],
                            'content' => [
                                'type' => 'string',
                                'description' => '議程內容',
                            ],
                            'agenda_id' => [
                                'type' => 'string',
                                'description' => '議程 ID',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public static function getEntryProperties()
    {
        return [
            'IVOD代碼' => [
                'type' => 'string',
                'description' => 'IVOD 代碼：full-{IVOD_ID}／clip-{IVOD_ID}（Clip 和 Full 的 IVOD_ID 是兩套獨立編號，數字可能重複）',
            ],
            'IVOD_ID' => [
                'type' => 'integer',
                'description' => 'IVOD 編號（立法院 IVOD 網址上的數字；要搭配 影片種類 才能確定是哪一支）',
            ],
            'IVOD_URL' => [
                'type' => 'string',
                'format' => 'uri',
                'description' => 'IVOD 播放頁面 URL',
            ],
            '日期' => [
                'type' => 'string',
                'format' => 'date',
                'description' => '會議日期',
            ],
            '會議資料' => [
                'type' => 'object',
                'properties' => [
                    '會議代碼' => [
                        'type' => 'string',
                        'description' => '會議代碼',
                    ],
                    '會議代碼:str' => [
                        'type' => 'string',
                        'description' => '即會議標題',
                    ],
                    '屆' => [
                        'type' => 'integer',
                        'description' => '屆數',
                    ],
                    '會期' => [
                        'type' => 'integer',
                        'description' => '會期數',
                    ],
                    '臨時會會次' => [
                        'type' => 'string',
                        'description' => '臨時會會次',
                    ],
                    '種類' => [
                        'type' => 'string',
                        'description' => '會議種類',
                    ],
                    '委員會代碼' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'integer',
                            'description' => '委員會代碼',
                        ],
                    ],
                    '委員會代碼:str' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'string',
                            'description' => '委員會名稱',
                        ],
                    ],
                    '標題' => [
                        'type' => 'string',
                        'description' => '會議標題',
                    ],
                ],
            ],
            '影片種類' => [
                'type' => 'string',
                'enum' => ['Clip', 'Full'],
            ],
            '開始時間' => [
                'type' => 'string',
                'format' => 'date-time',
            ],
            '結束時間' => [
                'type' => 'string',
                'format' => 'date-time',
            ],
            '影片長度' => [
                'type' => 'integer',
                'description' => '影片長度 (秒數)',
            ],
            '支援功能' => [
                'type' => 'array',
                'items' => [ 'type' => 'string' ],
            ],
            'video_url' => [
                'type' => 'string',
                'format' => 'uri',
                'description' => '影片 m3u8 網址',
            ],
            '會議時間' => [
                'type' => 'string',
                'format' => 'date-time',
                'description' => '會議時間',
            ],
            '會議名稱' => [
                'type' => 'string',
                'description' => '會議名稱',
            ],
            '委員名稱' => [
                'type' => 'string',
                'description' => '委員名稱，若為完整會議時則為「完整會議」',
            ],
            '委員發言時間' => [
                'type' => 'string',
                'description' => '委員發言時間',
            ],
        ];
    }

    public static function getRelations()
    {
        return [
            'speeches' => [
                'type' => 'speech',
                'map' => [
                    'IVOD_ID' => 'IVOD_ID',
                ],
                // 發言的 IVOD_ID 是 Full 的編號；Clip 的編號可能跟某支 Full 一樣，不能拿去查
                'only_if' => ['影片種類' => 'Full'],
                'subject' => 'Full 影片對應到的公報發言（帶影片秒數）',
            ],
        ];
    }
}

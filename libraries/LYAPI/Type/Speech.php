<?php

/**
 * 公報發言（speech index）：公報逐字稿以「一次發言」為單位的 block。
 * 匯入端：ly.govapi.tw 的 imports/gazette/import-speech.php（切分規則在 GazetteSpeechParser.php）。
 * 公報每個字都在某個 block 裡（附件、議事錄也在），所以 q= 關鍵字搜尋等於公報內文全文搜尋。
 *
 * 包含AI=1：一起查 speech_ai index，就是還沒有公報的會議日的 AI 版逐字稿（一則發言一筆，欄位同上，另有 來源、AI版本）。
 * 同一場會議同一天只會有一種來源：有公報就只有公報；沒有公報時是 AI 修正（最新的終結版），再沒有才是 AI 轉錄。
 * 匯入端：ly.govapi.tw 的 imports/segment/index-ai-speech.py。
 */
class LYAPI_Type_Speech extends LYAPI_Type
{
    public static function getTypeSubject()
    {
        return '公報發言';
    }

    public static function getReturnKey()
    {
        return 'speeches';
    }

    public static function getFilterFieldsInfo(): array
    {
        return [
            '屆' => [
                'es_field' => 'term',
                'description' => '屆 [例: 11]',
                'type' => 'integer',
            ],
            '會期' => [
                'es_field' => 'sessionPeriod',
                'description' => '會期 [例: 5]',
                'type' => 'integer',
            ],
            '會議代碼' => [
                'es_field' => 'meet_id',
                'description' => '會議代碼 [例: 委員會-11-5-20-18]',
                'type' => 'string',
            ],
            '會議種類' => [
                'es_field' => 'meet_type',
                'description' => '會議種類 [例: 委員會]',
                'type' => 'string',
            ],
            '委員會代號' => [
                'es_field' => 'committees',
                'description' => '委員會代號 [例: 20]',
                'type' => 'integer',
            ],
            '公報編號' => [
                'es_field' => 'gazette_id',
                'description' => '公報編號 [例: 1154904]',
                'type' => 'string',
            ],
            '公報議程編號' => [
                'es_field' => 'agenda_id',
                'description' => '公報議程編號（對應 meet 的公報發言紀錄.agenda_id）[例: 1154904_00003]',
                'type' => 'string',
            ],
            '文件編號' => [
                'es_field' => 'lcidc_id',
                'description' => '公報子文件編號（LCIDC01_{文件編號}.doc）[例: 1154904_00004]',
                'type' => 'string',
            ],
            '日期' => [
                'es_field' => 'date',
                'description' => '會議日期 [例: 2026-06-10]',
                'type' => 'string',
            ],
            '順序' => [
                'es_field' => 'seq',
                'description' => '在公報文件內的順序（從 0 起）；配合 /meet_sections 的 發言起～發言迄 用區間篩：順序:12,30',
                'type' => 'integer',
            ],
            '區塊種類' => [
                'es_field' => 'kind',
                'description' => '區塊種類：發言／主席程序（主席宣布開會、請某人發言等 60 字以內的程序話）／附件（書面質詢、對照表等）／議事錄（上次會議議事錄全文）／宣讀表決／標題（文件開頭的時間地點主席）',
                'type' => 'string',
                'enum' => ['發言', '主席程序', '附件', '議事錄', '宣讀表決', '標題'],
            ],
            '發言者' => [
                'es_field' => 'speaker_name',
                'description' => '發言者（正規化後的姓名，主席已換成主席本人姓名）[例: 林德福]',
                'type' => 'string',
            ],
            '發言者身分' => [
                'es_field' => 'speaker_role',
                'description' => '發言者身分',
                'type' => 'string',
                'enum' => ['委員', '主席', '官員', '其他'],
            ],
            '發言者機關' => [
                'es_field' => 'speaker_org',
                'description' => '官員、學者專家等發言者的機關（對回會議紀錄開頭的與會人員名單）[例: 勞動部]',
                'type' => 'string',
            ],
            '表決代碼' => [
                'es_field' => 'vote_id',
                'description' => '宣讀表決名單的那則發言對應的表決（/vote/{表決代碼}）[例: 1156601_00002_61]',
                'type' => 'string',
            ],
            '提案人' => [
                'es_field' => 'proposals.proposers',
                'description' => '宣讀的提案裡的提案人 [例: 廖偉翔]',
                'type' => 'string',
            ],
            '連署人' => [
                'es_field' => 'proposals.cosigners',
                'description' => '宣讀的提案裡的連署人 [例: 賴士葆]',
                'type' => 'string',
            ],
            '提案黨團' => [
                'es_field' => 'proposals.caucus',
                'description' => '黨團提案的提案黨團 [例: 民主進步黨立法院黨團]',
                'type' => 'string',
            ],
            '議程項目議案編號' => [
                'es_field' => 'agenda_items.bill_no',
                'description' => '院會報告事項議程項目對到的議案編號 [例: 202110243360000]',
                'type' => 'string',
            ],
            '黨團代表' => [
                'es_field' => 'consensus.representatives',
                'description' => '黨團共識／協商結論上的黨團代表 [例: 傅崐萁]',
                'type' => 'string',
            ],
            '發言者原文' => [
                'es_field' => 'speaker_raw',
                'description' => '公報上的發言者寫法 [例: 林委員德福]',
                'type' => 'string',
            ],
            '質詢輪次委員' => [
                'es_field' => 'turn_speaker',
                'description' => '這個 block 所在的質詢輪次是哪位委員的（委員質詢與官員答詢同一輪）[例: 林德福]',
                'type' => 'string',
            ],
            '時間來源' => [
                'es_field' => 'time_source',
                'description' => '發言時間的來源：gazette-clock（公報時鐘戳記）／clip（IVOD Clip 起點）／ai-transcript（與 IVOD 完整影片的 AI 逐字稿對齊）／interpolated（沿用前一個錨點，或在前後兩個錨點之間依字數內插）',
                'type' => 'string',
                'enum' => ['gazette-clock', 'clip', 'ai-transcript', 'interpolated'],
            ],
            '來源' => [
                'es_field' => 'source',
                'description' => '加 包含AI=1 時才有 AI 版：AI修正（AI 逐字稿經語者校正與文字修正的版本）／AI轉錄（影片語音辨識原始結果）。公報發言沒有這個欄位，不能用來篩公報',
                'type' => 'string',
                'enum' => ['AI修正', 'AI轉錄'],
            ],
            'IVOD_ID' => [
                'es_field' => 'video.ivod_id',
                'description' => '對應的 Full 影片 IVOD_ID [例: 17504]',
                'type' => 'integer',
            ],
        ];
    }

    public static function getFieldMap()
    {
        return [
            'id' => '發言編號',
            'lcidc_id' => '文件編號',
            'gazette_id' => '公報編號',
            'agenda_id' => '公報議程編號',
            'meet_id' => '會議代碼',
            'meet_type' => '會議種類',
            'term' => '屆',
            'sessionPeriod' => '會期',
            'committees' => '委員會代號',
            'date' => '日期',
            'seq' => '順序',
            'block_line' => '段落行號',
            'kind' => '區塊種類',
            'section' => '段落',
            'speaker_raw' => '發言者原文',
            'speaker_name' => '發言者',
            'speaker_role' => '發言者身分',
            'speaker_title' => '發言者職稱',
            'speaker_org' => '發言者機關', // 官員、學者專家等對回會議紀錄開頭的與會人員名單得到的機關（例：洪部長申翰 → 勞動部）；立法院幕僚為「立法院」，對不到為 null
            'turn_seq' => '質詢輪次',
            'turn_speaker' => '質詢輪次委員',
            'text' => '內文',
            'chars' => '字數',
            'time_start' => '發言時間',
            'time_source' => '時間來源',
            'clip_id' => 'Clip_IVOD_ID',
            'video' => '影片',
            'video.ivod_id' => 'IVOD_ID',
            'video.offset' => '秒數',
            'video.end' => '結束秒數', // AI 版才有：這則發言結束的影片秒數
            'page_start' => '公報起始頁',
            'page_end' => '公報結束頁',
            'pdf_file' => 'PDF檔名',
            'pdf_page' => 'PDF起始頁',
            'source_url' => '來源網址',
            'images' => '圖片', // 這則發言內嵌的公報圖片（掃描的書面報告、手寫提案單、對照表…），依出現順序；分隔線等小圖不列
            'images.url' => '網址',
            'images.thumb' => '縮圖網址', // 寬 300px 的 jpg；還沒產生時為 null
            'images.width' => '寬',
            'images.height' => '高',
            'images.ocr' => 'OCR文字', // 掃描圖用 PaddleOCR 轉的文字（目前只做修正動議），未經人工校對；表格依欄位分段、欄與欄空一行
            'images.ocr_score' => 'OCR信心', // OCR 各文字框信心分數的平均（0～1），不代表內容正確
            'vote_id' => '表決代碼', // 宣讀表決名單那則才有，對應 /vote/{表決代碼}
            'proposals' => '提案', // 宣讀的提案（附件裡的「案由／提案人／連署人」），一則常包好幾案，一案一筆
            'proposals.title' => '標題', // 例：民進黨黨團提案、委員廖偉翔等提案
            'proposals.subtitle' => '副標', // 例：院會提案
            'proposals.reason' => '案由',
            'proposals.other_text' => '其他內容', // 案由之後、提案人之前的說明等
            'proposals.caucus' => '提案黨團', // 黨團提案才有，例：民主進步黨立法院黨團
            'proposals.proposers' => '提案人', // 委員姓名（對回委員資料的寫法）
            'proposals.cosigners' => '連署人',
            'proposals.proposers_raw' => '提案人原文',
            'proposals.cosigners_raw' => '連署人原文',
            'proposals.line_start' => '起始行', // 這一案在內文（以換行切開）的第幾行，從 0 起算
            'proposals.line_end' => '結束行',
            'agenda_items' => '議程項目', // 院會報告事項的議程項目（「一、本院委員…擬具「…草案」，請審議案。／議事處意見：…」）
            'agenda_items.number' => '序號',
            'agenda_items.text' => '案由',
            'agenda_items.opinion' => '議事處意見',
            'agenda_items.bill_no' => '議案編號', // 對到的議案（/bill/{議案編號}），陣列：行政院一案送多部法律時會有多筆；對不到為空陣列
            'agenda_items.bill_type' => '議案類別', // 陣列，跟議案編號一一對應
            'agenda_items.line_start' => '起始行',
            'agenda_items.line_end' => '結束行',
            'consensus' => '黨團共識', // 發言裡附的黨團共識／協商結論
            'consensus.title' => '標題',
            'consensus.items' => '條文',
            'consensus.representatives' => '黨團代表', // 委員姓名，照公報順序
            'consensus.line_start' => '起始行',
            'consensus.line_end' => '結束行',
            'source' => '來源', // 公報／AI修正／AI轉錄（公報發言在 ES 裡沒有這個欄位，輸出時補上「公報」）
            'ai_version' => 'AI版本', // AI 版才有，對應 /meet_ai_transcript 的版本，例：終結版-2；AI 轉錄為「原始」
            'imported_at' => '匯入時間',
        ];
    }

    public static function getIdFieldsInfo()
    {
        return [
            '發言編號' => [
                'path_name' => 'id',
                'type' => 'string',
                'example' => '1154904_00004-0017',
            ],
        ];
    }

    public static function queryFields()
    {
        return [
            '內文',
            '段落',
        ];
    }

    /** 「順序」在每份公報文件內重新起算，排順序時先排文件編號（同一方向），多份文件的會議才不會交錯 */
    public static function sortPrefix($field_name)
    {
        return $field_name === '順序' ? ['lcidc_id'] : [];
    }

    public static function sortFields()
    {
        return [
            '日期',
            '順序',
            '發言時間',
        ];
    }

    public static function aggMap()
    {
        return [
            '委員會代號' => ['committee', ['委員會代號', '委員會名稱']],
        ];
    }

    public static function defaultHidden()
    {
        return [
            'param' => '包含AI',
            'description' => '加 包含AI=1 時，一起列出還沒有公報的會議日的 AI 版逐字稿發言（發言編號 ai-{IVOD_ID}-{秒數}，來源為 AI修正 或 AI轉錄）。同一場會議同一天只會有一種來源：有公報就只有公報，公報出來後 AI 版會移除；預設只列公報',
            'extra_index' => 'speech_ai',
        ];
    }

    public static function customData($data, $id)
    {
        // 公報發言在 ES 裡沒有 來源，補上「公報」；AI 版（speech_ai，_id 為 ai-…）一定有 來源，
        // 沒有表示 output_fields 沒選這個欄位，不能補成公報
        if (!isset($data->來源) and strpos($id, 'ai-') !== 0) {
            $data->來源 = '公報';
        }
        return $data;
    }

    public static function getRelations()
    {
        return [
            'meets' => [
                'type' => 'meet',
                'map' => [
                    '會議代碼' => '會議代碼',
                ],
                'subject' => '這段發言所屬的會議',
            ],
        ];
    }
}

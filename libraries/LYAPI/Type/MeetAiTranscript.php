<?php

/**
 * 會議 AI 逐字稿版本（meet_ai_transcript index）：IVOD 影片的 AI 逐字稿（whisperx 聽寫＋pyannote 認人），
 * 經不同處理階段（原始、規則層、LLM 整理…）各存一個版本，每個版本附逐字稿段落與段落切分（跟 /meet_sections 同欄位）。
 * 用途是公報出版前（會議後約一個月）先有一份切好段落、帶影片秒數的會議紀錄；版本之間可以比較。
 * 一場會議一個版本一筆，編號＝{會議代碼}|{版本}。逐字稿、段落整包存在這一筆裡，不另建索引、不能全文搜尋。
 * 匯入端：ly.govapi.tw 的 imports/segment/asr_segment.py。
 */
class LYAPI_Type_MeetAiTranscript extends LYAPI_Type
{
    public static function getTypeSubject()
    {
        return '會議 AI 逐字稿版本';
    }

    public static function getReturnKey()
    {
        return 'meet_ai_transcripts';
    }

    public static function getFilterFieldsInfo(): array
    {
        return [
            '屆' => [
                'es_field' => 'term',
                'description' => '屆 [例: 11]',
                'type' => 'integer',
            ],
            '會議代碼' => [
                'es_field' => 'meet_id',
                'description' => '會議代碼 [例: 院會-11-6-6]',
                'type' => 'string',
            ],
            '會議種類' => [
                'es_field' => 'meet_type',
                'description' => '會議種類 [例: 委員會]',
                'type' => 'string',
            ],
            '日期' => [
                'es_field' => 'dates',
                'description' => '有 AI 逐字稿的會議日期 [例: 2026-11-06]',
                'type' => 'string',
            ],
            '版本' => [
                'es_field' => 'version',
                'description' => '處理階段與規則版本 [例: 規則層-1]',
                'type' => 'string',
            ],
            'IVOD_ID' => [
                'es_field' => 'ivod_ids',
                'description' => '用到的完整會議影片 [例: 17808]',
                'type' => 'integer',
            ],
        ];
    }

    public static function getFieldMap()
    {
        return [
            'id' => '編號',
            'meet_id' => '會議代碼',
            'meet_type' => '會議種類',
            'term' => '屆',
            'dates' => '日期',
            'version' => '版本',
            'version_label' => '版本說明',
            'segmenter' => '切分器',
            'source' => '規則來源',
            'ivod_ids' => 'IVOD_ID',
            'paragraph_count' => '逐字稿段數',
            'section_count' => '段落數',
            'updated_at' => '更新時間',
            'stats' => '處理統計',
            'paragraphs' => '逐字稿',
            'paragraphs.seq' => '順序',
            'paragraphs.lcidc_id' => '文件編號',
            'paragraphs.date' => '日期',
            'paragraphs.speaker' => '發言者',
            'paragraphs.text' => '內容',
            'paragraphs.ivod_id' => 'IVOD_ID',
            'paragraphs.start' => '開始秒數',
            'paragraphs.end' => '結束秒數',
            // 段落欄位跟 /meet_sections 相同；文件編號、發言起迄指向上面的 逐字稿（文件編號＋順序），不是公報 /speeches
            'sections' => '段落',
            'sections.id' => '段落編號',
            'sections.meet_id' => '會議代碼',
            'sections.meet_type' => '會議種類',
            'sections.segmenter' => '切分器',
            'sections.segmenter_version' => '切分版本',
            'sections.term' => '屆',
            'sections.date' => '日期',
            'sections.session_no' => '單元序',
            'sections.session_name' => '單元名稱',
            'sections.session_kind' => '單元種類',
            'sections.session_dates' => '單元日期',
            'sections.session_tags' => '單元標籤',
            'sections.section_no' => '段序',
            'sections.section_type' => '段類型',
            'sections.name' => '段名',
            'sections.tags' => '標籤',
            'sections.unit_kind' => '段種類',
            'sections.vote' => '表決',
            'sections.vote.item' => '案號',
            'sections.vote.what' => '事項',
            'sections.vote.type' => '型態',
            'sections.lcidc_id' => '文件編號',
            'sections.seq_start' => '發言起',
            'sections.seq_end' => '發言迄',
            'sections.seqs' => '發言順序',
            'sections.block_count' => '發言數',
            'sections.speakers' => '發言者',
            'sections.sample' => '摘句',
        ];
    }

    public static function getIdFieldsInfo()
    {
        return [
            '編號' => [
                'path_name' => 'id',
                'type' => 'string',
                'example' => '院會-11-6-6|規則層-1',
            ],
        ];
    }

    /**
     * 列表預設不含逐字稿與段落（一場上千段）；要內容用 /meet_ai_transcript/{編號}
     */
    public static function outputFields()
    {
        return [
            '編號',
            '會議代碼',
            '會議種類',
            '屆',
            '日期',
            '版本',
            '版本說明',
            '切分器',
            '規則來源',
            'IVOD_ID',
            '逐字稿段數',
            '段落數',
            '更新時間',
            '處理統計',
        ];
    }

    public static function queryFields()
    {
        return [];
    }

    public static function sortFields()
    {
        return [
            '會議代碼',
            '版本',
        ];
    }

    public static function getRelations()
    {
        return [
            'meets' => [
                'type' => 'meet',
                'map' => [
                    '會議代碼' => '會議代碼',
                ],
                'subject' => '這份逐字稿所屬的會議',
            ],
        ];
    }
}

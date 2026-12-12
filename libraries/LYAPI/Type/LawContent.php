<?php

class LYAPI_Type_LawContent extends LYAPI_Type
{
    public static function getEnpointGroup()
    {
        return 'Law';
    }

    public static function getTypeSubject()
    {
        return '法條';
    }

    public static function getFieldMap()
    {
        // https://data.ly.gov.tw/
        //  => https://data.ly.gov.tw/odw/LawNo.pdf 法律編號
        return [
            'law_id' => '法律編號',
            'version_id' => '版本編號',
            'idx' => '順序',
            'rule_no' => '條號',
            'content' => '內容',
            'section_name' => '章名',
            'law_content_id' => '法條編號',
            'reason' => '立法理由',
            'current' => '現行版',
            'version_trace' => '版本追蹤',
            'ocr' => 'OCR',
        ];
    }

    public static function getFilterFieldsInfo(): array
    {
        return [
            '法律編號' => [
                'es_field' => 'law_id.keyword',
                'description' => '法律編號 [例: 90481]',
                'type' => 'string',
            ],
            '版本編號' => [
                'es_field' => 'version_id.keyword',
                'description' => '版本編號 [例: 90481:90481:1944-02-29-制定:1]',
                'type' => 'string',
            ],
            '順序' => [
                'es_field' => '',
                'description' => '順序 [例: 1]',
                'type' => 'integer',
            ],
            '條號' => [
                'es_field' => 'rule_no.keyword',
                'description' => '條號 [例: 第一條]',
                'type' => 'string',
            ],
            '現行版' => [
                'es_field' => 'current.keyword',
                'description' => '現行版（三讀未公布：三讀後沒有總統公布的 OCR 版本，見 包含OCR）',
                'type' => 'string',
                'enum' => ['現行', '非現行', '三讀未公布'],
            ],
            '版本追蹤' => [
                'es_field' => 'version_trace.keyword',
                'description' => '版本追蹤 [例: new]',
                'type' => 'string',
            ],
        ];
    }

    public static function defaultHidden()
    {
        return [
            'param' => '包含OCR',
            'description' => '三讀後沒有總統公布（例：行政院不副署）的法律，用立法院咨請公布文附的三讀通過條文掃描檔 OCR 補上的版本，預設不列出；加 包含OCR=1 才列出（直接指定版本編號時一律列出）',
            'unless_filters' => ['版本編號'],
            'must_not' => [
                ['term' => ['ocr' => true]],
            ],
        ];
    }

    public static function getIdFieldsInfo()
    {
        return [
            '法條編號' => [
                'path_name' => 'id',
                'type' => 'string',
                'example' => '90481:90481:1944-02-29-制定:0',
            ],
        ];
    }

    public static function queryFields()
    {
        return [
            '內容',
            '立法理由',
        ];
    }

    public static function aggMap()
    {
        return [
            '法律編號' => ['law', ['法律編號', '名稱']],
        ];
    }

    public static function defaultLimit()
    {
        return 500;
    }

    public static function sortFields()
    {
        return [
            '法律編號',
            '版本編號<',
            '順序<',
        ];
    }
}

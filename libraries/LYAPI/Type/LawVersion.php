<?php

class LYAPI_Type_LawVersion extends LYAPI_Type
{
    public static function getEnpointGroup()
    {
        return 'Law';
    }

    public static function getTypeSubject()
    {
        return '法律版本';
    }

    public static function getFieldMap()
    {
        // https://data.ly.gov.tw/
        //  => https://data.ly.gov.tw/odw/LawNo.pdf 法律編號
        return [
            'law_id' => '法律編號',
            'version_id' => '版本編號',
            'date' => '日期',
            'action' => '動作',
            'history' => '歷程',
            'current' => '現行版本',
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
                'description' => '版本編號 [例: 90481:1944-02-29-制定]',
                'type' => 'string',
            ],
            '日期' => [
                'es_field' => 'date',
                'description' => '日期 [例: 1944-02-29]',
                'type' => 'string',
            ],
            '動作' => [
                'es_field' => 'action.keyword',
                'description' => '動作 [例: 制定]',
                'type' => 'string',
            ],
            '歷程.主提案' => [
                'es_field' => 'history.主提案.keyword',
                'description' => '歷程.主提案 [例: 張子揚]',
                'type' => 'string',
            ],
            '歷程.進度' => [
                'es_field' => 'history.進度.keyword',
                'description' => '歷程.進度 [例: 一讀]（三讀之後另有 覆議、咨請公布、總統公布）',
                'type' => 'string',
            ],
            '歷程.總統令字號' => [
                'es_field' => 'history.總統令字號.keyword',
                'description' => '公布這個版本的總統令字號，資料來自歐噴資料庫「總統令」[例: 華總一經字第11400124061號]',
                'type' => 'string',
            ],
            '歷程.發文字號' => [
                'es_field' => 'history.發文字號.keyword',
                'description' => '立法院咨請總統公布的發文字號 [例: 台立院議字第1140703898號]',
                'type' => 'string',
            ],
            '現行版本' => [
                'es_field' => 'current.keyword',
                'description' => '現行版本',
                'type' => 'string',
                'enum' => ['現行', '非現行'],
            ],
        ];
    }

    public static function getIdFieldsInfo()
    {
        return [
            '版本編號' => [
                'path_name' => 'id',
                'type' => 'string',
                'example' => '90481:1944-02-29-制定',
            ],
        ];
    }

    public static function aggMap()
    {
        return [
            '法律編號' => ['law', ['法律編號', '名稱']],
        ];
    }

    public static function sortFields()
    {
        return [
            '法律編號',
            '日期<',
        ];
    }

    public static function getRelations()
    {
        return [
            'contents' => [
                'type' => 'law_content',
                'map' => [
                    '版本編號' => '版本編號',
                ],
                'subject' => '法律版本包含的法條',
            ],
        ];
    }
}

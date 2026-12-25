<?php

class ApiController extends MiniEngine_Controller
{
    public function collectionsAction($type)
    {
        OpenFunAPIHelper::checkUsage([
            'service' => 'lyapi2',
            'class' => "{$type}_collection",
        ]);
        $http_status = 200;
        try {
            $ret = LYAPI_SearchAction::getCollections($type, $_SERVER['QUERY_STRING']);
        } catch (LYAPI_BadRequest $e) {
            $http_status = 400;
            header('HTTP/1.1 400 Bad Request', true, 400);
            $ret = [
                'error' => true,
                'message' => $e->getMessage(),
            ];
        } catch (Exception $e) {
            $uniqid = MiniEngineHelper::uniqid(8);
            if (strpos($e->getMessage(), 'Result window is too large')) {
                $http_status = 413;
                header('HTTP/1.1 413 Payload Too Large', true, 413);
                $message = "錯誤，請縮小查詢範圍或調整分頁參數後重試";
            } else {
                $http_status = 500;
                header('HTTP/1.1 500 Internal Server Error', true, 500);
                $message = "錯誤，錯誤代碼為 " . $uniqid;
                error_log("[$uniqid] " . $e->getMessage());
            }
            $ret = [
                'error' => true,
                'message' => $message,
            ];
        }
        OpenFunAPIHelper::apiDone([
            'size' => strlen(json_encode($ret, JSON_UNESCAPED_UNICODE)),
            'count' => $this->countRecords($ret, LYAPI_Type::run($type, 'getReturnKey')),
            'http_status' => $http_status,
        ]);
        return $this->cors_json($ret);
    }

    public function itemAction($type, $id, $sub)
    {
        // 質詢編號 2026-11 從「屆-會期-會次-編號」改成「屆-會期-編號」（每會期連續編號，同一則在多次院會刊登只算一筆）；
        // 舊四段式網址 301 到新編號。編號相同內容不同的少數例外有「-會次」後綴，所以兩種都試
        if ($type === 'interpellation' and preg_match('#^(\d+)-(\d+)-(\d+)-(\d+)$#', $id[0] ?? '', $m)) {
            foreach (["{$m[1]}-{$m[2]}-{$m[4]}", "{$m[1]}-{$m[2]}-{$m[4]}-{$m[3]}"] as $new_id) {
                $obj = Elastic::dbQuery("/{prefix}interpellation/_doc/{$new_id}", 'GET');
                if ($obj->found ?? false) {
                    $url = "/interpellation/{$new_id}" . ($sub ? '/' . implode('/', $sub) : '') . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : '');
                    return $this->redirect($url, 301);
                }
            }
        }
        // IVOD 2026-12-25 起用 IVOD代碼（full-{編號}／clip-{編號}）；舊的純數字照常可查：< 50000 當 Full、其他當 Clip
        // （改代碼當時 Full 最大 17941、Clip 最小 86191）。不轉址，直接換成代碼查，不會跟轉址的用戶端壞掉
        if ($type === 'ivod' and preg_match('#^\d+$#', $id[0] ?? '')) {
            $id[0] = (intval($id[0]) < 50000 ? 'full-' : 'clip-') . intval($id[0]);
        }
        OpenFunAPIHelper::checkUsage([
            'service' => 'lyapi2',
            'class' => "{$type}_item",
        ]);
        $http_status = 200;
        try {
            $ret = LYAPI_SearchAction::getItem($type, $id, $sub, $_SERVER['QUERY_STRING']);
        } catch (LYAPI_BadRequest $e) {
            // 子資料（/meet/{id}/speeches?sort=…）的參數錯誤也回 400
            $http_status = 400;
            header('HTTP/1.1 400 Bad Request', true, 400);
            $ret = [
                'error' => true,
                'message' => $e->getMessage(),
            ];
        }
        OpenFunAPIHelper::apiDone([
            'size' => strlen(json_encode($ret, JSON_UNESCAPED_UNICODE)),
            'count' => $this->countRecords($ret),
            'http_status' => $http_status,
        ]);
        return $this->cors_json($ret);
    }

    /**
     * 計算回應中實際回傳的資料筆數，供 usage log 的 record_count 使用
     * 有指定 $return_key 時直接取該欄位；單筆資料（data）算 1；
     * 子資料（如 /bill/{id}/related_bills）回傳型別不固定，取第一個非中介資料的陣列欄位
     */
    protected function countRecords($ret, $return_key = null)
    {
        if (!is_object($ret) or ($ret->error ?? false)) {
            return 0;
        }
        if ($return_key !== null) {
            return is_array($ret->{$return_key} ?? null) ? count($ret->{$return_key}) : 0;
        }
        if (isset($ret->data)) {
            return 1;
        }
        $meta_keys = ['supported_filter_fields', 'supported_relations', 'relations', 'aggs', 'sort', 'output_fields', 'id_fields'];
        foreach (get_object_vars($ret) as $k => $v) {
            if (is_array($v) and !in_array($k, $meta_keys)) {
                return count($v);
            }
        }
        return 0;
    }
}

<?php

define('MINI_ENGINE_LIBRARY', true);
define('MINI_ENGINE_ROOT', __DIR__);
include(__DIR__ . '/mini-engine.php');
if (file_exists(__DIR__ . '/config.inc.php')) {
    include(__DIR__ . '/config.inc.php');
} elseif (file_exists("/srv/config/v2.ly.govapi.tw.inc.php")) {
    include("/srv/config/v2.ly.govapi.tw.inc.php");
}
set_include_path(
    __DIR__ . '/libraries'
    . PATH_SEPARATOR . __DIR__ . '/models'
);
MiniEngine::initEnv();
OpenFunAPIHelper::setUsageLogPath('/srv/data/v2.ly.govapi.tw/usage');
// 與 portal verify_token 用的同一把 secret；設了才採用 portal MCP 轉送的 X-OpenFun-Client-IP（usage log 記呼叫端 IP、標 via=portal-mcp）
if (getenv('VERIFY_TOKEN_SECRET')) {
    OpenFunAPIHelper::setInternalSecret(getenv('VERIFY_TOKEN_SECRET'));
}

# 立法院 API（LYAPI） — `tw.openfun~api~legislation`

給 AI 閱讀的使用指引。人類可在 https://data.openfun.tw/datasets/tw.openfun~api~legislation 看到資料集說明。

---

## ⚠️ 開始之前（AI agent 必讀）

**Base URL**：`https://ly.govapi.tw/v2`
**認證**：使用 data.openfun.tw 核發的 Bearer Token 可解除流量限制；不帶 Token 仍可呼叫，但訪客依來源 IP 限流（門檻隨時調整，不保證特定數字）。雲端主機、AI agent 平台等共用 IP 很可能一開始就被擋（HTTP 429），稍後重試多半仍是 429，請直接引導使用者註冊帳號取得 Token。
**回應格式**：一律 `application/json`，CORS 完全開放（前端可直接呼叫）。

最簡查詢範例：
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://ly.govapi.tw/v2/bills?limit=1"
```

**透過歐噴 MCP 連線的 agent**：直接用 `openfun_api_call` 工具（slug `tw.openfun~api~legislation`、path 為相對於 Base URL 的路徑）呼叫本 API，不需要自己取得 Token，以下可跳過。查詢參數**整串寫在 path 裡**（例：`/speeches?文件編號=1154904_00004&順序:141,213&output_fields=順序&output_fields=內文`）：範圍篩選 `欄位:起,迄` 沒有 `=`，放進 query 物件會變成不認得的參數而回 400；重複給的參數（`output_fields`、`sort`、`agg`）也直接在 path 裡重複寫。

**取得 Token 方式（Device Authorization Grant）：**
```bash
# 步驟一：取得驗證連結
curl -s -X POST https://data.openfun.tw/api/v1/auth/device

# 步驟二：在瀏覽器開啟回應中的 verification_uri_complete，用 Google 帳號登入授權

# 步驟三：在同一個程序裡每 5 秒輪詢，拿到 Token 就直接保存使用
curl -s -X POST https://data.openfun.tw/api/v1/auth/token \
  -H "Content-Type: application/json" \
  -d '{"grant_type": "device_code", "device_code": "DEVICE_CODE_FROM_STEP1"}'
# 尚未同意（HTTP 200）：{"error": "authorization_pending"} → 5 秒後再試
# 成功：{"access_token": "ofk_...", "expires_in": 86400} → 只回傳這一次
# HTTP 400 invalid_grant：device_code 不存在或已領過 Token → 重新從步驟一開始
```
**device_code 是一次性的，Token 只回傳一次**：不要先用測試指令試領再正式使用，發起、輪詢、保存、查詢要在同一個程序完成。
若無 Token，也可在 https://data.openfun.tw/user 登入後從 Dashboard 取得長效 API 金鑰。

禁止用 WebFetch 抓 HTML 頁面，請直接呼叫 API。

---

## ⚠️ 附給使用者看的網址：不要自己組（AI agent 必讀）

本 API 只回資料，沒有網頁。回答時要附讓使用者打開核對的網址，**只能用下表或該網站 skill 寫的格式，不准照一般網站習慣猜**（例如 `meet.php?id=`、`/meeting/{id}` 都不存在）；格式查不到就不附網址，改給會議代碼等識別碼。

| 要給使用者看的 | 網址 | 參數來自 |
|---|---|---|
| 一場會議（逐字稿、影片） | `https://lymeet.openfun.app/meet/{會議代碼}` | `/meets` 的 `會議代碼`（例 `委員會-11-6-36-10`，中文要網址編碼） |
| 公報的某一段發言（影片跳到那段） | `https://lymeet.openfun.app/meet/{會議代碼}#{發言編號}` | `/speeches` 的 `發言編號` |
| 還沒有公報的會議，AI 逐字稿的某個時間點 | `https://lymeet.openfun.app/meet/{會議代碼}#ai-{IVOD_ID}-{秒數}` | `包含AI=1` 時 `/speeches` 回的 `影片.IVOD_ID`、`影片.秒數`（Full 影片，從影片開頭算起的整數秒） |
| 一部法律的條文、修法經過 | `https://lawtrace.tw/law/history/{法律編號}` | `/laws` 的 `法律編號` |

其他頁面（跨多天會議的某一天、某位立委的發言、法律某個版本、議案對照表等）的格式，請先讀 [`tw.openfun~skill~lymeet`](https://data.openfun.tw/datasets/tw.openfun~skill~lymeet)（會議、發言）或 [`tw.openfun~skill~lawtrace`](https://data.openfun.tw/datasets/tw.openfun~skill~lawtrace)（法律、議案）再組。

## ⚠️ 分頁深度限制（Elasticsearch result window）

底層是 Elasticsearch，`(page - 1) * limit + limit` 超過 **10000** 時會回 `413`：

```json
{"error": true, "message": "錯誤，請縮小查詢範圍或調整分頁參數後重試"}
```

例如 `limit=100` 時，`page` 最多只能到 100（`https://ly.govapi.tw/v2/bills?limit=100&page=101` 會 413）。想深入瀏覽超過一萬筆以後的資料時，**用篩選參數縮小範圍**，不要單靠加大 `page`。

`limit` 預設 100（未帶 `limit` 時的實測值）。

---

## ⚠️ 控制每次拿的資料量（AI agent 必讀）

會議、逐字稿的資料很大：一場院會的公報發言約 1300 則、14 萬字（約 420KB），`/meet/{會議代碼}` 單筆就可能 80KB 以上。先看自己屬於哪一種情境：

**A. 回應會直接進到你的 context（MCP 工具、直接讀 curl 輸出）**：每次呼叫控制在 **20KB 以內**（約 6000 中文字）。回應留在 context 裡會一直佔空間，而且有些 MCP 客戶端單次上限約 50KB，超過會被截斷。

**B. 你能寫程式、把回應存成檔案再處理（例如用 curl 寫檔，再用 jq、Python 篩選統計）**：可以大量抓（整場逐字稿、整年的發言都可以），用 `limit=100` 翻頁存檔即可；但**不要把整包 JSON 印出來看**，只把篩選、統計後的結果帶回對話。仍要遵守流量限制（帶 Token）與上面的分頁深度上限。

情境 A 的做法：

1. **一律帶 `output_fields`**，只拿要用的欄位。單筆端點不能限定欄位，大筆資料改用列表端點：`/meets?會議代碼=院會-11-6-8&output_fields=會議代碼&output_fields=會議標題&output_fields=日期`（0.7KB；單筆 `/meet/院會-11-6-8` 是 88KB）。
2. **`limit` 依每筆大小設**，不要用預設的 100：

| 查詢 | 建議 `limit` | 實測大小 |
|------|------|------|
| `/speeches` 只取 `順序`、`發言者`、`發言者身分`、`內文` | 20～40 | 每則約 0.25～0.7KB；全欄位 100 則是 130～170KB |
| `/speeches?q=…` 不取 `內文`（只回 `內文:highlight` 片段） | 30～50 | 30 則約 16KB |
| `/meet_sections` 只取目錄欄位（見下方） | 一場會議全部（200） | 院會一場約 16KB；全欄位約 60KB |

3. **先目錄、後內容；先搜尋片段、後全文**（見下方「長逐字稿分層取得」）。
   - 一場會議的公報發言常分在**好幾個 `文件編號`**，段落目錄每一段要用**那一段自己的** `文件編號`＋`發言起`～`發言迄` 拿內容。
   - 一個 `會議代碼` 可能**開好幾天**（院會常見：例如 院會-11-6-8 含 11-20 的議案討論與 12-01 的總質詢），問某一天的內容要加 `日期` 篩選。
4. **跳過超長的區塊**：要看口頭發言就加 `區塊種類=發言`，排除附件、議事錄（動輒數萬到數十萬字）；`字數` 超過 15000 的單則發言（極少數）不要整則拿，給使用者 `來源網址`（`字數` 不能當篩選條件，要先取 `字數` 欄位看過再決定）。

### 長逐字稿分層取得

```bash
# 1. 目錄：這場會議分哪些段、每段對到哪些發言（院會一場約 16KB）
/meet_sections?會議代碼=院會-11-6-8&sort=單元序<&sort=段序<&limit=200&output_fields=單元名稱&output_fields=段名&output_fields=段種類&output_fields=日期&output_fields=文件編號&output_fields=發言起&output_fields=發言迄&output_fields=發言數

# 2. 估大小：要讀的那一段每則幾個字（73 則約 6KB），依每批 6000 字以內切
/speeches?文件編號=1154904_00004&順序:141,213&limit=200&output_fields=字數

# 3. 拿內容：一批一批拿
/speeches?文件編號=1154904_00004&順序:141,170&區塊種類=發言&sort=順序<&limit=40&output_fields=順序&output_fields=發言者&output_fields=發言者身分&output_fields=內文

# 只想找某個議題：先搜尋片段，再針對命中的那幾則拿全文（/speech/{發言編號}）
/speeches?q="災害防救"&屆=11&會期=6&limit=30&output_fields=發言編號&output_fields=會議代碼&output_fields=日期&output_fields=發言者
```

要知道一場會議討論什麼：有段落目錄的看目錄的 `單元名稱`／`段名`（同一單元底下可能有好幾個議案，要看 `段名`）；沒有的看會議資料：`/meets?會議代碼=委員會-11-6-15-10&output_fields=會議代碼&output_fields=會議資料`（各天的 `會議事由`），院會另取 `議事網資料`。
委員會非預算審查日等沒有段落目錄的會議，直接用 `/speeches?會議代碼=…&區塊種類=發言&sort=順序<&limit=30&output_fields=…` 翻頁。

---

## 資料型別與端點

一共 14 種資料型別，每種都有「列表」與「單筆」兩種端點：

| 型別 | 列表端點 | 單筆端點 | ID 欄位 |
|------|----------|----------|---------|
| 議案 | `GET /bills` | `GET /bill/{議案編號}` | `議案編號` |
| 立法委員 | `GET /legislators` | `GET /legislator/{屆}/{委員姓名}` | `屆`, `委員姓名` |
| 法律 | `GET /laws` | `GET /law/{法律編號}` | `法律編號` |
| 法律版本 | `GET /law_versions` | `GET /law_version/{版本編號}` | `版本編號` |
| 法條 | `GET /law_contents` | `GET /law_content/{法條編號}` | `法條編號` |
| 委員會 | `GET /committees` | `GET /committee/{委員會代號}` | `委員會代號` |
| 會議 | `GET /meets` | `GET /meet/{會議代碼}` | `會議代碼` |
| 公報 | `GET /gazettes` | `GET /gazette/{公報編號}` | `公報編號` |
| 公報目錄 | `GET /gazette_agendas` | `GET /gazette_agenda/{公報議程編號}` | `公報議程編號` |
| 質詢 | `GET /interpellations` | `GET /interpellation/{質詢編號}` | `質詢編號` |
| 影片（IVOD） | `GET /ivods` | `GET /ivod/{IVOD_ID}` | `IVOD_ID` |
| 表決 | `GET /votes` | `GET /vote/{表決代碼}` | `表決代碼` |
| 公報發言 | `GET /speeches` | `GET /speech/{發言編號}` | `發言編號` |
| 會議段落 | `GET /meet_sections` | `GET /meet_section/{段落編號}` | `段落編號` |

> 注意：URL 路徑一律用底線（`law_versions`、`gazette_agendas`），**不是**駝峰或無底線；例如 `/lawversions` 會 404，必須用 `/law_versions`。
> 列表端點是單數加 s，只有公報發言是不規則複數 `/speeches`（`/speechs` 也接受）。

**ID 格式提醒：**
- `質詢編號` 是 `{屆}-{會期}-{編號}`（例 `11-3-22`），編號是該會期的連續流水號。同一則質詢可能在多次院會的關係文書重複刊登，`會議代碼列表` 列出全部，`刊登紀錄` 列出每次的印發日期與頁碼。舊的四段式 `{屆}-{會期}-{會次}-{編號}`（例 `11-3-8-22`）會 301 轉到新編號。
- `發言編號` 是 `{公報文件編號}-{順序}`（例 `1158101_00005-0711`）。

---

## 通用查詢參數

所有列表端點共用這組參數：

| 參數 | 說明 | 範例 |
|------|------|------|
| `page` / `limit` | 分頁（`limit` 預設 100） | `?page=2&limit=50` |
| `q` | 全文搜尋（各型別搜尋欄位不同，見下方 `supported_filter_fields`）。結果**不依相關度排序**，照該型別的預設排序（例：公報發言是 日期、順序、發言時間）；雙引號是精確詞組；**中文詞不加雙引號會拆成單字各自比對**（`q=長照` 會命中「部長」「護照」），找詞一律加雙引號。多個詞用 `OR` 連（`q="長期照顧" OR "失智"`），path 裡的空白要寫成 `%20`。發言裡常用簡稱（「災防法」「財劃法」），找特定法律時全名與簡稱都要搜 | `?q=食品安全` |
| `sort` | 排序欄位，欄位名後接 `<` 升冪、`>` 降冪（不接預設降冪；**不是** `-` 前綴，`-` 會回錯誤）。多欄位重複給 `sort`（逗號分隔也收）；不認得的欄位回 400 | `?sort=最新進度日期>`、`?sort=單元序<&sort=段序<` |
| `agg` | 對某欄位做聚合統計（回傳於 `aggs`） | `?agg=議案類別` |
| `欄位:起,迄` | 範圍篩選，用 `:` 不是 `=`（`=` 會當成一般值比對）；可只給一邊（`順序:141,`、`順序:,10`）。只有回應 `supported_filter_fields` 裡的欄位能用，其他欄位回 400；回應的 `range` 會列出生效的範圍 | `?日期:2026-11-01,2026-11-30`、`?順序:141,213` |
| `output_fields` | 只回傳指定欄位，**重複給**（不接受逗號分隔）；用來篩選的欄位會自動一併回傳。單筆端點 `/{型別}/{id}` 不支援，要限定欄位改用列表端點加 ID 篩選 | `?output_fields=會議代碼&output_fields=日期` |
| （型別專屬篩選欄位） | 每種型別不同，實際可用欄位會列在回應的 `supported_filter_fields` | `?屆=11&會期=5` |

**不認得的參數**：中文參數不在 `supported_filter_fields` 裡（例：`/ivods?會議代碼=…`，正確是 `會議資料.會議代碼`）、參數名稱是亂碼（urlencode 兩次）、`&amp;`、`output_fields[]` 這種寫法，以及別家 API 的分頁／篩選參數（`per_page`、`size`、`offset`、`term`、`query`…）都回 **400**，錯誤訊息會提示正確寫法。其他不認得的英數參數照常回傳，回應的 `warnings` 會列出被忽略的參數。

**列表回應格式：**
```json
{
  "total": 147241,
  "total_page": 2945,
  "page": 1,
  "limit": 50,
  "bills": [ ... ],
  "filter": {},
  "aggs": [],
  "supported_filter_fields": ["屆", "會期", "議案類別", ...]
}
```

**單筆回應格式：**
```json
{
  "error": false,
  "id": ["202110228820000"],
  "data": { ... },
  "supported_relations": {
    "meets": { "type": "meet", "subject": "議案相關會議" }
  }
}
```
找不到資料時回 `{"error": true, "message": "找不到資料"}`。

**關聯資源（relations）**：單筆端點回應的 `supported_relations` 列出該筆資料可查詢哪些關聯資源，用 `GET /{型別}/{id}/{relation名稱}` 呼叫，回應格式跟該關聯型別的列表端點相同（如下方範例）。

---

## 查詢範例（皆為實測可用）

**1. 議案列表，篩選屆別 + 會期：**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://ly.govapi.tw/v2/bills?屆=11&會期=5&limit=5"
```

**2. 議案全文搜尋：**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://ly.govapi.tw/v2/bills?q=食品安全衛生管理法&limit=5"
```

**3. 議案類別聚合統計：**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://ly.govapi.tw/v2/bills?agg=議案類別&limit=0"
# => {"aggs": [{"agg": "議案類別", "buckets": [{"議案類別": "法律案", "count": 33559}, ...]}]}
```

**4. 立委單筆查詢（以屆+姓名為 ID）：**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://ly.govapi.tw/v2/legislator/11/韓國瑜"
```

**5. 表決查詢，篩選特定委員投贊成票的記錄：**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://ly.govapi.tw/v2/votes?贊成=傅崐萁&limit=5"
```

**6. 議案的關聯會議（relation）：**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://ly.govapi.tw/v2/bill/202110228820000/meets"
```

**7. 公報發言全文搜尋（只搜「發言」區塊、限定某位委員）：**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://ly.govapi.tw/v2/speeches?q=核能&屆=11&區塊種類=發言&發言者=林德福&limit=5"
```

**8. 某場會議的完整發言紀錄（依順序）：**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://ly.govapi.tw/v2/meet/委員會-11-5-20-18/speeches?limit=100"
```
`/meet/{會議代碼}/speeches` 預設就是照會議進行由早到晚（日期、順序由小到大）。`順序` 在每份公報文件內從 0 重新起算（跨天的院會常有十幾份文件），用 `順序` 排序時 API 會自動先排 `文件編號`，不會把不同文件交錯在一起。

**9. 某支 IVOD 影片對應的發言（可拿 `影片.秒數` 做影片跳轉）：**
```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
  "https://ly.govapi.tw/v2/ivod/17717/speeches?時間來源=clip&limit=20"
```

---

## 會議段落（`/meet_sections`）使用要點

公報發言之上的「單元 → 段」標註（段落目錄），一段一筆：`單元序`／`單元名稱`、`段序`／`段名`、`段種類`（person 人段／case 案段／stage 階段段／group 分組標題／procedure 過場／attachment 書面資料）、`標籤`（表決、三讀、逐條討論、協商結論…）、`表決`，以及這段涵蓋的公報發言 `文件編號`＋`發言起`～`發言迄`（/speeches 的 `順序`）。
切分規則依會議種類不同（`切分器`：院會／委員會預算審查／公聽會／黨團協商）；委員會非預算審查日、考察等沒有段落。

```bash
# 一場會議的段落目錄（依單元、段的順序）
curl "https://ly.govapi.tw/v2/meet/委員會-11-5-20-18/meet_sections?sort=單元序<&limit=200"
# 這一段的發言內文：用 文件編號 加 順序 區間
curl "https://ly.govapi.tw/v2/speeches?文件編號=1154904_00004&順序:141,213&sort=順序<"
```
內容很長時請照上方「長逐字稿分層取得」限定欄位、分批拿。

## 立委黨籍的黨徽（`/legislators` 的 `黨籍政黨編號`、`黨籍黨徽`）

`黨籍政黨編號` 是黨籍對到的內政部政黨編號，可用來查歐噴資料庫 [`tw.gov.moi~ref~party`](https://data.openfun.tw/datasets/tw.gov.moi~ref~party)（政黨資訊網政黨資料）。
`黨籍黨徽` 是該政黨在內政部政黨資訊網備案的黨徽，由歐噴資料庫縮成 32×32 透明背景 PNG：`https://lydata.ronny-s3.click/party-icon/{政黨編號}.png`。

- 無黨籍、對不到內政部政黨的，兩個欄位都是 `null`；有政黨編號但內政部沒有黨徽的（例：建國黨），`黨籍黨徽` 是 `null`。
- 立法院與內政部的政黨名稱不一定相同：`台灣團結聯盟` 在內政部叫「台聯黨」（95），已經對好，直接用政黨編號即可，不要用名稱去比對內政部資料。
- 黨徽是 32×32 的小圖，適合 16～32px 的黨籍標示；帶文字的黨徽（親民黨、時代力量、台灣基進）縮小後字看不清楚，但圖形可辨識。
- **授權**：使用時標注「CC-BY 歐噴資料庫, 內政部」。黨徽的著作權及商標權屬各政黨，只用來標示黨籍，不要修改圖形、不要用在暗示政黨背書的地方，也不要把黨徽納入自己作品的開放授權範圍。
- 請直接引用上面的網址，不要再連到內政部政黨資訊網的原圖（避免把流量導到政府網站）。

## 立委的生日、出生地、學歷：查歐噴資料庫的候選人資料

本 API 的 `/legislators` 沒有生日。要查立委的出生日期（或出生地、學歷、歷次參選紀錄），用歐噴資料庫的中選會候選人資料集 [`tw.gov.cec~ref~candidates`](https://data.openfun.tw/datasets/tw.gov.cec~ref~candidates)（MCP 用 `openfun_query`）：

- 用 `q=姓名` 搜，加 `選舉層級=L0`（立法委員選舉）、`當選註記=*`（當選）縮小範圍；欄位 `出生日期`（例 `1989-11-18`）。
- `選舉代碼` 的 `ELC-L0-{N}` 對應第 N 屆立委選舉（`ELC-L0-11` 是 113 年、第 11 屆）。
- 同名的人要用 `政黨`、`選區別` 跟 `/legislators` 的 `黨籍`、`選區名稱` 對；同一個人歷次參選（含議員等其他選舉）用 `人物代碼` 串起來。
- 補選當選、遞補的不分區立委可能沒有對應屆次的當選紀錄，查不到時去掉 `當選註記` 或 `選舉代碼` 條件再找。

```
openfun_query slug=tw.gov.cec~ref~candidates params={"q": "王育敏", "選舉層級": "L0", "當選註記": "*"}
# => 101 年、113 年兩筆，出生日期 1971-04-11
```

## 會議提到的機關（`/meets` 的 `機關`）

`機關` 是會議事由（與標題）提到的中央機關名稱陣列，依五院、部會、署局、獨立機關、國營事業的名稱清單比對，
不分「邀請列席」或「審查其預算」。可篩選 `機關=內政部`，可 `agg=機關` 統計各機關的場數。

## 會議的資料狀態（`/meets` 的 `資料狀態`）

每場會議帶一個匯入端算好的 `資料狀態` 物件，列會議時不必再逐場查 `/ivods`、`/speeches`、`/meet_sections`：
`完整影片`（Full 影片的 IVOD_ID）、`有AI逐字稿`、`公報發言數`、`有公報發言`（黨團協商沒有 `公報發言紀錄`，靠這個判斷公報定稿）、
`切分器`（有段落目錄的會議才有，例：委員會預算審查）、`表決段數`、`三讀段數`、`更新時間`。
可篩選：`資料狀態.切分器=委員會預算審查`、`資料狀態.有AI逐字稿=true`、`資料狀態.有公報發言=true`。
每 3 小時隨會議匯入更新，影片上架後 5 分鐘內更新影片相關欄位。

## 公報發言（`/speeches`）使用要點

公報逐字稿以「一次發言」為一筆（公報本來就是「發言者：內容」一段一段），不是逐句。公報的每個字都落在某個 block（附件、議事錄也是），所以 `q=` 等於公報內文全文搜尋；要只看口頭發言請加 `區塊種類=發言`。

| 欄位 | 說明 |
|------|------|
| `區塊種類` | `發言`／`主席程序`（主席宣布開會、請某人發言等程序話，統計發言時可排除）／`附件`（書面質詢、對照表、書面意見）／`議事錄`（上次會議議事錄全文）／`宣讀表決`／`標題` |
| `發言者原文` / `發言者` / `發言者身分` / `發言者職稱` | 公報寫法（`林委員德福`、`主席`）→ 正規化姓名（主席已換成主席本人姓名）、身分（`委員`／`主席`／`官員`／`其他`）、職稱 |
| `發言者機關` | 官員、學者專家的機關（例：`劉部長世芳` → `內政部`）。找「某機關首長說了什麼」用 `發言者機關=內政部&發言者身分=官員`，再看 `發言者原文`／`發言者職稱` 挑出部長（`發言者職稱` 不能篩選） |
| `質詢輪次` / `質詢輪次委員` | 委員質詢與官員答詢算同一輪，`質詢輪次委員` 是這一輪的委員 |
| `發言時間` / `時間來源` | `gazette-clock`（公報的時鐘戳記）／`clip`（配到該委員同日的 IVOD Clip 起點）／`ai-transcript`（與 Full 影片的 AI 逐字稿對齊，精確到秒，限制在前後公報時鐘戳記之間）／`interpolated`（在前後錨點之間依字數內插或沿用前一個錨點，只保證順序不保證精確） |
| `影片.IVOD_ID` / `影片.秒數` | 對應的整場 Full 影片與秒數偏移；`Clip_IVOD_ID` 是配到的委員 Clip |
| `公報起始頁` / `公報結束頁` / `來源網址` | 公報頁碼與原始文件 |
| `圖片.OCR文字` / `圖片.OCR信心` | **OCR 轉出的文字，未經人工校對，請謹慎使用**。只有掃描圖、沒有文字的內容（目前只做「修正動議」）才有；用 PaddleOCR 辨識，表格依欄位分段（欄與欄空一行，例如再修正條文、修正條文、說明各一段），欄位切錯、直排標題混進內文、錯字都可能發生。引用時要說明來自 OCR，重要的字句請對照 `圖片.網址` 的原圖；`OCR信心` 是辨識分數的平均，不代表內容正確。不能用 `q=` 搜尋 |

限制：公報出刊比開會晚約兩週；考察目前還沒有發言索引（院會、委員會、聯席會議、公聽會、黨團協商都有）；`發言時間` 為 `interpolated` 的只有順序意義。

**查議題時先展開同義說法，用 OR 一次查**：同一件事在會議上常有幾種講法，只查一個詞會漏。查之前先列出同義詞、近義詞、簡稱與常見的不同寫法，用 `OR` 一起查（各詞加雙引號，空格寫成 `%20`），回答時告訴使用者查了哪些詞，讓使用者補充。例：只查 `"跨境鎮壓"` 有 265 則，另有 68 則只講「跨國鎮壓」會漏掉；其他像 長照／長期照顧、核能／核電、NCC／國家通訊傳播委員會。詞庫交給 AI 依問題判斷，API 不做同義詞轉換。

```
/speeches?q="跨境鎮壓"%20OR%20"跨國鎮壓"&包含AI=1&output_fields=會議代碼&output_fields=發言者&output_fields=日期
```

### 還沒有公報的會議：加 `包含AI=1`

公報出刊前（或公聽會這類沒有公報發言紀錄的會議），可加 `包含AI=1` 一起搜尋 IVOD 影片的 AI 逐字稿，一則發言一筆，欄位跟公報發言相同：

- **同一場會議同一天只有一種來源**，不會同時搜到公報和 AI 版的同一段話：有公報就只有公報；沒有公報時是 `AI修正`（AI 逐字稿經語者校正與文字修正的版本，即 `/meet_ai_transcript` 最新的終結版）；再沒有才是 `AI轉錄`（影片語音辨識的原始結果）。公報出刊後 AI 版會自動移除。
- **怎麼辨認**：`來源` 為 `公報`／`AI修正`／`AI轉錄`；AI 版另有 `AI版本`（例：`終結版-2`；AI 轉錄為 `原始`），`發言編號` 為 `ai-{IVOD_ID}-{秒數}`（同一秒有兩則以上時第二則起加 `-2`、`-3`），`影片.秒數`／`影片.結束秒數` 可直接跳轉影片。
- **AI 版沒有公報才有的欄位**（`文件編號`、公報頁碼、`質詢輪次`、提案、`表決代碼`…）；`區塊種類` 一律是 `發言`；`順序` 是當天第幾則。分批拿 AI 版時用 `會議代碼`＋`日期`＋`順序:起,迄`。
- AI 版官員的 `發言者職稱`、`發言者機關` 取自公報裡同一寫法（`劉部長世芳`）最近一次的資料，公報沒出現過的人是 null；`宣讀人員`、`在場人員` 的身分是 `其他`。
- AI 版的發言常被切得很碎（幾個字一則），拿全文前可先只取 `順序`、`字數`、`發言者` 看分布，再用 `順序:起,迄` 分段拿（`字數` 不能篩選）。
- **引用時要註明是 AI 逐字稿**：語音辨識可能聽錯字、認錯發言者（`發言者身分` 為 `待確認` 的是辨識不出是誰），正式引用請以公報為準。
- 篩選 `來源=AI修正` 或 `來源=AI轉錄` 只看 AI 版。公報發言回應裡的 `來源: 公報` 是輸出時補的，資料裡沒有這個欄位，**不能用 `來源=公報` 篩**；只要公報就不要加 `包含AI=1`。同理 `agg=來源` 只會分出 AI修正／AI轉錄，公報的筆數要用 total 減掉這兩項。

```bash
# 近期會議（含還沒出公報的）提到「災害防救」的發言，依會議分組
curl -H "Authorization: Bearer $LYAPI_TOKEN" "https://ly.govapi.tw/v2/speeches?q=\"災害防救\"&屆=11&會期=6&包含AI=1&agg=會議代碼&agg=來源"
# 某場還沒有公報的會議的全部發言
curl -H "Authorization: Bearer $LYAPI_TOKEN" "https://ly.govapi.tw/v2/meet/委員會-11-6-15-10/speeches?包含AI=1&sort=發言時間<&limit=100"
```

---

## 從發言連到議案、預算

發言（`/speeches`）大多只連得到「哪一場會議」，還對不到「這一段在講哪一案」（委員會主席說的「第四案」目前 API 對不到議案編號）。可以這樣串：

| 要找的 | 怎麼查 | 精確到 |
|---|---|---|
| 院會報告事項宣讀的議案 | `/speeches` 的 `議程項目.議案編號`，或用 `議程項目議案編號={議案編號}` 篩 | 那一則發言 |
| 這場會議審了哪些議案 | 發言的 `會議代碼` → `/meet/{會議代碼}/bills`，或 `/meets/{會議代碼}` 的 `議事網資料[].關係文書.議案`（`標題`、`議案編號`、`法律編號`；多天的會議每天一筆，不是每天都有） | 整場會議 |
| 某個議案在哪幾場會議被審 | `/bills/{議案編號}` 的 `議案流程`（每一步的 `會議代碼`） | 議案 → 會議 |
| 預算解凍案、凍結案的內容與目前狀態 | 上一列找到的議案編號（標題像「○○部函，為115年度中央政府總預算決議，檢送…預算凍結書面報告」）→ OpenBudget（歐噴資料庫 `tw.openfun~api~tw.budget`）`/api/review?議案編號={議案編號}&brief=1`，回機關、科目、凍結數額、狀態、處理的會議代碼與 `budget.openfun.app` 網址 | 議案 → 預算案 |

本 API 沒有預算欄位；審總預算案（不是解凍案）的會議只有 `會議事由` 寫審哪個機關，要看預算書請用機關名稱查 OpenBudget。

```
# 一場解凍案會議審了哪些案，再查其中一案的凍結內容
/meet/委員會-11-6-22-14/bills?output_fields=議案編號&output_fields=議案名稱
OpenBudget: /api/review?議案編號=311110239500000&brief=1
```

## 法律版本與法條（`/law_versions`、`/law_contents`）使用要點

- **版本編號格式**：`{法律編號}:{日期}-{動作}`（例 `01139:2024-07-15-修正`）。`/laws` 的 `最新版本.版本編號` 沒有 `{法律編號}:` 前綴（`2024-07-15-修正`），拿來查 `/law_version/{版本編號}` 或組 LawTrace 網址前要補上。
- **法條編號格式**：`{法律編號}:{版本編號}:{順序}`，所以法律編號會出現兩次（例 `04536:04536:2026-10-30-修正:236`），照抄即可。
- **一條條文的歷次修正**：`/law_contents?法律編號={法律編號}&條號={條號}&版本追蹤=new` 只回這一條**內容有變動**的版本（刑法第一百八十五條之三共 8 筆），不用逐版比對。`條號` 用國字（`第一百八十五條之三`）。
- **某部法律的提案**：`/bills?法律編號={法律編號}` 篩，不要用 `q=法律名稱`（會對到只在說明裡提到這部法律的其他議案）。

```
# 刑法第 185 條之 3 每次修正後的條文
/law_contents?法律編號=04536&條號=第一百八十五條之三&版本追蹤=new&output_fields=版本編號&output_fields=內容
```

## 三讀未公布的法律版本（`包含OCR`）

法律版本（`/law_versions`）和法條（`/law_contents`）平常來自全國法規資料庫，要總統公布後才有。三讀後沒有總統公布的法律（例：行政院不副署），另外用立法院咨請總統公布時附的「三讀通過條文」掃描檔 OCR 補上一個版本：

- **預設不列出**：要加 `包含OCR=1` 才會出現在列表；直接指定 `版本編號`（含 `/law_version/{版本編號}/contents`）時一律列出。
- **怎麼辨認**：`OCR` 為 `true`，`現行版本`／`現行版` 為 `三讀未公布`（原本公布的版本仍是 `現行`）。
- **版本編號**：跟正式版本同規則，`{法律編號}:{三讀日期}-{動作}`；之後若總統公布，正式版本會用同一個版本編號取代 OCR 的內容。
- **只有三讀通過的條文**：修正案只含修正的條文，未修正的條文要看前一個版本。
- **法律版本多的欄位**：`資料來源`（咨請公布文）、`公布狀態`（例：不副署未公布）、`咨請公布發文字號`、`條文PDF`（掃描檔網址）、`公報比對`（`結果`：議事錄公報印出三讀條文後逐條比對，`一致`／`不一致`／`未找到公報`；`公報編號`；`比對時間`）。
- **法律的最新版本**：`/laws` 的 `最新版本` 會指到這個版本（`最新版本.OCR` 為 `true`），所以「近期三讀」依 `最新版本.日期` 排序時會出現這些法律。

```bash
# 老年農民福利津貼暫行條例的所有版本，包含三讀未公布的 OCR 版本
curl -H "Authorization: Bearer $LYAPI_TOKEN" "https://ly.govapi.tw/v2/law_versions?法律編號=01233&包含OCR=1"
# 所有三讀未公布的版本
curl -H "Authorization: Bearer $LYAPI_TOKEN" "https://ly.govapi.tw/v2/law_versions?現行版本=三讀未公布&包含OCR=1"
```

## 立委的參選紀錄：得票數、選舉公報政見、財產申報（在 CCAPI 查）

LYAPI 只有立委在立法院的資料（委員資料、提案、發言、表決）。
參選時的**得票數、得票率、同選區排名、選舉公報的學歷、經歷、政見與相片**，在姊妹專案 CCAPI（地方議會開放 API，歐噴資料庫 [`tw.openfun~api~tw.ccapi`](https://data.openfun.tw/datasets/tw.openfun~api~tw.ccapi)）的立法院資料裡，子網域是 `ly.cc.govapi.tw`：

```bash
# 1. 先查委員在 CCAPI 的記錄，拿參選代碼與人物代碼（屆次＋姓名，姓名跟 LYAPI 的 委員姓名 相同）
curl "https://ly.cc.govapi.tw/api/councilors?屆次=11&姓名=賴士葆"
# => 參選代碼 ELC-L0-11:63000-8:2、人物代碼 ELC-N0-03:63000-3:9

# 2. 這一屆參選的那筆：得票數、得票率、得票排名、當選、學歷、經歷、政見、相片路徑、來源（選舉公報 PDF 與頁碼）
curl "https://ly.cc.govapi.tw/api/candidates?候選人代碼=ELC-L0-11:63000-8:2"

# 3. 同一個人歷次參選（人物代碼是中選會依姓名＋生日串連的，跨屆、跨選舉種類都是同一個）
curl "https://ly.cc.govapi.tw/api/candidates?人物代碼=ELC-N0-03:63000-3:9"
#    也當過縣市議員嗎：用同一個人物代碼查全部地方議會
curl "https://all.cc.govapi.tw/api/councilors?人物代碼=ELC-N0-03:63000-3:9"

# 4. 不分區：政見是政黨層級的，在屆期的「政黨票」（各黨政黨票得票數、得票率、政見）
curl "https://ly.cc.govapi.tw/api/terms?屆次=11"
```

- 參選資料從第 3 屆起才有；第 3～6 屆的不分區與僑居國外國民立委，當時依區域得票分配席次，沒有個別候選人資料，對不到參選代碼。
- 選舉公報的學歷、經歷、政見是從公報 PDF 萃取的，以第 8 屆起的區域與原住民立委為主。萃取偶爾會把欄位混在一起（例：政見混進經歷），引用前請用回傳的 `來源`（選舉公報官方網址與頁碼）核對。
- 同一個人物代碼也能查財產申報（監察院廉政專刊刊登的財產申報、變動財產申報）：`https://ly.cc.govapi.tw/api/declarations?人物代碼=…`。
- CCAPI 的用法（子網域＝議會代碼、路徑一律加 `/api/`、篩選欄位）見 `https://ly.cc.govapi.tw/skill.md`。

## Swagger / OpenAPI 文件

完整的欄位定義、每種型別實際支援的篩選欄位，都可以從動態產生的 OpenAPI spec 查到：

```
GET https://ly.govapi.tw/v2/swagger.yaml
```

（人類可讀的 Swagger UI 在 https://ly.govapi.tw/swagger）

---

## 快速參考

| 項目 | 說明 |
|------|------|
| Base URL | `https://ly.govapi.tw/v2` |
| 認證 | `Authorization: Bearer {token}` 可解除流量限制（不帶也能呼叫） |
| 取得 Token | https://data.openfun.tw/user |
| 分頁深度上限 | `(page-1)*limit + limit <= 10000`，超過回 413 |
| `limit` 預設值 | 100 |
| 限定回傳欄位 | `output_fields`（重複給）；直接讀回應的 agent 每次控制在 20KB 內 |
| 全文搜尋參數 | `q` |
| 聚合統計參數 | `agg` |
| 排序參數 | `sort`（欄位名後接 `<` 升冪、`>` 降冪，預設降冪） |
| OpenAPI spec | `https://ly.govapi.tw/v2/swagger.yaml` |
| 資料型別數 | 14（議案／立委／法律／法律版本／法條／委員會／會議／公報／公報目錄／質詢／影片／表決／公報發言／會議段落） |

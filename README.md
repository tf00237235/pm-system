# PM System

一套以 Laravel 打造的專案管理系統，核心是「專案 → 工單 → 狀態流轉與雙方簽署」的流程，並支援多角色權限與維護人指定/隨機分配。

## 功能

- **專案清單與篩選**：`/projects` 列出專案，可用關鍵字（名稱/代號）、狀態、負責人篩選，附分頁。
- **工單（開單）**：`/tickets/create` 選擇所屬專案後開單，填寫標題、描述、優先度、預計完成日；工單編號（如 `T-20261225-0001`）、專案代號（如 `PRJ-0001`）由系統自動產生。
- **工單清單與篩選**：`/tickets` 可用關鍵字、專案、狀態、優先度、維護人、開單人篩選。
- **維護人指定方式**：開單與重新指派時二選一：
  - **手動指定**：從該專案標記為「維護人」的成員中選一位。
  - **隨機分配**：系統從該專案的維護人池中隨機挑選一位。
- **工單狀態機與多狀態反饋**：每次狀態變更都寫入一筆歷程紀錄（含操作者與可選留言），形成完整的時間軸：

  ```
  待處理(open) → 處理中(in_progress) → 待確認結案(pending_confirmation) → 已結案(closed)
                                                        └──────→ 已退回重開(reopened) → 處理中
  ```

- **開單人／維護人簽署**：
  - 維護人在「處理中」狀態完成修正後簽署（記錄簽署人與時間），工單進入「待確認結案」。
  - 開單人在「待確認結案」狀態確認：核准則簽署並結案；退回則工單回到「已退回重開」，並清除先前的維護人簽署紀錄。
  - 兩個簽署動作都嚴格綁定「實際身分」（必須是該工單的開單人／目前指派的維護人本人），不受任何角色權限繞過。
- **多帳戶與角色權限**：三種角色 `admin`／`manager`／`member`，對應權限 `users.manage`、`projects.manage`、`tickets.create`、`tickets.assign`；路由層與 Policy 雙重把關（例如 `/users` 僅 `admin` 可進入，非管理員會收到 403）。

## 技術棧

- Laravel 13（PHP 8.4）+ SQLite（本地開發用）
- Laravel Breeze（Blade + Tailwind CSS + Alpine.js）處理登入/註冊
- [spatie/laravel-permission](https://spatie.be/docs/laravel-permission) 處理角色與權限

## 環境需求

- PHP 8.4+、Composer
- Node.js + npm

## 安裝與啟動

```powershell
composer install
copy .env.example .env
php artisan key:generate
npm install
npm run build
php artisan migrate --seed
php artisan serve
```

開發時若要讓前端資源即時編譯，另開一個終端機跑：

```powershell
npm run dev
```

啟動後開啟 http://localhost:8000。

## 測試帳號

執行 `php artisan migrate --seed`（或 `migrate:fresh --seed` 重置）後會建立以下帳號，密碼皆為 `password`：

| Email | 角色 | 說明 |
| --- | --- | --- |
| admin@example.com | admin | 系統管理員，可管理帳號、所有專案與工單 |
| manager@example.com | manager | 專案經理，`PRJ-0001` 負責人，可管理專案與指派工單 |
| reporter@example.com | member | 開單人，`PRJ-0001` 成員 |
| maintainer1@example.com | member | 維護人（`PRJ-0001` 標記為 is_maintainer） |
| maintainer2@example.com | member | 維護人（`PRJ-0001` 標記為 is_maintainer） |

並附帶一筆示範專案 `PRJ-0001 官網改版專案` 與一筆「處理中」狀態的示範工單，可直接用來走一遍簽署流程。

## 角色權限摘要

| 權限 | admin | manager | member |
| --- | --- | --- | --- |
| users.manage（帳號管理） | ✓ | | |
| projects.manage（建立/編輯任一專案） | ✓ | ✓ | |
| tickets.create（開單） | ✓ | ✓ | ✓ |
| tickets.assign（指派/重新指派維護人） | ✓ | ✓ | |

非 `projects.manage` 的使用者仍可查看自己建立或參與的專案；維護人／開單人簽署動作不吃上述權限，只看工單當下狀態與使用者實際身分。

# Planning Poker

<div align="center">
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel">
  <img src="https://img.shields.io/badge/Vue.js-3.x-4FC08D?style=for-the-badge&logo=vue.js&logoColor=white" alt="Vue.js">
  <img src="https://img.shields.io/badge/Redis-6.x-DC382D?style=for-the-badge&logo=redis&logoColor=white" alt="Redis">
  <img src="https://img.shields.io/badge/WebSocket-Real--time-00D8FF?style=for-the-badge" alt="WebSocket">
</div>

<div align="center">
  <h3>現代化敏捷開發估點工具</h3>
  <p>支援實時協作、多人同步的 Planning Poker 應用程式</p>
</div>

---

## 特色功能

- **免註冊** - 傳連結或掃 QR code 就能加入
- **手機優先** - 牌和主要按鈕固定在畫面底部，點一下就投票
- **票值保密** - 開牌前伺服器不會送出任何人的票，只會顯示誰投了
- **主持人可投票** - 也可以切換成旁觀；主持人能隨時開牌，不必等所有人
- **項目清單** - 整批貼上、依序估點、記錄結果、匯出 CSV
- **結果統計** - 最多票、平均、共識度與分布
- **牌組** - 費氏數列、改良費氏、2 的次方、T 恤尺寸或自訂
- **計時器與自動開牌**
- **斷線備援** - WebSocket 不通時改為每 5 秒更新，恢復後自動重連

---

## 快速開始

### 系統需求

- **PHP** >= 8.4.1（含 redis 擴充；若用 predis，請安裝套件並設定 `REDIS_CLIENT=predis`）
- **Node.js** >= 22.12
- **Redis** >= 6.x

### 安裝

```bash
git clone https://github.com/xup6m6fu04/planning-poker.git
cd planning-poker

composer install
npm install

cp .env.example .env
php artisan key:generate

npm run build                # 開發時改用 npm run dev

php artisan serve
php artisan reverb:start     # WebSocket 伺服器
```

正式環境請更換 `REVERB_APP_KEY`、`REVERB_APP_SECRET`，並把 `REVERB_HOST` 等設定改成對外網址。`VITE_` 開頭的變數會在 `npm run build` 時寫進前端，修改後要重新建置。

---

## 從舊版升級

1. PHP 升到 8.4.1 以上，再執行 `composer install --no-dev`、`npm ci`、`npm run build`
2. 舊房間不會保留，請避開會議時間部署
3. 重新啟動 Reverb：`php artisan reverb:restart`
4. 估點功能不再需要排程（`schedule:run`）與佇列（Horizon）

---

## 運作方式

- 房間是一份資料，存在 `POKER_STORE` 指定的 cache store，最後操作後保留 24 小時
- 修改都在鎖內進行並遞增版本號，前端會忽略較舊的版本
- 只有狀態改變時才廣播；內容過大時只送版本號，由前端自行取得
- 以加密 cookie 辨識瀏覽器。主持人換裝置時，用「分享」裡的主持人金鑰接手

```
app/Poker/                          # 房間規則、儲存、統計、玩家身分
app/Http/Controllers/               # 頁面與房間 API
app/Events/RoomUpdated.php          # 唯一的廣播事件
config/poker.php                    # 牌組與限制
resources/js/lib/useRoom.js         # 前端狀態、連線與備援
resources/js/Pages/PlanningPoker/   # 頁面
resources/js/Components/Room/       # 房間元件
scripts/subset-fonts.mjs            # 產生只含介面用字的字型
```

## 開發

```bash
php artisan test     # 後端測試
npm run fonts        # 只重建字型子集（dev 和 build 會自動執行）
```

---

## 授權條款

本專案採用 [MIT License](LICENSE) 授權。

**開發人員**: Yu Lin Chou  
**技術支援**: 歡迎提交 Issue 或 Pull Request
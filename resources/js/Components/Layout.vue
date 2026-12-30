<script setup>
import { ref } from 'vue'
import CatLogo from './CatLogo.vue'
import Sheet from './Sheet.vue'

const showHelp = ref(false)

const steps = [
  ['創建房間', '輸入名稱、選擇牌組，點「創建房間」。主持人也可以一起投票。'],
  ['邀請參與者', '在房間右上角點分享，傳連結或讓大家掃 QR code，不用註冊。'],
  ['加入項目', '把要估的項目一行一個貼上，會依序往下估。沒有項目也能直接投票。'],
  ['投票', '點一張牌就完成投票，再點一次取消。開牌前沒有人看得到內容。'],
  ['開牌', '主持人隨時可以開牌，不必等所有人。確認估點後就到下一題。'],
]
</script>

<template>
  <div class="flex min-h-dvh flex-col bg-gray-900 text-gray-100">
    <header class="border-b border-gray-700 bg-gray-800">
      <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
        <a href="/" class="flex items-center gap-3">
          <CatLogo class="size-10" />
          <span>
            <span class="block text-xl leading-tight font-medium text-white">Planning Poker</span>
            <span class="block text-xs text-gray-400">敏捷開發估點工具</span>
          </span>
        </a>
        <button type="button" class="min-h-11 px-2 text-gray-300 hover:text-white" @click="showHelp = true">說明</button>
      </div>
    </header>

    <main class="flex-1">
      <slot />
    </main>

    <footer class="border-t border-gray-700 bg-gray-800">
      <div
        class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-1 px-4 py-4 pb-[max(1rem,env(safe-area-inset-bottom))] text-sm text-gray-400 sm:px-6"
      >
        <p>© 2025 Yu Lin Chou. All rights reserved.</p>
        <a
          href="https://github.com/xup6m6fu04/planning-poker"
          target="_blank"
          rel="noopener"
          class="py-2 hover:text-white"
          >GitHub 原始碼</a
        >
      </div>
    </footer>

    <Sheet v-model="showHelp" title="使用說明">
      <ol class="space-y-4">
        <li v-for="([title, text], index) in steps" :key="title" class="flex gap-3">
          <span class="flex size-7 shrink-0 items-center justify-center rounded-md bg-blue-600 text-sm font-medium text-white">{{
            index + 1
          }}</span>
          <div>
            <p class="font-medium text-white">{{ title }}</p>
            <p class="text-sm text-gray-400">{{ text }}</p>
          </div>
        </li>
      </ol>
    </Sheet>
  </div>
</template>

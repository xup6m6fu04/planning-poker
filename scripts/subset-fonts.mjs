// 從介面原始碼收集實際用到的字，產生只含這些字的小字型。
// 使用者輸入的姓名、項目名稱若有其他字，會改用系統字型顯示。
import { readFileSync, readdirSync, writeFileSync, mkdirSync, statSync } from 'node:fs'
import { join } from 'node:path'
import subsetFont from 'subset-font'

const root = new URL('..', import.meta.url).pathname
const sources = ['resources/js', 'resources/views/app.blade.php', 'app', 'config/poker.php']

const files = (path) =>
  statSync(path).isDirectory() ? readdirSync(path).flatMap((name) => files(join(path, name))) : [path]

const chars = new Set()
for (let code = 0x20; code < 0x7f; code++) chars.add(String.fromCharCode(code))
for (const file of sources.flatMap((source) => files(join(root, source)))) {
  for (const char of readFileSync(file, 'utf8')) chars.add(char)
}
const text = [...chars].filter((char) => char >= ' ').join('')

mkdirSync(join(root, 'resources/fonts/subset'), { recursive: true })
for (const weight of ['Regular', 'Medium']) {
  const source = readFileSync(join(root, `resources/fonts/LXGWWenKaiTC-${weight}.woff2`))
  const subset = await subsetFont(source, text, { targetFormat: 'woff2' })
  writeFileSync(join(root, `resources/fonts/subset/LXGWWenKaiTC-${weight}.woff2`), subset)
  console.log(`${weight}: ${chars.size} 字，${Math.round(subset.length / 1024)} KB`)
}

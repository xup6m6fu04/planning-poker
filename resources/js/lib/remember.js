// 記住上次的暱稱；隱私模式下 localStorage 可能無法使用，失敗就當作沒有
const KEY = 'poker_name'

export const rememberedName = () => {
  try {
    return localStorage.getItem(KEY) ?? ''
  } catch {
    return ''
  }
}

export const rememberName = (name) => {
  try {
    localStorage.setItem(KEY, name)
  } catch {
    // 不影響使用
  }
}

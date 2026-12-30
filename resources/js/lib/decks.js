const names = {
  fibonacci: '費氏數列',
  modified: '改良費氏',
  powers: '2 的次方',
  tshirt: 'T 恤尺寸',
}

const special = ['?', '☕', '∞']

export const deckLabel = (key, cards) => {
  const values = cards.filter((card) => !special.includes(card))
  return `${names[key] ?? key}（${values[0]} 到 ${values.at(-1)}）`
}

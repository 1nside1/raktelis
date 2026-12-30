/** Backgrounds for drawn covers: our own colours. White text is readable on every one of them. */
const COLORS = [
  'from-[#a1246b] to-[#2c0e6c]', // pink
  'from-[#a34410] to-[#3d0f3a]', // orange
  'from-[#0b6f73] to-[#150733]', // sea green
  'from-[#7a2fd0] to-[#1f0a4d]', // violet
  'from-[#2f6b1f] to-[#0d2a33]', // green
  'from-[#94283c] to-[#2a0b45]', // red
  'from-[#1f58b0] to-[#1b0b4a]', // blue
  'from-[#7a5600] to-[#33103f]', // gold
]

const SHAPES = ['rings', 'stripes', 'squares'] as const

export type CoverStyle = {
  color: string
  shape: (typeof SHAPES)[number]
  name: string
  amount: string | null // "20 EUR" on a gift card, or null
}

/**
 * How a drawn cover looks. It depends only on the title, so a product looks the same everywhere. Titles with the
 * same first word share a colour and a shape: all Steam gift cards look related.
 */
export function coverStyle(title: string): CoverStyle {
  // A number made from the letters of the first word.
  const number = [...title.split(/[\s:]/)[0]].reduce((sum, letter) => sum + letter.charCodeAt(0), 0)

  // "Steam Gift Card 20 EUR" has a value at the end. "Farming Simulator 25" and "PAYDAY 2" do not.
  const value = title.match(/^(.+) (\d{2,} \S+)$/)

  return {
    color: COLORS[number % COLORS.length],
    shape: SHAPES[Math.floor(number / COLORS.length) % SHAPES.length],
    name: value ? value[1] : title,
    amount: value ? value[2] : null,
  }
}

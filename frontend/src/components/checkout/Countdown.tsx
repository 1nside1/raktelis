import { useEffect, useEffectEvent, useState } from 'react'

/**
 * Time left to pay, such as "14:59". It only informs: the server decides whether an order has expired.
 * onEnd is called at zero, so the page can ask the server.
 */
export default function Countdown({ seconds, onEnd }: { seconds: number; onEnd: () => void }) {
  const [end] = useState(() => Date.now() + seconds * 1000)
  const [left, setLeft] = useState(seconds)
  const finish = useEffectEvent(onEnd) // the effect below starts once, but calls the newest onEnd

  useEffect(() => {
    const timer = setInterval(() => {
      // Compared with the clock each time, because a browser slows down timers in a hidden tab.
      const now = Math.max(0, Math.ceil((end - Date.now()) / 1000))
      setLeft(now)
      if (now === 0) {
        clearInterval(timer)
        finish()
      }
    }, 1000)
    return () => clearInterval(timer)
  }, [end])

  return (
    <strong role="timer" className="text-accent tabular-nums">
      {Math.floor(left / 60)}:{String(left % 60).padStart(2, '0')}
    </strong>
  )
}

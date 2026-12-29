import { Icon } from './icons'

/** One simple drawing per genre, as SVG path commands. A genre that is not listed gets the game controller. */
const PATHS: Record<string, string | undefined> = {
  action: 'M13 2 4 14h7l-1 8 9-12h-7z',
  adventure: 'M2 6l6-3 8 3 6-3v15l-6 3-8-3-6 3zM8 3v15M16 6v15',
  rpg: 'M4 3l11 11M4 3v4l9 9M4 3h4l9 9M12 17l5-5M15.5 15.5 21 21',
  simulation: 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20M12 10a2 2 0 1 0 0 4 2 2 0 0 0 0-4M2.5 10 10 12M21.5 10 14 12M12 14v8',
  indie: 'M4 21V10a8 8 0 0 1 16 0v11l-4-3-4 3-4-3zM9 10v1M15 10v1',
  shooter: 'M12 4a8 8 0 1 0 0 16 8 8 0 0 0 0-16M12 1v6M12 17v6M1 12h6M17 12h6',
  strategy: 'M8 21h9M9 18h7l-1-6 3-3-5-6-1 2-6 5 1 2 4-1z',
  survival: 'M12 2c1 5 6 7 6 13a6 6 0 0 1-12 0c0-3 2-4 2-7 2 1 3 2 3 4 1-3 1-6 1-10',
  horror: 'M12 2a8 8 0 0 0-5 14v4h10v-4a8 8 0 0 0-5-14M9 10v1M15 10v1M11 20v-3M13 20v-3',
  racing: 'M5 22V3M5 4h14l-3 5 3 5H5',
  fighting: 'M6 11V6a2 2 0 0 1 4 0V5a2 2 0 0 1 4 0v1a2 2 0 0 1 4 0v8a6 6 0 0 1-12 1l-1-3zM8 21h8',
}

const CONTROLLER = 'M7 7h10a5 5 0 0 1 5 6l-1 5c-1 2-3 1-4-1l-1-2H8l-1 2c-1 2-3 3-4 1l-1-5a5 5 0 0 1 5-6M8 10v3M6.5 11.5h3M16 11.5h.5'

export default function GenreIcon({ slug }: { slug: string }) {
  return (
    <Icon className="size-10">
      <path d={PATHS[slug] ?? CONTROLLER} />
    </Icon>
  )
}

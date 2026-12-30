import { Link } from 'react-router'
import type { HomeBlockInfo } from '../api/types'
import HomeBlock from '../components/home/HomeBlock'
import Container from '../components/layout/Container'
import { useApi } from '../hooks/useApi'

/** The server decides which blocks there are, their order, titles and links. Each block loads its own content. */
export default function HomePage() {
  const { data, failed } = useApi<{ data: HomeBlockInfo[] }>('/home/blocks')

  if (failed || data?.data.length === 0) {
    return (
      <Container>
        <div className="py-16 text-center">
          <h1 className="text-2xl font-bold">The homepage is not available right now</h1>
          <p className="mt-3 text-soft">You can still see everything we have in the store.</p>
          <Link to="/store" className="mt-8 inline-block bg-accent px-8 py-3 font-semibold text-black">
            Go to the store
          </Link>
        </div>
      </Container>
    )
  }

  return (
    <>
      <title>Games, gift cards and top-ups | Raktelis</title>
      <h1 className="sr-only">Raktelis: games, gift cards and top-ups</h1>
      {data?.data.map((block) => (
        <HomeBlock key={block.type} block={block} />
      ))}
    </>
  )
}

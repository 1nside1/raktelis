import { Link } from 'react-router'
import Container from '../components/layout/Container'

export default function NotFoundPage() {
  return (
    <Container>
      <title>Page not found | Raktelis</title>
      <div className="py-16 text-center lg:py-28">
        <p className="text-7xl font-bold text-accent lg:text-8xl">404</p>
        <h1 className="mt-4 text-2xl font-bold lg:text-[30px]">Page not found</h1>
        <p className="mt-3 text-soft">This address does not exist, or the page has moved.</p>
        <Link to="/store" className="mt-8 inline-block bg-accent px-8 py-3 font-semibold text-black">
          Go to the store
        </Link>
      </div>
    </Container>
  )
}

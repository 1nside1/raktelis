import { Outlet, ScrollRestoration } from 'react-router'
import Footer from './Footer'
import Header from './Header'

/** The frame of every page. <Outlet /> is where the current page appears. */
export default function Layout() {
  return (
    <div className="flex min-h-screen flex-col bg-brand text-white">
      {/* For the keyboard: the first Tab shows it, and Enter jumps over the menu. */}
      <a href="#main" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-30 focus:bg-accent focus:px-5 focus:py-3 focus:font-bold focus:text-black">
        Skip to content
      </a>
      <Header />
      {/* tabIndex -1: the link can move the focus here, but the Tab key does not stop here. */}
      <main id="main" tabIndex={-1} className="flex-1 outline-none">
        <Outlet />
      </main>
      <Footer />
      {/*
        A new page starts at the top, and Back returns to where you were. The router calls every
        first page "default", so use the address there, or one page would get the position of another.
      */}
      <ScrollRestoration
        getKey={({ key, pathname, search }) => (key === 'default' ? pathname + search : key)}
      />
    </div>
  )
}

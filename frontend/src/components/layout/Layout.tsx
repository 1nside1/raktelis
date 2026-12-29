import { Outlet, ScrollRestoration } from 'react-router'
import Footer from './Footer'
import Header from './Header'

/** The frame of every page. <Outlet /> is where the current page appears. */
export default function Layout() {
  return (
    <div className="flex min-h-screen flex-col bg-brand text-white">
      <Header />
      <main className="mx-auto w-full max-w-[1240px] flex-1 px-5 pt-[30px] pb-10">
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

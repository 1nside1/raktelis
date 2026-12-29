import { useState } from 'react'
import { Link } from 'react-router'
import { allProducts, dealLinks, platformLinks, productLinks } from '../../links'
import Drawer from '../ui/Drawer'
import { MenuIcon, SearchIcon } from '../ui/icons'
import HeaderActions from './HeaderActions'
import Logo from './Logo'
import SearchBox from './SearchBox'

export default function Header() {
  const [menuOpen, setMenuOpen] = useState(false)
  const [searchOpen, setSearchOpen] = useState(false) // phones only: larger screens always show the box

  return (
    <header className="z-20 bg-brand max-lg:sticky max-lg:top-0">
      <div className="mx-auto flex h-[55px] max-w-[1240px] items-center gap-2 px-5 md:gap-5 lg:h-[97px]">
        <button type="button" onClick={() => setMenuOpen(true)} aria-label="Open menu" className="-ml-2 p-2 lg:hidden">
          <MenuIcon className="size-6" />
        </button>

        <Link to="/" aria-label="Raktelis, go to the homepage">
          <Logo />
        </Link>

        <div className="hidden w-full max-w-[550px] md:block">
          <SearchBox />
        </div>

        <p className="hidden text-sm font-medium whitespace-nowrap md:block">English | EUR</p>

        <button
          type="button"
          onClick={() => setSearchOpen(!searchOpen)}
          aria-label="Search"
          aria-expanded={searchOpen}
          className="ml-auto p-2 md:hidden"
        >
          <SearchIcon className="size-6" />
        </button>

        <div className="md:ml-auto">
          <HeaderActions />
        </div>
      </div>

      {searchOpen && (
        <div className="px-5 pb-4 md:hidden">
          <SearchBox />
        </div>
      )}

      <nav aria-label="Main" className="border-t border-card bg-bar lg:border-0">
        <div className="mx-auto hidden h-[50px] max-w-[1240px] items-center px-5 font-medium text-link lg:flex">
          <button type="button" onClick={() => setMenuOpen(true)} className="-ml-[10px] flex h-full items-center gap-[10px] px-[10px] hover:bg-card hover:text-accent">
            <MenuIcon className="size-6" />
            Categories
          </button>
          {[...dealLinks, ...productLinks, ...platformLinks].map((link) => (
            <Link key={link.to} to={link.to} className="flex h-full items-center px-[6px] whitespace-nowrap hover:bg-card hover:text-accent xl:px-[10px]">
              {link.label}
            </Link>
          ))}
        </div>
      </nav>

      {menuOpen && (
        <Drawer title={<Logo />} label="Menu" onClose={() => setMenuOpen(false)} className="w-[400px] max-w-full bg-brand">
          <nav aria-label="Categories" className="flex flex-col py-3">
            {[allProducts, ...productLinks, ...dealLinks, ...platformLinks].map((link) => (
              <Link
                key={link.to}
                to={link.to}
                onClick={() => setMenuOpen(false)}
                className="px-5 py-[9px] leading-[21px] font-medium hover:text-accent"
              >
                {link.label}
              </Link>
            ))}
          </nav>
          <p className="mx-5 border-t border-panel pt-4 text-sm font-medium md:hidden">English | EUR</p>
        </Drawer>
      )}
    </header>
  )
}

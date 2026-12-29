import { Link } from 'react-router'
import { allProducts, dealLinks, platformLinks, productLinks } from '../../links'

const columns = [
  { title: 'Store', links: [allProducts, ...dealLinks] },
  { title: 'Products', links: productLinks },
  { title: 'Platforms', links: platformLinks },
]

export default function Footer() {
  return (
    <footer className="bg-ink">
      <div className="mx-auto max-w-[1240px] px-5 pt-12 pb-10">
        <div className="grid grid-cols-2 gap-x-5 gap-y-9 md:flex md:gap-16">
          {columns.map((column) => (
            <nav key={column.title} aria-label={column.title}>
              <h2 className="mb-3 text-sm font-bold">{column.title}</h2>
              <ul className="text-xs leading-6">
                {column.links.map((link) => (
                  <li key={link.to}>
                    <Link to={link.to} className="text-link hover:text-accent">
                      {link.label}
                    </Link>
                  </li>
                ))}
              </ul>
            </nav>
          ))}
          <p className="self-start border border-white px-3 py-2 text-[13px] font-semibold max-md:justify-self-start md:ml-auto">
            English | EUR
          </p>
        </div>

        <p className="mt-14 text-xs leading-5 text-muted">
          <strong className="text-white">Student demo, not affiliated with Eneba.</strong> Prices, sellers and keys are
          made up. Game names and covers belong to their owners.
        </p>
      </div>
    </footer>
  )
}

/** Shown while a product loads: grey blocks in the same places and sizes as the parts of the page. */
export default function ProductSkeleton() {
  return (
    <div aria-hidden="true" className="animate-pulse">
      <div className="mb-6 hidden h-[17px] w-[300px] bg-bar lg:block" />
      <div className="product-layout">
        <div className="h-[108px] bg-bar [grid-area:cover] lg:h-[338px]" />
        <div className="h-12 bg-bar [grid-area:title] lg:h-[33px] lg:w-4/5" />
        <div className="h-[227px] bg-panel [grid-area:price] max-lg:-mx-5" />
        <div className="grid gap-x-[15px] gap-y-6 [grid-area:facts] md:grid-cols-2 lg:self-center lg:grid-cols-1 xl:grid-cols-2">
          {[1, 2, 3, 4].map((fact) => (
            <div key={fact} className="h-11 bg-bar" />
          ))}
        </div>
        <div className="grid gap-2 [grid-area:offers] max-lg:-mx-5">
          <div className="mb-[7px] h-[23px] w-24 bg-bar max-lg:ml-5" />
          <div className="h-[109px] bg-row" />
          <div className="h-[109px] bg-row" />
        </div>
      </div>
    </div>
  )
}

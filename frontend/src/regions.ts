// Keys for these regions work in Lithuania. The design shows all other regions in pink.
const REGIONS_THAT_WORK_HERE = ['global', 'europe']

export function worksHere(regionSlug: string): boolean {
  return REGIONS_THAT_WORK_HERE.includes(regionSlug)
}

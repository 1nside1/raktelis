import BlockSection from './BlockSection'

/** Shown in place of one block. The rest of the homepage is not affected. */
export default function BlockError({ title, onRetry }: { title: string; onRetry?: () => void }) {
  return (
    <BlockSection title={title}>
      <p role="alert" className="bg-card px-5 py-10 text-center text-soft">
        This part of the page could not be loaded.{' '}
        {onRetry && (
          <button type="button" onClick={onRetry} className="text-accent underline">
            Try again
          </button>
        )}
      </p>
    </BlockSection>
  )
}

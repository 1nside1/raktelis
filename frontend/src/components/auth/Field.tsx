type Props = {
  name: string
  label: string
  type?: string
  autoComplete: string
  minLength?: number
  maxLength: number
  hint?: string
  errors?: string[]
}

/** One input, with a hint or the server's error below it. */
export default function Field({ name, label, hint, errors, ...input }: Props) {
  const below = errors?.[0] ?? hint

  return (
    <div>
      <input
        {...input}
        name={name}
        required
        aria-label={label}
        placeholder={label}
        aria-invalid={Boolean(errors)}
        aria-describedby={below ? `${name}-note` : undefined}
        className={`h-[58px] w-full bg-login-field px-5 font-medium placeholder:text-white/50 lg:h-14 lg:text-sm ${errors ? 'outline outline-region-limited' : ''}`}
      />
      {below && (
        <p id={`${name}-note`} role={errors ? 'alert' : undefined} className={`mt-2 text-xs leading-[18px] font-medium ${errors ? 'text-error' : ''}`}>
          {below}
        </p>
      )}
    </div>
  )
}

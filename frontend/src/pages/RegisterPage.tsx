import AuthPage from '../components/auth/AuthPage'
import Field from '../components/auth/Field'

export default function RegisterPage() {
  return (
    <AuthPage title="Create account" action="register" button="Create account" question="Already have an account?" other={{ label: 'Log in', to: '/login' }}>
      {(errors) => (
        <>
          <Field name="name" label="Name" autoComplete="name" maxLength={50} errors={errors.name} />
          <Field name="email" label="Email" type="email" autoComplete="email" maxLength={255} errors={errors.email} />
          <Field
            name="password"
            label="Password"
            type="password"
            autoComplete="new-password"
            minLength={8}
            maxLength={72}
            hint="At least 8 characters."
            errors={errors.password}
          />
        </>
      )}
    </AuthPage>
  )
}

import AuthPage from '../components/auth/AuthPage'
import Field from '../components/auth/Field'

export default function LoginPage() {
  return (
    <AuthPage title="Log in" action="login" button="Log in" question="New user?" other={{ label: 'Create account', to: '/register' }}>
      {(errors) => (
        <>
          <Field name="email" label="Email" type="email" autoComplete="email" maxLength={255} errors={errors.email} />
          <Field name="password" label="Password" type="password" autoComplete="current-password" maxLength={72} errors={errors.password} />
        </>
      )}
    </AuthPage>
  )
}

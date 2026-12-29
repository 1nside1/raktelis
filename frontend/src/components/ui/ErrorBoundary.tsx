import { Component, type ReactNode } from 'react'

type Props = { fallback: ReactNode; children: ReactNode }

/**
 * If anything inside crashes while React draws it, shows the fallback instead. Without this, one
 * crash would replace the whole page. React only offers this for classes, so this is our only one.
 */
export default class ErrorBoundary extends Component<Props, { crashed: boolean }> {
  state = { crashed: false }

  static getDerivedStateFromError() {
    return { crashed: true }
  }

  render() {
    return this.state.crashed ? this.props.fallback : this.props.children
  }
}

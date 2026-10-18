import { Component } from 'react'

export default class ErrorBoundary extends Component {
  state = { error: null }

  static getDerivedStateFromError(error) {
    return { error }
  }

  render() {
    if (this.state.error) {
      return (
        <div style={{ padding: 24, direction: 'ltr', fontFamily: 'monospace' }}>
          <h2>حدث خطأ بالواجهة</h2>
          <pre style={{ whiteSpace: 'pre-wrap', color: '#b42318' }}>
            {String(this.state.error?.stack ?? this.state.error)}
          </pre>
        </div>
      )
    }

    return this.props.children
  }
}
import { Link } from 'react-router-dom'

export default function NotFound() {
  return (
    <div className="card card-pad" style={{ textAlign: 'center' }}>
      <h1>Page not found</h1>
      <p className="muted">The page you are looking for does not exist.</p>
      <p><Link to="/pos">Go to the POS</Link></p>
    </div>
  )
}

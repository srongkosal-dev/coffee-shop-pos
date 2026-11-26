import { Link } from 'react-router-dom'
import { t } from '../i18n'

export default function NotFound() {
  return (
    <div className="card card-pad" style={{ textAlign: 'center' }}>
      <h1>{t('Page not found')}</h1>
      <p className="muted">{t('The page you are looking for does not exist.')}</p>
      <p><Link to="/pos">{t('Go to the POS')}</Link></p>
    </div>
  )
}

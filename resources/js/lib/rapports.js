// Petits outils de mise en forme communs aux rapports (repris de Mon Église).
const MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre']

export function nb(v) {
    const n = Number(v || 0)
    if (!n) return ''
    return n.toLocaleString('fr-FR', { maximumFractionDigits: 0 }).replace(/[\u202f\u00a0]/g, ' ')
}
export function montant(v, devise = 'FCFA') {
    const n = Number(v || 0)
    return `${n.toLocaleString('fr-FR', { maximumFractionDigits: 0 }).replace(/[\u202f\u00a0]/g, ' ')} ${devise}`.trim()
}
export function moisLong(m) {
    if (!m) return ''
    const [y, mo] = m.split('-')
    return `${MOIS[Number(mo) - 1]} ${y}`
}
export function decalerMois(m, delta) {
    const [y, mo] = m.split('-').map(Number)
    const d = new Date(y, mo - 1 + delta, 1)
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
}
export function dateCourte(d) {
    if (!d) return ''
    const [y, m, j] = String(d).slice(0, 10).split('-')
    return `${j}/${m}/${y.slice(2)}`
}
export function dateLongue(d) {
    if (!d) return ''
    const [y, m, j] = String(d).slice(0, 10).split('-')
    return `${Number(j)} ${MOIS[Number(m) - 1]} ${y}`
}
export function finDeMois(m) {
    const [y, mo] = m.split('-').map(Number)
    const d = new Date(y, mo, 0)
    return `${d.getDate()} ${MOIS[d.getMonth()]} ${d.getFullYear()}`
}
export function veille(m) {
    const [y, mo] = m.split('-').map(Number)
    const d = new Date(y, mo - 1, 0)
    return `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}/${d.getFullYear()}`
}
export function deuxChiffres(v) {
    if (v === null || v === undefined || v === '') return ''
    return String(v).padStart(2, '0')
}
// Imprime en proposant un nom de fichier clair : Document_Mois_Église.
export function imprimer(titre, mois, eglise) {
    const avant = document.title
    const slug = (s) => String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^A-Za-z0-9]+/g, '-').replace(/^-|-$/g, '')
    document.title = [slug(titre), slug(mois), slug(eglise)].filter(Boolean).join('_')
    const fin = () => { document.title = avant; window.removeEventListener('afterprint', fin) }
    window.addEventListener('afterprint', fin)
    window.print()
}

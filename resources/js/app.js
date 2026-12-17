import './editor'
const title = document.querySelector('h1')?.textContent.trim()
if (title) {
    document.title = title + ' · E-Surat'
    const crumb = document.querySelector('#breadcrumb')
    if (crumb) crumb.textContent = title
}

const account = document.querySelector('.account')
document.addEventListener('click', event => {
    if (account && !account.contains(event.target)) account.open = false
})
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && account?.open) {
        account.open = false
        account.querySelector('summary').focus()
    }
})

const confirmation = document.querySelector('#confirmation')
document.addEventListener('submit', event => {
    const form = event.target
    const question = event.submitter?.dataset.confirm || form.dataset.confirm
    if (!question || !confirmation) return
    event.preventDefault()
    confirmation.querySelector('h2').textContent = question
    const action = confirmation.querySelector('[value=yes]')
    action.textContent = event.submitter?.textContent.trim() || 'Lanjutkan'
    action.classList.toggle('danger', event.submitter?.classList.contains('danger') ?? false)
    confirmation.returnValue = ''
    confirmation.addEventListener('close', () => {
        if (confirmation.returnValue === 'yes') form.submit()
    }, { once: true })
    confirmation.showModal()
})

for (const toggle of document.querySelectorAll('[data-reveal]')) {
    toggle.onclick = () => {
        const input = document.getElementById(toggle.getAttribute('aria-controls'))
        const visible = input.type === 'password'
        input.type = visible ? 'text' : 'password'
        toggle.setAttribute('aria-pressed', String(visible))
        toggle.firstElementChild.hidden = visible
        toggle.lastElementChild.hidden = !visible
    }
}

const credentials = document.querySelector('#credentials')
if (credentials) {
    credentials.oncancel = event => event.preventDefault()
    credentials.showModal()
    const dismiss = () => credentials.remove()
    document.querySelector('#acknowledge').onclick = dismiss
    window.addEventListener('pagehide', dismiss)
    for (const button of credentials.querySelectorAll('[data-copy]')) {
        button.onclick = async () => {
            const input = button.parentElement.querySelector('input')
            const feedback = credentials.querySelector('small')
            try {
                await navigator.clipboard.writeText(input.value)
                feedback.textContent = 'Berhasil disalin.'
            } catch {
                input.select()
                feedback.textContent = 'Salin teks yang dipilih secara manual.'
            }
        }
    }
}

const pendingForms = new Map()
document.addEventListener('submit', event => {
    if (pendingForms.has(event.target)) {
        event.preventDefault()
        return
    }
    const button = event.submitter
    if (event.defaultPrevented || !button?.dataset.busyLabel) return
    pendingForms.set(event.target, { button, label: button.textContent })
    button.style.minWidth = button.offsetWidth + 'px'
    button.setAttribute('aria-disabled', 'true')
    button.textContent = button.dataset.busyLabel
})

function restoreSubmitButtons() {
    for (const { button, label } of pendingForms.values()) {
        button.textContent = label
        button.style.removeProperty('min-width')
        button.removeAttribute('aria-disabled')
    }
    pendingForms.clear()
}
window.addEventListener('pageshow', restoreSubmitButtons)
window.navigation?.addEventListener('navigateerror', restoreSubmitButtons)

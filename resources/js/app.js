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
    confirmation.returnValue = ''
    confirmation.addEventListener('close', () => {
        if (confirmation.returnValue === 'yes') form.submit()
    }, { once: true })
    confirmation.showModal()
})
